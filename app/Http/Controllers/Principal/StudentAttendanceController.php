<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\AcademicClass;
use App\Models\Leave;
use App\Support\StudentCardVerification;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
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
        $data = $request->validate([
            'class_id' => ['nullable', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $request->integer('class_id'))],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        // Classes with their sections load karein
        $classes = AcademicClass::with('sections')->where('academy_id', $academyId)->get();
        
        $students = collect();
        $date = $data['date'] ?? now(config('app.report_timezone'))->toDateString();
        $class_id = $data['class_id'] ?? null;
        $section_id = $data['section_id'] ?? null;

        if ($class_id) {
            $query = Student::where('academy_id', $academyId)
                            ->where('academic_class_id', $class_id)
                            ->where('status', 'Active');
            
            // Agar admin ne section bhi select kiya hai toh filter apply karo
            if ($section_id) {
                $query->where('section_id', $section_id);
            }
            
            $students = $query->orderBy('roll_number')->get(['id', 'name', 'roll_number']);

            // Fetch existing attendance
            $existingAttendance = Attendance::where('academy_id', $academyId)->onDay($date)
                ->whereIntegerInRaw('student_id', $students->modelKeys())->get()->keyBy('student_id');

            // Fetch leaves
            $leaves = Leave::where('academy_id', $academyId)
                           ->where('leaveable_type', Student::class)
                           ->where('status', 'Approved')
                           ->whereIntegerInRaw('leaveable_id', $students->modelKeys())
                           ->where('start_date', '<', Carbon::parse($date)->addDay()->toDateString())
                           ->where('end_date', '>=', $date)
                           ->pluck('leaveable_id')->flip();

            foreach($students as $student) {
                $student->attendance = $existingAttendance->get($student->id);
                $student->on_leave = $leaves->has($student->id);
            }
        }

        return view('attendance.students.index', compact('classes', 'students', 'date', 'class_id', 'section_id'));
    }

    public function scan(Request $request)
    {
        $data = $request->validate(['std_id' => 'required|digits:6'], [], ['std_id' => 'Std. ID']);
        $message = $this->checkIn($request, 'roll_number', $data['std_id'], 'std_id');

        return back()->with('scan_success', $message);
    }

    public function scanCard(Request $request, StudentCardVerification $cards)
    {
        $data = $request->validate(['card_qr' => ['required', 'string', 'max:512']]);
        $studentId = $cards->studentIdForAcademy($data['card_qr'], (int) $request->user()->academy_id);

        if ($studentId === null) {
            throw ValidationException::withMessages(['card_qr' => 'Not a valid student card for this academy.']);
        }

        $message = $this->checkIn($request, 'id', $studentId, 'card_qr');

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('qr_success', $message);
    }

    private function checkIn(Request $request, string $lookup, string|int $value, string $field): string
    {
        $user = $request->user();
        $now = now(config('app.report_timezone'));
        $date = $now->toDateString();
        $time = $now->format('H:i:s');

        return DB::transaction(function () use ($user, $lookup, $value, $field, $date, $time) {
            $student = Student::where('academy_id', $user->academy_id)->where($lookup, $value)
                ->where('status', 'Active')->where('attendance_start_date', '<', Carbon::parse($date)->addDay()->toDateString())
                ->whereHas('academicClass', fn ($query) => $query->where('academy_id', $user->academy_id))
                ->lockForUpdate()->first();
            if (!$student) {
                throw ValidationException::withMessages([
                    $field => $field === 'card_qr'
                        ? 'This card does not belong to an eligible student for today.'
                        : 'No eligible student was found for this Std. ID.',
                ]);
            }

            $attendance = Attendance::where('student_id', $student->id)->onDay($date)->lockForUpdate()->first()
                ?? new Attendance(['student_id' => $student->id, 'date' => $date]);
            abort_if($attendance->exists && (int) $attendance->academy_id !== (int) $user->academy_id, 409);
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
    }

    // ==========================================
    // 2. SAVE BULK ATTENDANCE (Manual Tracking)
    // ==========================================
    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'class_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'attendance' => ['required', 'array', 'max:2000'],
            'attendance.*' => ['required', Rule::in(Attendance::STATUSES)],
            'time_in' => ['sometimes', 'array', 'max:2000'],
            'time_in.*' => ['nullable', 'date_format:H:i,H:i:s'],
            'comments' => ['sometimes', 'array', 'max:2000'],
            'comments.*' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $class = AcademicClass::where('academy_id', $user->academy_id)->findOrFail($data['class_id']);
            $ids = array_keys($data['attendance']);
            $students = Student::where('academy_id', $user->academy_id)->where('academic_class_id', $class->id)
                ->where('status', 'Active')->whereIntegerInRaw('id', $ids)->orderBy('id')->lockForUpdate()->get(['id', 'section_id']);
            abort_if(array_diff($ids, $students->modelKeys()), 403);
            $existing = Attendance::whereIntegerInRaw('student_id', $ids)->onDay($data['date'])
                ->get(['student_id', 'academy_id', 'date']);
            abort_if($existing->contains(fn ($row) => (int) $row->academy_id !== (int) $user->academy_id), 409);
            $dates = $existing->keyBy('student_id');

            foreach ($students->chunk(75) as $batch) {
                $rows = $batch->map(function (Student $student) use ($user, $data, $class, $dates) {
                    $time = $data['time_in'][$student->id] ?? null;

                    return [
                        'academy_id' => $user->academy_id,
                        'student_id' => $student->id,
                        'academic_class_id' => $class->id,
                        'section_id' => $student->section_id,
                        'date' => $dates->get($student->id)?->getRawOriginal('date') ?? $data['date'],
                        'status' => $this->statusAtCheckIn($data['attendance'][$student->id], $time, $class),
                        'time_in' => $time,
                        'is_biometric' => false,
                        'marked_by' => $user->id,
                        'late_comment' => $data['comments'][$student->id] ?? null,
                    ];
                });
                Attendance::upsert($rows->all(), ['student_id', 'date'], [
                    'academic_class_id', 'section_id', 'status', 'time_in', 'is_biometric', 'marked_by', 'late_comment',
                ]);
            }
        }, 3);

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
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['date'] ?? now(config('app.report_timezone'))->toDateString();
        
        // Sirf un bacho ko uthao jo ABSENT hain aur unko abhi tak SMS nahi gaya
        // Leave wale bache automatically is list se bahar hain kyunke unka status 'Leave' hoga.
        $absentees = Attendance::with(['student', 'academicClass'])
                               ->where('academy_id', $academyId)
                               ->onDay($date)
                               ->where('status', 'Absent')
                               ->where('sms_sent', false) // Protect from double SMS
                               ->whereHas('student', fn ($query) => $query->where('academy_id', $academyId))
                               ->orderBy('id')->paginate(100)->withQueryString();

        return view('attendance.students.proofread', compact('absentees', 'date'));
    }

    // ==========================================
    // 4. DISPATCH SMS TO PARENTS
    // ==========================================
    public function sendSms(Request $request)
    {
        $data = $request->validate([
            'attendance_ids' => ['required', 'array', 'list', 'max:100'],
            'attendance_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $academyId = $request->user()->academy_id;
        $selected = Attendance::where('academy_id', $academyId)->whereIntegerInRaw('id', $data['attendance_ids'])
            ->whereHas('student', fn ($query) => $query->where('academy_id', $academyId));
        abort_unless((clone $selected)->count() === count($data['attendance_ids']), 403);

        $configuration = config('services.attendance_sms');
        if (parse_url($configuration['url'] ?? '', PHP_URL_SCHEME) !== 'https' || empty($configuration['token'])) {
            return back()->withErrors(['sms' => 'Configure the attendance SMS gateway before sending.']);
        }

        $sent = Cache::lock("attendance-sms:{$academyId}", 120)->get(function () use ($selected, $configuration) {
            $eligible = $selected->where('status', 'Absent')->where('sms_sent', false);
            $records = (clone $eligible)->with('student:id,name,mobile')->get()
                ->filter(fn ($record) => filled($record->student?->mobile));
            if ($records->isEmpty()) {
                return 0;
            }

            $responses = Http::pool(function (Pool $pool) use ($records, $configuration) {
                foreach ($records as $record) {
                    $date = Carbon::parse($record->date)->format('d-M-Y');
                    $pool->as((string) $record->id)->withToken($configuration['token'])->acceptJson()->timeout(5)
                        ->withHeaders(['Idempotency-Key' => hash('sha256', 'attendance:'.$record->id)])
                        ->withoutRedirecting()->post($configuration['url'], [
                            'to' => $record->student->mobile,
                            'message' => "Dear Parent, your child {$record->student->name} was absent on {$date}. Please contact the administration.",
                        ]);
                }
            }, concurrency: 15);
            $accepted = array_filter($responses, fn ($response) => $response instanceof Response && $response->successful());

            return $eligible->whereIntegerInRaw('id', array_keys($accepted))->update(['sms_sent' => true]);
        });
        if ($sent === false) {
            return back()->withErrors(['sms' => 'Another attendance SMS request is in progress.']);
        }

        $response = back()->with('success', "$sent message(s) accepted by the attendance SMS gateway.");
        if ($sent < count($data['attendance_ids'])) {
            $response->withErrors(['sms' => 'Some selected records were ineligible, missing a mobile number, or rejected by the gateway.']);
        }

        return $response;
    }
}
