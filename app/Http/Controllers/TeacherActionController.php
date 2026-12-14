<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Support\TeachingAssignments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;

class TeacherActionController extends Controller
{
    private const ATTENDANCE_STATUSES = ['Present', 'Absent', 'Leave', 'Late'];

    public function attendance(Request $request): View
    {
        $data = $request->validate([
            'assignment' => ['sometimes', 'integer'],
            'date' => ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $assignments = TeachingAssignments::options($request->user(), 'can_mark_attendance')->get();
        abort_if($assignments->isEmpty(), 403);
        $assignment = isset($data['assignment']) ? $assignments->firstWhere('id', $data['assignment']) : $assignments->first();
        abort_unless($assignment, 403);

        $date = $data['date'] ?? today()->toDateString();
        $students = $this->students($request, $assignment)->orderBy('roll_number')->orderBy('id')->get();
        $statuses = self::ATTENDANCE_STATUSES;
        $recorded = Attendance::where('academy_id', $request->user()->academy_id)
            ->whereIn('student_id', $students->modelKeys())->where('date', $date)->pluck('status', 'student_id');

        return view('teacher.attendance', compact('assignments', 'assignment', 'date', 'students', 'statuses', 'recorded'));
    }

    public function saveAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'attendance' => ['required', 'array'],
            'attendance.*' => ['nullable', Rule::in(self::ATTENDANCE_STATUSES)],
        ]);
        $statuses = array_filter($data['attendance'], fn ($status) => $status !== null);

        DB::transaction(function () use ($request, $data, $statuses) {
            $assignment = $this->authorizedAssignment($request, 'can_mark_attendance', $data['assignment']);
            $students = $this->students($request, $assignment)->whereKey(array_keys($statuses))->get();
            abort_if(array_diff(array_keys($statuses), $students->modelKeys()) !== [], 403);

            if ($students->isNotEmpty()) {
                Attendance::upsert($students->map(fn (Student $student) => [
                    'academy_id' => $student->academy_id,
                    'student_id' => $student->id,
                    'academic_class_id' => $student->academic_class_id,
                    'section_id' => $student->section_id,
                    'date' => $data['date'],
                    'status' => $statuses[$student->id],
                    'marked_by' => $request->user()->id,
                ])->all(), ['student_id', 'date'], ['academic_class_id', 'section_id', 'status', 'marked_by']);
            }
        });

        return redirect()->route('teacher.attendance.index', ['assignment' => $data['assignment'], 'date' => $data['date']])
            ->with('success', $statuses ? 'Attendance saved.' : 'No attendance selected.');
    }

    public function announcements(Request $request): View
    {
        $assignments = TeachingAssignments::options($request->user(), 'can_send_announcements')->get();
        abort_if($assignments->isEmpty(), 403);

        return view('teacher.announcements', compact('assignments'));
    }

    public function publishAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $assignment = $this->authorizedAssignment($request, 'can_send_announcements', $data['assignment']);
            DB::table('class_announcements')->insert([
                'academy_id' => $request->user()->academy_id,
                'section_id' => $assignment->section_id,
                'subject_id' => $assignment->subject_id,
                'published_by' => $request->user()->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('announcements.index')->with('success', 'Announcement published.');
    }

    private function authorizedAssignment(Request $request, string $permission, int $id): stdClass
    {
        $assignment = TeachingAssignments::options($request->user(), $permission)
            ->where('assignment.id', $id)->lockForUpdate()->first();
        abort_unless($assignment, 403);

        return $assignment;
    }

    private function students(Request $request, stdClass $assignment): Builder
    {
        return Student::where('academy_id', $request->user()->academy_id)
            ->where('academic_class_id', $assignment->class_id)->where('section_id', $assignment->section_id)
            ->where('status', 'Active')
            ->whereHas('subjectGroup', fn ($group) => $group
                ->where('academy_id', $request->user()->academy_id)
                ->where('academic_class_id', $assignment->class_id)
                ->whereHas('subjects', fn ($subjects) => $subjects->whereKey($assignment->subject_id)));
    }
}
