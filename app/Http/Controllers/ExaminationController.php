<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Support\ExaminationAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class ExaminationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canManage = ExaminationAccess::canManage($user);
        $sections = ExaminationAccess::sections($user)->orderBy('classes.name')->orderBy('sections.name')
            ->get(['sections.id', 'sections.name', 'classes.name as class_name']);
        abort_unless($sections->isNotEmpty() || ($user->academy_id && $user->hasAnyRole(['Principal', 'Vice Principal', 'Reception Coordinator'])), 403);

        $exams = DB::table('examinations as exam')->join('sections', 'sections.id', '=', 'exam.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->whereIn('exam.section_id', $sections->pluck('id'))
            ->when(! $canManage, fn ($query) => $query->whereNotNull('exam.published_at'))
            ->orderByDesc('exam.exam_date')->orderByDesc('exam.id')
            ->paginate(15, ['exam.*', 'sections.name as section_name', 'classes.name as class_name']);

        return view('examinations.index', compact('canManage', 'sections', 'exams'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless(ExaminationAccess::canManage($user), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'section_id' => ['required', 'integer'],
            'exam_date' => ['required', 'date_format:Y-m-d'],
        ]);
        abort_unless(ExaminationAccess::sections($user)->where('sections.id', $data['section_id'])->exists(), 403);
        $id = DB::table('examinations')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('examinations.show', $id)->with('success', 'Examination created.');
    }

    public function show(Request $request, int $exam)
    {
        $user = $request->user();
        $exam = $this->exam($user, $exam);
        $subjects = $this->subjects($user, $exam)->get();
        $papers = $this->paperRows($user, $exam);
        $canEdit = ExaminationAccess::canManage($user) && $exam->published_at === null;

        return view('examinations.show', compact('exam', 'subjects', 'papers', 'canEdit'));
    }

    public function addPaper(Request $request, int $exam)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'integer'],
            'max_marks' => ['required', 'integer', 'between:1,9999'],
        ]);
        $user = $request->user();
        DB::transaction(function () use ($user, $exam, $data) {
            $exam = $this->draft($user, $exam);
            abort_unless($this->subjects($user, $exam)->where('subjects.id', $data['subject_id'])->exists(), 403);
            if (DB::table('examination_papers')->where('examination_id', $exam->id)->where('subject_id', $data['subject_id'])->exists()) {
                throw ValidationException::withMessages(['subject_id' => 'That subject already has a paper.']);
            }
            DB::table('examination_papers')->insert(['examination_id' => $exam->id, ...$data]);
        });

        return redirect()->route('examinations.show', $exam)->with('success', 'Subject paper added.');
    }

    public function saveMarks(Request $request, int $exam, int $paper)
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $request, $exam, $paper) {
            $exam = $this->draft($user, $exam);
            $paper = DB::table('examination_papers')->where('examination_id', $exam->id)->where('id', $paper)->first();
            abort_unless($paper, 404);
            $data = $request->validate([
                'marks' => ['required', 'array'],
                'marks.*' => ['nullable', 'regex:/\A(?:A|\d{1,4}(?:\.\d{1,2})?)\z/i'],
            ]);
            $ids = $this->roster($user, $exam, $paper->subject_id)->pluck('id')->all();
            abort_if(array_diff(array_keys($data['marks']), $ids), 403);

            foreach ($data['marks'] as $student => $value) {
                $key = ['examination_paper_id' => $paper->id, 'student_id' => $student];
                if ($value === null) {
                    DB::table('examination_marks')->where($key)->delete();

                    continue;
                }
                $absent = strtoupper($value) === 'A';
                if (! $absent && (float) $value > $paper->max_marks) {
                    throw ValidationException::withMessages(['marks' => 'Marks cannot exceed the paper maximum.']);
                }
                DB::table('examination_marks')->updateOrInsert($key, ['marks' => $absent ? null : $value, 'absent' => $absent]);
            }
        });

        return redirect()->route('examinations.show', $exam)->with('success', 'Marks saved.');
    }

    public function publish(Request $request, int $exam)
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $exam) {
            $exam = $this->draft($user, $exam);
            $papers = $this->paperRows($user, $exam);
            if ($papers->isEmpty() || $papers->contains(fn ($paper) => $paper->students->isEmpty()
                || $paper->students->contains(fn ($student) => ! $paper->marks->has($student->id)))) {
                throw ValidationException::withMessages(['results' => 'Enter a mark or record an absence for every student on every paper before publishing.']);
            }
            foreach ($papers as $paper) {
                DB::table('examination_marks')->where('examination_paper_id', $paper->id)
                    ->whereNotIn('student_id', $paper->students->pluck('id'))->delete();
            }
            DB::table('examinations')->where('id', $exam->id)->update(['published_at' => now(), 'updated_at' => now()]);
        });

        return redirect()->route('examinations.show', $exam)->with('success', 'Results published.');
    }

    public function print(Request $request, int $exam)
    {
        $user = $request->user();
        $exam = $this->exam($user, $exam);
        $papers = $this->paperRows($user, $exam);

        $summary = $papers->flatMap(fn ($paper) => $paper->students->map(fn ($student) => [
            'student' => $student, 'maximum' => $paper->max_marks, 'mark' => $paper->marks->get($student->id),
        ]))->groupBy('student.id')->map(function ($entries) {
            $graded = $entries->filter(fn ($entry) => $entry['mark']?->marks !== null);

            return [
                'student' => $entries->first()['student'],
                'marks' => $graded->sum('mark.marks'),
                'maximum' => $graded->sum('maximum'),
                'absent' => $entries->filter(fn ($entry) => $entry['mark']?->absent)->count(),
                'pending' => $entries->whereNull('mark')->count(),
            ];
        })->sortBy('student.roll_number');

        return view('examinations.print', compact('exam', 'papers', 'summary'));
    }

    private function exam(User $user, int $id, bool $lock = false): stdClass
    {
        $exam = DB::table('examinations as exam')->join('sections', 'sections.id', '=', 'exam.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->where('exam.id', $id)
            ->whereIn('exam.section_id', ExaminationAccess::sections($user)->select('sections.id'))
            ->when(! ExaminationAccess::canManage($user), fn ($query) => $query->whereNotNull('exam.published_at'))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first(['exam.*', 'classes.id as class_id', 'classes.name as class_name', 'sections.name as section_name']);
        abort_unless($exam, 404);

        return $exam;
    }

    private function draft(User $user, int $id): stdClass
    {
        abort_unless(ExaminationAccess::canManage($user), 403);
        $exam = $this->exam($user, $id, true);
        abort_if($exam->published_at, 409, 'Published results are locked.');

        return $exam;
    }

    private function subjects(User $user, stdClass $exam): \Illuminate\Database\Query\Builder
    {
        return DB::table('subjects')->join('subject_subject_group as membership', 'membership.subject_id', '=', 'subjects.id')
            ->join('subject_groups as groups', 'groups.id', '=', 'membership.subject_group_id')
            ->where('groups.academic_class_id', $exam->class_id)->where('groups.academy_id', $user->academy_id)
            ->where('subjects.academy_id', $user->academy_id)->distinct()
            ->orderBy('subjects.name')->select('subjects.id', 'subjects.name');
    }

    private function roster(User $user, stdClass $exam, int $subject): Builder
    {
        return Student::where('academy_id', $user->academy_id)->where('academic_class_id', $exam->class_id)
            ->where('section_id', $exam->section_id)->where('status', 'Active')
            ->whereHas('subjectGroup', fn ($query) => $query->where('academy_id', $user->academy_id)
                ->where('academic_class_id', $exam->class_id)
                ->whereHas('subjects', fn ($subjects) => $subjects->whereKey($subject)));
    }

    private function paperRows(User $user, stdClass $exam): Collection
    {
        return DB::table('examination_papers as paper')->join('subjects', 'subjects.id', '=', 'paper.subject_id')
            ->where('paper.examination_id', $exam->id)->where('subjects.academy_id', $user->academy_id)
            ->orderBy('subjects.name')->get(['paper.*', 'subjects.name as subject_name'])
            ->each(function ($paper) use ($user, $exam) {
                $paper->marks = DB::table('examination_marks')->where('examination_paper_id', $paper->id)->get()->keyBy('student_id');
                $students = $exam->published_at
                    ? Student::withTrashed()->where('academy_id', $user->academy_id)->whereKey($paper->marks->keys()->all())
                    : $this->roster($user, $exam, $paper->subject_id);
                $paper->students = $students->orderBy('roll_number')->orderBy('id')->get(['id', 'roll_number', 'name']);
            });
    }
}
