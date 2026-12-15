<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Support\SectionAssignments;
use App\Support\TeachingAssignments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as AssignmentQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;

class AssignedAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'assignment' => ['sometimes', 'integer'],
            'date' => ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $assignments = $this->options($request)->get();
        $assignment = isset($data['assignment']) ? $assignments->firstWhere('id', $data['assignment']) : $assignments->first();
        abort_unless($assignment, 403);

        $date = $data['date'] ?? today()->toDateString();
        $students = $this->students($request, $assignment)->orderBy('roll_number')->orderBy('id')->get();
        $statuses = Attendance::STATUSES;
        $recorded = Attendance::where('academy_id', $request->user()->academy_id)
            ->whereIntegerInRaw('student_id', $students->modelKeys())->onDay($date)->pluck('status', 'student_id');

        $routePrefix = $this->routePrefix($request);

        return view('attendance.assigned', compact('assignments', 'assignment', 'date', 'students', 'statuses', 'recorded', 'routePrefix'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'attendance' => ['required', 'array', 'max:2000'],
            'attendance.*' => ['nullable', Rule::in(Attendance::STATUSES)],
        ]);
        $statuses = array_filter($data['attendance'], fn ($status) => $status !== null);

        DB::transaction(function () use ($request, $data, $statuses) {
            $assignment = $this->authorizedAssignment($request, $data['assignment']);
            $students = $this->students($request, $assignment)->whereIntegerInRaw('id', array_keys($statuses))
                ->orderBy('id')->lockForUpdate()->get(['id', 'academy_id', 'academic_class_id', 'section_id']);
            abort_if(array_diff(array_keys($statuses), $students->modelKeys()) !== [], 403);
            $existing = Attendance::whereIntegerInRaw('student_id', $students->modelKeys())->onDay($data['date'])
                ->get(['student_id', 'academy_id', 'date']);
            abort_if($existing->contains(fn ($row) => (int) $row->academy_id !== (int) $request->user()->academy_id), 409);
            $dates = $existing->keyBy('student_id');

            foreach ($students->chunk(75) as $batch) {
                Attendance::upsert($batch->map(fn (Student $student) => [
                    'academy_id' => $student->academy_id,
                    'student_id' => $student->id,
                    'academic_class_id' => $student->academic_class_id,
                    'section_id' => $student->section_id,
                    'date' => $dates->get($student->id)?->getRawOriginal('date') ?? $data['date'],
                    'status' => $statuses[$student->id],
                    'marked_by' => $request->user()->id,
                ])->all(), ['student_id', 'date'], ['academic_class_id', 'section_id', 'status', 'marked_by']);
            }
        }, 3);

        return redirect()->route($this->routePrefix($request).'.index', ['assignment' => $data['assignment'], 'date' => $data['date']])
            ->with('success', $statuses ? 'Attendance saved.' : 'No attendance selected.');
    }

    private function authorizedAssignment(Request $request, int $id): stdClass
    {
        $assignment = $this->options($request)
            ->where('assignment.id', $id)->lockForUpdate()->first();
        abort_unless($assignment, 403);

        return $assignment;
    }

    private function routePrefix(Request $request): string
    {
        return $request->routeIs('teacher.attendance.*') ? 'teacher.attendance' : 'coordinator.attendance';
    }

    private function options(Request $request): AssignmentQuery
    {
        return $request->routeIs('teacher.attendance.*')
            ? TeachingAssignments::options($request->user(), 'can_mark_attendance')
            : SectionAssignments::options($request->user(), 'can_mark_attendance');
    }

    private function students(Request $request, stdClass $assignment): Builder
    {
        $user = $request->user();
        $students = SectionAssignments::students($user, $assignment)->where('status', 'Active');

        if (isset($assignment->subject_id)) {
            $students->whereHas('subjectGroup', fn ($group) => $group
                ->where('academy_id', $user->academy_id)
                ->where('academic_class_id', $assignment->class_id)
                ->whereHas('subjects', fn ($subjects) => $subjects->whereKey($assignment->subject_id)));
        }

        return $students;
    }
}
