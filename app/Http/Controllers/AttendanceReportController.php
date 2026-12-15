<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Support\ExaminationAccess;
use App\Support\ReportPreview;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'section' => ['sometimes', 'integer'],
            'date' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today'],
            'filter' => ['sometimes', 'in:all,absent'],
            'print' => ['sometimes', 'boolean'],
        ]);
        $user = $request->user();
        $sections = ExaminationAccess::sections($user, 'can_mark_attendance')
            ->orderBy('classes.name')->orderBy('sections.name')
            ->get(['sections.id', 'sections.name', 'classes.id as class_id', 'classes.name as class_name']);
        $section = isset($data['section']) ? $sections->firstWhere('id', $data['section']) : $sections->first();
        abort_if(isset($data['section']) && ! $section, 403);
        abort_unless($section || ($user->academy_id && $user->hasAnyRole(['Principal', 'Vice Principal', 'Reception Coordinator'])), 403);
        $date = $data['date'] ?? today()->toDateString();
        $absentOnly = ($data['filter'] ?? 'all') === 'absent';
        $rows = collect();
        if ($section) {
            $records = Attendance::where('academy_id', $user->academy_id)->onDay($date)
                ->where('academic_class_id', $section->class_id)
                ->where(fn ($query) => $query->where('section_id', $section->id)->orWhereNull('section_id'));
            $rows = Student::query()->leftJoinSub($records, 'daily', 'daily.student_id', '=', 'students.id')
                ->where('students.academy_id', $user->academy_id)->where('students.academic_class_id', $section->class_id)
                ->where('students.section_id', $section->id)
                ->where(fn ($query) => $query->where(fn ($active) => $active->where('students.status', 'Active')
                    ->where('students.attendance_start_date', '<', CarbonImmutable::parse($date)->addDay()->toDateString()))->orWhereNotNull('daily.id'))
                ->when($absentOnly, fn ($query) => $query->where('daily.status', 'Absent'))
                ->orderBy('students.roll_number')->orderBy('students.id')
                ->get(['students.roll_number', 'students.name', 'daily.status as attendance_status']);
        }

        $data = compact('sections', 'section', 'date', 'absentOnly', 'rows');
        if ($request->boolean('print')) {
            return ReportPreview::respond($request, 'attendance.report-print', $data, $absentOnly ? 'Absent Students' : 'Attendance List');
        }

        return view('attendance.report', $data);
    }
}
