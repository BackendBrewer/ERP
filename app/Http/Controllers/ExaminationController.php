<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Support\ExaminationAccess;
use App\Support\ReportPreview;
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

        if ($canManage) {
            $filter = $request->validate(['section_id' => 'nullable|integer', 'month' => 'nullable|integer|between:1,12',
                'year' => 'nullable|integer|between:1900,9999', 'q' => 'nullable|string|max:100']);
            $lists = DB::table('examination_papers as paper')
                ->join('examinations as exam', 'exam.id', '=', 'paper.examination_id')
                ->join('sections', 'sections.id', '=', 'exam.section_id')
                ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
                ->join('subjects', 'subjects.id', '=', 'paper.subject_id')
                ->leftJoin('users', 'users.id', '=', 'paper.added_by')
                ->whereIn('exam.section_id', $sections->pluck('id'))->where('subjects.academy_id', $user->academy_id)
                ->when($filter['section_id'] ?? null, fn ($query, $section) => $query->where('exam.section_id', $section))
                ->when($filter['month'] ?? null, fn ($query, $month) => $query->whereMonth('exam.exam_date', $month))
                ->when($filter['year'] ?? null, fn ($query, $year) => $query->whereYear('exam.exam_date', $year))
                ->when($filter['q'] ?? null, fn ($query, $q) => $query->where(fn ($query) => $query
                    ->whereLike('exam.name', "%{$q}%")->orWhereLike('subjects.name', "%{$q}%")
                    ->orWhereLike('classes.name', "%{$q}%")->orWhereLike('sections.name', "%{$q}%")
                    ->orWhereLike('users.name', "%{$q}%")))
                ->orderByDesc('exam.exam_date')->orderByDesc('paper.id')
                ->paginate(25, ['paper.*', 'exam.name', 'exam.published_at',
                    'sections.name as section_name', 'classes.name as class_name', 'subjects.name as subject_name',
                    'users.name as author', 'exam.created_at as exam_created_at'])->withQueryString();

            $drafts = DB::table('examinations as exam')->whereIn('section_id', $sections->pluck('id'))
                ->whereNull('published_at')->whereNotExists(fn ($query) => $query->from('examination_papers')
                    ->whereColumn('examination_id', 'exam.id'))->orderByDesc('exam.id')->get(['id', 'name']);

            return view('examinations.awards', compact('sections', 'lists', 'drafts'));
        }

        $exams = DB::table('examinations as exam')->join('sections', 'sections.id', '=', 'exam.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->whereIn('exam.section_id', $sections->pluck('id'))
            ->when(! $canManage, fn ($query) => $query->whereNotNull('exam.published_at'))
            ->orderByDesc('exam.exam_date')->orderByDesc('exam.id')
            ->paginate(15, ['exam.*', 'sections.name as section_name', 'classes.name as class_name']);

        return view('examinations.index', compact('canManage', 'sections', 'exams'));
    }

    public function awardForm(Request $request)
    {
        $user = $request->user();
        abort_unless(ExaminationAccess::canManage($user), 403);
        $blank = $request->boolean('blank') || $request->boolean('print');
        $paper = $exam = $preview = null;
        if ($request->filled('paper')) {
            $data = $request->validate(['exam' => 'required|integer', 'paper' => 'required|integer']);
            $exam = $this->exam($user, $data['exam']);
            $paper = $this->paperRows($user, $exam, $data['paper'])->first();
            abort_unless($paper, 404);
        } elseif ($request->boolean('preview')) {
            $rules = $this->awardRules();
            if ($blank) {
                $rules['max_marks'] = 'nullable|integer|between:1,9999';
            }
            $preview = $request->validate($rules);
            $section = $this->awardSection($user, $preview);
            $exam = (object) [...$preview, 'class_id' => $section->class_id, 'class_name' => $section->class_name,
                'section_name' => $section->section_name, 'exam_date' => ExaminationAccess::period($preview)[0], 'published_at' => null];
            if ($existing = $this->matchingAward($preview)) {
                return redirect()->route('examinations.awards.create', [
                    'exam' => $existing->examination_id, 'paper' => $existing->id, 'blank' => $blank, 'pdf' => $request->boolean('pdf'),
                ]);
            }
            $paper = (object) ['subject_name' => $this->subjects($user, $section)->where('subjects.id', $preview['subject_id'])->firstOrFail()->name,
                'max_marks' => $preview['max_marks'] ?? null, 'marks' => collect(),
                'students' => $this->roster($user, $exam, $preview['subject_id'])->orderBy('roll_number')->orderBy('id')->get()];
        }

        if ($blank && $paper) {
            return ReportPreview::respond($request, 'examinations.blank-award-print', [
                'academy' => $user->academy, 'exam' => $exam, 'paper' => $paper,
                'testDate' => now(config('app.report_timezone'))->format('d-M-Y'),
            ], 'Award List - '.$paper->subject_name, 'A4', preferLogo: true);
        }

        $sections = ExaminationAccess::sections($user)->orderBy('classes.name')->orderBy('sections.name')
            ->get(['sections.id', 'sections.name', 'classes.id as class_id', 'classes.name as class_name']);
        $subjectOptions = $sections->unique('class_id')->mapWithKeys(fn ($section) => [
            $section->class_id => $this->subjects($user, $section)->get(),
        ]);

        return view('examinations.award-form', compact('sections', 'subjectOptions', 'exam', 'paper', 'preview'));
    }

    private function awardRules(): array
    {
        return [...ExaminationAccess::PERIOD_RULES, 'section_id' => 'required|integer',
            'subject_id' => 'required|integer', 'name' => 'required|string|max:150',
            'max_marks' => 'required|integer|between:1,9999'];
    }

    private function awardSection(User $user, array $data, bool $lock = false): stdClass
    {
        $section = ExaminationAccess::sections($user)->where('sections.id', $data['section_id'])
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first(['sections.id', 'sections.name as section_name', 'classes.id as class_id', 'classes.name as class_name']);
        abort_unless($section && $this->subjects($user, $section)->where('subjects.id', $data['subject_id'])->exists(), 403);

        return $section;
    }

    private function matchingTest(array $data): \Illuminate\Database\Query\Builder
    {
        return DB::table('examinations')->where('section_id', $data['section_id'])->where('name', $data['name'])
            ->whereBetween('exam_date', ExaminationAccess::period($data))->orderBy('id');
    }

    private function matchingAward(array $data): ?stdClass
    {
        return DB::table('examination_papers')->where('subject_id', $data['subject_id'])
            ->whereIn('examination_id', $this->matchingTest($data)->reorder()->select('id'))
            ->orderBy('examination_id')->first();
    }

    public function storeAward(Request $request)
    {
        $user = $request->user();
        abort_unless(ExaminationAccess::canManage($user), 403);
        $this->unpackAwardRows($request);
        $data = $request->validate([...$this->awardRules(), ...$this->markRules()]);
        [$examId, $paperId] = DB::transaction(function () use ($user, $data) {
            $section = $this->awardSection($user, $data, true);
            $period = ExaminationAccess::period($data);
            $test = ['section_id' => $section->id, 'name' => $data['name']];
            $exam = $this->matchingTest($data)->whereNull('published_at')->lockForUpdate()->first();
            if ($this->matchingAward($data)) {
                throw ValidationException::withMessages(['subject_id' => 'This award list already exists. Open it from Manage Award Lists.']);
            }
            $examId = $exam?->id ?? DB::table('examinations')->insertGetId([...$test, 'exam_date' => $period[0],
                'created_at' => now(), 'updated_at' => now()]);
            $paperId = DB::table('examination_papers')->insertGetId(['examination_id' => $examId,
                'subject_id' => $data['subject_id'], 'max_marks' => $data['max_marks'], 'added_by' => $user->id, 'created_at' => now()]);
            $this->writeMarks($user, (object) [...$test, 'class_id' => $section->class_id, 'published_at' => null],
                (object) ['id' => $paperId, 'subject_id' => $data['subject_id'], 'max_marks' => $data['max_marks']], $data);

            return [$examId, $paperId];
        }, 3);

        return redirect()->route('examinations.awards.create', ['exam' => $examId, 'paper' => $paperId])->with('success', 'Award list saved.');
    }

    public function deletePaper(Request $request, int $exam, int $paper)
    {
        DB::transaction(function () use ($request, $exam, $paper) {
            $user = $request->user();
            $this->managedExam($user, $exam);
            abort_unless($this->managedPaper($user, $exam, $paper)->delete(), 404);
            if (! DB::table('examination_papers')->where('examination_id', $exam)->exists()) {
                DB::table('examinations')->where('id', $exam)->delete();
            }
        }, 3);

        return redirect()->route('examinations.index')->with('success', 'Award list deleted.');
    }

    private function processingSections(User $user): \Illuminate\Database\Query\Builder
    {
        abort_unless(ExaminationAccess::canManage($user), 403);

        return ExaminationAccess::sections($user);
    }

    public function processForm(Request $request)
    {
        $classes = $this->processingSections($request->user())->distinct()->orderBy('classes.name')
            ->get(['classes.id', 'classes.name']);

        return view('examinations.process', compact('classes'));
    }

    public function process(Request $request)
    {
        $user = $request->user();
        $sections = $this->processingSections($user);
        $data = $request->validate([...ExaminationAccess::PERIOD_RULES, 'class_id' => 'required|integer']);
        $processed = DB::transaction(function () use ($user, $data, $sections) {
            $sectionIds = $sections->where('classes.id', $data['class_id'])->orderBy('sections.id')
                ->lockForUpdate()->pluck('sections.id');
            abort_if($sectionIds->isEmpty(), 403);
            $ids = DB::table('examinations')->whereIn('section_id', $sectionIds)
                ->whereBetween('exam_date', ExaminationAccess::period($data))
                ->whereExists(fn ($query) => $query->from('examination_papers')->whereColumn('examination_id', 'examinations.id'))
                ->orderBy('id')->pluck('id');
            if ($ids->isEmpty()) {
                throw ValidationException::withMessages(['results' => 'No award lists were found for this class and month.']);
            }
            $count = 0;
            foreach ($ids as $id) {
                $exam = $this->exam($user, $id, true);
                if (! $exam->published_at) {
                    $count += $this->publishExam($user, $exam);
                }
            }

            return $count;
        }, 3);

        return back()->withInput()->with('success', $processed ? "$processed award list(s) processed." : 'All matching award lists were already processed.');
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
            DB::table('examination_papers')->insert(['examination_id' => $exam->id, ...$data,
                'added_by' => $user->id, 'created_at' => now()]);
        });

        return redirect()->route('examinations.show', $exam)->with('success', 'Subject paper added.');
    }

    public function saveMarks(Request $request, int $exam, int $paper)
    {
        $user = $request->user();
        $this->unpackAwardRows($request);
        DB::transaction(function () use ($user, $request, $exam, $paper) {
            $exam = $request->routeIs('examinations.awards.update')
                ? $this->managedExam($user, $exam)
                : $this->draft($user, $exam);
            $paperQuery = $this->managedPaper($user, $exam->id, $paper);
            $paper = $paperQuery->firstOrFail();
            $this->writeMarks($user, $exam, $paper, $request->validate($this->markRules()));

            if ($paper->added_by === null && DB::table('examination_marks')->where('examination_paper_id', $paper->id)->exists()) {
                $paperQuery->update(['added_by' => $user->id]);
            }
        });

        return ($request->routeIs('examinations.awards.update') || $request->boolean('award_form')
            ? redirect()->route('examinations.awards.create', ['exam' => $exam, 'paper' => $paper])
            : redirect()->route('examinations.show', $exam))->with('success', 'Marks saved.');
    }

    private function unpackAwardRows(Request $request): void
    {
        if (! $request->has('award_rows')) {
            return;
        }

        $payload = $request->validate(['award_rows' => 'required|string|max:150000|json']);
        $rows = json_decode($payload['award_rows'], true);
        $request->merge(['marks' => $rows['marks'] ?? null, 'excluded' => $rows['excluded'] ?? []]);
    }

    private function markRules(): array
    {
        return ['marks' => 'required|array|max:2000', 'marks.*' => ['nullable', 'regex:/\A(?:A|-1|\d{1,4}(?:\.\d{1,2})?)\z/i'],
            'excluded' => 'sometimes|array|max:2000', 'excluded.*' => 'in:1', 'award_form' => 'sometimes|in:1'];
    }

    private function writeMarks(User $user, stdClass $exam, stdClass $paper, array $data): void
    {
        $excluded = $data['excluded'] ?? [];
        $input = $data['marks'] + array_fill_keys(array_keys($excluded), null);
        $ids = $exam->published_at
            ? DB::table('examination_marks as mark')->join('students', 'students.id', '=', 'mark.student_id')
                ->where('mark.examination_paper_id', $paper->id)->where('students.academy_id', $user->academy_id)
                ->whereIntegerInRaw('mark.student_id', array_keys($input))->pluck('mark.student_id')->all()
            : $this->roster($user, $exam, $paper->subject_id)->whereIntegerInRaw('students.id', array_keys($input))->pluck('id')->all();
        abort_if(array_diff(array_keys($input), $ids), 403);

        $delete = [];
        $rows = [];
        foreach ($input as $student => $value) {
            $skip = isset($excluded[$student]);
            if (! $skip && $value === null) {
                if ($exam->published_at) {
                    throw ValidationException::withMessages(['marks' => 'Enter marks, record an absence, or exclude the student.']);
                }
                $delete[] = $student;
                continue;
            }
            $absent = ! $skip && in_array(strtoupper((string) $value), ['A', '-1'], true);
            if (! $skip && ! $absent && (float) $value > $paper->max_marks) {
                throw ValidationException::withMessages(['marks' => 'Marks cannot exceed the paper maximum.']);
            }
            $rows[] = ['examination_paper_id' => $paper->id, 'student_id' => $student,
                'marks' => $skip || $absent ? null : $value, 'absent' => $absent, 'excluded' => $skip];
        }
        if ($delete) {
            DB::table('examination_marks')->where('examination_paper_id', $paper->id)->whereIntegerInRaw('student_id', $delete)->delete();
        }
        foreach (array_chunk($rows, 150) as $batch) {
            DB::table('examination_marks')->upsert($batch, ['examination_paper_id', 'student_id'], ['marks', 'absent', 'excluded']);
        }
    }

    public function publish(Request $request, int $exam)
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $exam) {
            $exam = $this->draft($user, $exam);
            $this->publishExam($user, $exam);
        });

        return redirect()->route('examinations.show', $exam)->with('success', 'Results published.');
    }

    private function publishExam(User $user, stdClass $exam): int
    {
        $papers = $this->paperRows($user, $exam);
        foreach ($papers as $paper) {
            if ($paper->students->isEmpty() || $paper->students->contains(fn ($student) => ! $paper->marks->has($student->id))) {
                throw ValidationException::withMessages(['results' => "{$exam->class_name} / {$exam->section_name}, {$exam->name}, {$paper->subject_name}: enter marks, record absences, or exclude students before processing."]);
            }
            DB::table('examination_marks')->where('examination_paper_id', $paper->id)
                ->whereIntegerNotInRaw('student_id', $paper->students->modelKeys())->delete();
        }
        if ($papers->isEmpty()) {
            throw ValidationException::withMessages(['results' => 'Add an award list before processing.']);
        }
        DB::table('examinations')->where('id', $exam->id)->update(['published_at' => now(), 'updated_at' => now()]);

        return $papers->count();
    }

    public function print(Request $request, int $exam)
    {
        $user = $request->user();
        $exam = $this->exam($user, $exam);
        if ($request->boolean('review') && ! $request->boolean('pdf') && ! $exam->published_at) {
            return view('examinations.proofread-preview', compact('exam'));
        }
        $papers = $this->paperRows($user, $exam);

        $summary = $papers->flatMap(fn ($paper) => $paper->students->reject(fn ($student) => $paper->marks->get($student->id)?->excluded)->map(fn ($student) => [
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

        return ReportPreview::respond($request, 'examinations.print', compact('exam', 'papers', 'summary'),
            $exam->published_at ? 'Published Result Sheet' : 'Proofread Result Sheet');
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
        $exam = $this->managedExam($user, $id);
        abort_if($exam->published_at, 409, 'Published results are locked.');

        return $exam;
    }

    private function managedExam(User $user, int $id): stdClass
    {
        abort_unless(ExaminationAccess::canManage($user), 403);

        return $this->exam($user, $id, true);
    }

    private function managedPaper(User $user, int $exam, int $paper): \Illuminate\Database\Query\Builder
    {
        return DB::table('examination_papers')->where('examination_id', $exam)->where('id', $paper)
            ->whereIn('subject_id', DB::table('subjects')->where('academy_id', $user->academy_id)->select('id'));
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

    private function paperRows(User $user, stdClass $exam, ?int $id = null): Collection
    {
        $papers = DB::table('examination_papers as paper')->join('subjects', 'subjects.id', '=', 'paper.subject_id')
            ->where('paper.examination_id', $exam->id)->where('subjects.academy_id', $user->academy_id)
            ->when($id !== null, fn ($query) => $query->where('paper.id', $id))
            ->orderBy('subjects.name')->get(['paper.*', 'subjects.name as subject_name']);
        if ($papers->isEmpty()) {
            return $papers;
        }

        $marks = DB::table('examination_marks')->whereIntegerInRaw('examination_paper_id', $papers->pluck('id'))
            ->get()->groupBy('examination_paper_id');
        $studentQuery = Student::where('academy_id', $user->academy_id)->orderBy('roll_number')->orderBy('id');
        $columns = ['id', 'roll_number', 'name', 'father_name', 'photo', 'subject_group_id'];
        if ($exam->published_at) {
            $students = $studentQuery->withTrashed()->whereIntegerInRaw('id', $marks->flatten(1)->pluck('student_id')->unique())
                ->get($columns);

            return $papers->each(function ($paper) use ($marks, $students) {
                $paper->marks = ($marks->get($paper->id) ?? collect())->keyBy('student_id');
                $paper->students = $students->filter(fn ($student) => $paper->marks->has($student->id));
            });
        }

        $memberships = DB::table('subject_subject_group as membership')->join('subject_groups as groups', 'groups.id', '=', 'membership.subject_group_id')
            ->where('groups.academy_id', $user->academy_id)->where('groups.academic_class_id', $exam->class_id)
            ->whereIntegerInRaw('membership.subject_id', $papers->pluck('subject_id'))
            ->get(['membership.subject_id', 'membership.subject_group_id']);
        $groups = $memberships->groupBy('subject_id')->map(fn ($rows) => $rows->pluck('subject_group_id')->flip());
        $students = $studentQuery->where('academic_class_id', $exam->class_id)->where('section_id', $exam->section_id)
            ->where('status', 'Active')->whereIntegerInRaw('subject_group_id', $memberships->pluck('subject_group_id')->unique())->get($columns);

        return $papers->each(function ($paper) use ($marks, $groups, $students) {
            $paper->marks = ($marks->get($paper->id) ?? collect())->keyBy('student_id');
            $groupIds = $groups->get($paper->subject_id) ?? collect();
            $paper->students = $students->filter(fn ($student) => $groupIds->has($student->subject_group_id));
        });
    }
}
