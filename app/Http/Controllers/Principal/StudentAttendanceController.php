<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\AcademicClass;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class StudentAttendanceController extends Controller
{
    // ==========================================
    // 1. DAILY ATTENDANCE MARKING SHEET
    // ==========================================
    public function index(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        // Classes with their sections load karein
        $classes = AcademicClass::with('sections')->where('academy_id', $academyId)->get();
        
        $students = collect();
        $date = $request->date ?? now(config('app.report_timezone'))->toDateString();
        $class_id = $request->class_id;
        $section_id = $request->section_id;

        if ($class_id) {
            $query = Student::where('academy_id', $academyId)
                            ->where('academic_class_id', $class_id)
                            ->where('status', 'Active');
            
            // Agar admin ne section bhi select kiya hai toh filter apply karo
            if ($section_id) {
                $query->where('section_id', $section_id);
            }
            
            $students = $query->get();

            // Fetch existing attendance
            $attendanceQuery = Attendance::where('academic_class_id', $class_id)
                                         ->whereDate('date', $date);
            if ($section_id) {
                $attendanceQuery->where('section_id', $section_id);
            }
            $existingAttendance = $attendanceQuery->get()->keyBy('student_id');

            // Fetch leaves
            $leaves = Leave::where('academy_id', $academyId)
                           ->where('leaveable_type', Student::class)
                           ->where('status', 'Approved')
                           ->whereDate('start_date', '<=', $date)
                           ->whereDate('end_date', '>=', $date)
                           ->get()
                           ->keyBy('leaveable_id');

            foreach($students as $student) {
                $student->attendance = $existingAttendance->get($student->id);
                $student->on_leave = $leaves->has($student->id);
                $student->leave_details = $leaves->get($student->id);
            }
        }

        return view('attendance.students.index', compact('classes', 'students', 'date', 'class_id', 'section_id'));
    }

    public function scan(Request $request)
    {
        $data = $request->validate(['std_id' => 'required|digits:6'], [], ['std_id' => 'Std. ID']);
        $user = $request->user();
        $now = now(config('app.report_timezone'));
        $date = $now->toDateString();
        $time = $now->format('H:i:s');

        $message = DB::transaction(function () use ($user, $data, $date, $time) {
            $student = Student::where('academy_id', $user->academy_id)->where('roll_number', $data['std_id'])
                ->where('status', 'Active')->whereDate('attendance_start_date', '<=', $date)
                ->whereHas('academicClass', fn ($query) => $query->where('academy_id', $user->academy_id))
                ->lockForUpdate()->first();
            if (!$student) {
                throw ValidationException::withMessages(['std_id' => 'No eligible student was found for this Std. ID.']);
            }

            $attendance = Attendance::where('student_id', $student->id)->whereDate('date', $date)->lockForUpdate()->first()
                ?? new Attendance(['student_id' => $student->id, 'date' => $date]);
            $studentName = "{$student->name} (Std. ID {$student->roll_number})";
            if (in_array($attendance->status, ['Present', 'Late'], true) && $attendance->time_in) {
                return "$studentName was already marked {$attendance->status} today.";
            }

            $status = $this->statusAtCheckIn($attendance->status === 'Late' ? 'Late' : 'Present', $time, $student->academicClass);
            $attendance->fill([
                'academy_id' => $user->academy_id,
                'academic_class_id' => $student->academic_class_id,
                'section_id' => $student->section_id,
                'status' => $status,
                'time_in' => $time,
                'is_biometric' => true,
                'marked_by' => $user->id,
            ])->save();

            return "$studentName marked $status at {$time}.";
        }, 3);

        return back()->with('scan_success', $message);
    }

    // ==========================================
    // 2. SAVE BULK ATTENDANCE (Manual Tracking)
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'class_id'   => 'required',
            'date'       => 'required|date',
            'attendance' => 'required|array', 
        ]);

        $academyId = Auth::user()->academy_id;
        $date = $request->date;
        $classInfo = AcademicClass::find($request->class_id);

        foreach ($request->attendance as $student_id => $status) {
            
            // Late Check Logic based on Class Start Time
            $timeIn = $request->time_in[$student_id] ?? null;
            $status = $this->statusAtCheckIn($status, $timeIn, $classInfo);

            // UpdateOrCreate taake duplication na ho
            Attendance::updateOrCreate(
                [
                    'student_id' => $student_id,
                    'date'       => $date
                ],
                [
                    'academy_id'        => $academyId,
                    'academic_class_id' => $request->class_id,
                    'status'            => $status,
                    'time_in'           => $timeIn,
                    'is_biometric'      => 0, // 0 = Manual via Portal, 1 = Scanner machine
                    'marked_by'         => Auth::id(), // RECORDED: Kisne lagai hai
                    'late_comment'      => $request->comments[$student_id] ?? null,
                ]
            );
        }

        return back()->with('success', 'Attendance marked successfully!');
    }

    private function statusAtCheckIn(string $status, ?string $time, ?AcademicClass $class): string
    {
        if ($status !== 'Present' || !$time || !$class?->start_time) {
            return $status;
        }

        $cutoff = Carbon::parse($class->start_time)->addMinutes((int) $class->late_margin_minutes);

        return Carbon::parse($time)->greaterThan($cutoff) ? 'Late' : $status;
    }

    // ==========================================
    // 3. PROOFREAD & ABSENT SMS MODULE
    // ==========================================
    public function proofread(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        $date = $request->date ?? date('Y-m-d');
        
        // Sirf un bacho ko uthao jo ABSENT hain aur unko abhi tak SMS nahi gaya
        // Leave wale bache automatically is list se bahar hain kyunke unka status 'Leave' hoga.
        $absentees = Attendance::with(['student', 'academicClass'])
                               ->where('academy_id', $academyId)
                               ->whereDate('date', $date)
                               ->where('status', 'Absent')
                               ->where('sms_sent', false) // Protect from double SMS
                               ->get();

        return view('attendance.students.proofread', compact('absentees', 'date'));
    }

    // ==========================================
    // 4. DISPATCH SMS TO PARENTS
    // ==========================================
    public function sendSms(Request $request)
    {
        $request->validate([
            'attendance_ids' => 'required|array',
        ]);

        $attendances = Attendance::with('student')->whereIn('id', $request->attendance_ids)->get();

        // Yahan par humari SMS API ka logic aayega (e.g. Twilio, AlfaSMS)
        foreach ($attendances as $record) {
            $parentMobile = $record->student->mobile;
            $studentName = $record->student->name;
            $date = Carbon::parse($record->date)->format('d-M-Y');
            
            $message = "Dear Parent, your child {$studentName} is ABSENT today ({$date}). Please contact the administration.";
            
            // SMS API CALL YAHAN HOGI
            // Http::post('api_url', ['number' => $parentMobile, 'text' => $message]);
        }

        // System mein mark kar dein k SMS ja chuka hai taake list se hutt jaye
        Attendance::whereIn('id', $request->attendance_ids)->update(['sms_sent' => true]);

        return back()->with('success', count($request->attendance_ids) . ' Absent SMS sent successfully!');
    }
}
