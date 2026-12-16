<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use App\Support\ExaminationAccess;
use App\Support\PrintSelection;
use App\Support\ReportPreview;
use App\Support\ResultCardDetails;
use App\Support\ResultCardPdf;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class ExaminationReportController extends Controller
{
    public function cards(Request $request)
    {
        return $this->page($request, 'cards');
    }

    public function sheet(Request $request)
    {
        return $this->page($request, 'sheet');
    }

    public function sms(Request $request)
    {
        return $this->page($request, 'sms');
    }

    private function page(Request $request, string $mode)
    {
        $user = $request->user();
        $sections = ExaminationAccess::sections($user)->orderBy('classes.name')->orderBy('sections.name')
            ->get(['sections.id', 'sections.name', 'classes.id as class_id', 'classes.name as class_name']);
        abort_unless($sections->isNotEmpty() || ($user->academy_id && $user->hasAnyRole(['Principal', 'Vice Principal', 'Reception Coordinator'])), 403);
        abort_if($mode === 'sms' && ! ExaminationAccess::canManage($user), 403);
        $filters = $request->filled('section_id') ? $this->filters($request) : [];
        $section = $filters ? $sections->firstWhere('id', $filters['section_id']) : null;
        abort_if($filters && ! $section, 403);
        if (($request->boolean('print') || $request->routeIs('examinations.cards.print')) && $mode !== 'sms' && $section) {
            if ($mode === 'cards' && !$request->boolean('print_all') && empty($filters['students'])) {
                throw ValidationException::withMessages(['students' => 'Select at least one student to preview.']);
            }
            if ($mode === 'cards' && $request->boolean('print_all')) {
                unset($filters['students']);
            }

            $results = $this->results($user->academy_id, $filters);
            $academy = $user->academy;
            if ($mode === 'sheet') {
                $panels = $this->classSheetColumns($results);

                return ReportPreview::respond($request, 'examinations.class-sheet-print', compact('academy', 'results', 'filters', 'section', 'panels'), 'Class Result Sheet', 'Legal-L');
            }

            $details = ResultCardDetails::load($academy->id, $filters, $results);
            if ($request->boolean('pdf') && $results->isNotEmpty()) {
                return ReportPreview::pdf($academy, 'Result Cards', 'A4', true,
                    fn ($pdf, $brand) => (new ResultCardPdf($pdf, $academy, $details, $section, $brand))->render($results));
            }

            return ReportPreview::respond($request, 'examinations.period-print', compact('academy', 'results', 'details', 'section'), 'Result Cards', 'A4', true);
        }

        $groups = $section && $mode === 'sheet' ? DB::table('subject_groups')->where('academy_id', $user->academy_id)
            ->where('academic_class_id', $section->class_id)->orderBy('name')->get(['id', 'name']) : collect();
        $results = $section ? $this->results($user->academy_id, $filters) : collect();
        $configuration = config('services.result_sms');

        $testOptions = $section && $mode === 'sheet' ? DB::table('examinations')
            ->where('section_id', $section->id)->whereNotNull('published_at')
            ->whereBetween('exam_date', ExaminationAccess::period($filters))
            ->distinct()->orderBy('name')->pluck('name') : collect();
        return view('examinations.period-report', compact('mode', 'sections', 'section', 'groups', 'filters', 'results', 'configuration', 'testOptions'));
    }

    public function send(Request $request)
    {
        $user = $request->user();
        abort_unless(ExaminationAccess::canManage($user), 403);
        $filters = $this->filters($request);
        abort_unless(ExaminationAccess::sections($user)->where('sections.id', $filters['section_id'])->exists(), 403);
        validator($filters, ['students' => 'required|array|min:1|max:100'])->validate();
        $request->validate(['include_link' => 'sometimes|boolean',
            'link_only' => 'sometimes|boolean']);
        $configuration = config('services.result_sms');
        if (parse_url($configuration['url'] ?? '', PHP_URL_SCHEME) !== 'https' || empty($configuration['token'])) {
            return back()->withErrors(['sms' => 'Configure the result SMS gateway before sending.']);
        }
        $results = $this->results($user->academy_id, $filters);
        abort_if(array_diff($filters['students'], $results->keys()->all()), 403);
        $linkOnly = $request->boolean('link_only');
        $messages = [];
        foreach ($results as $result) {
            $student = $result['student'];
            if (! filled($student->mobile)) {
                continue;
            }
            $message = $linkOnly ? "Result card for {$student->name}." : "{$student->name} scored {$result['marks']}/{$result['maximum']}. Absent on {$result['absent']} paper(s).";
            if ($linkOnly || $request->boolean('include_link')) {
                $payload = Crypt::encryptString(json_encode([$user->academy_id, array_replace($filters, ['students' => [$student->id]])], JSON_THROW_ON_ERROR));
                $message .= ' '.URL::temporarySignedRoute('examinations.shared', now()->addDays(7), ['card' => $payload]);
            }
            $messages[$student->id] = ['body' => ['to' => $student->mobile, 'message' => $message],
                'key' => hash('sha256', json_encode([$user->academy_id, $student->id,
                    $result['entries']->pluck('paper_id')->sort()->values(), $linkOnly, $request->boolean('include_link')], JSON_THROW_ON_ERROR))];
        }

        $responses = $messages ? Http::pool(function (Pool $pool) use ($messages, $configuration) {
            foreach ($messages as $student => $message) {
                $pool->as((string) $student)->withToken($configuration['token'])->acceptJson()->timeout(5)
                    ->withHeaders(['Idempotency-Key' => $message['key']])->withoutRedirecting()
                    ->post($configuration['url'], $message['body']);
            }
        }, concurrency: 25) : [];
        $accepted = array_filter($responses, fn ($response) => $response instanceof Response && $response->successful());
        $sent = count($accepted);
        $failed = array_diff($results->keys()->all(), array_keys($accepted));
        $redirect = back()->with('success', "$sent message(s) accepted by the SMS gateway.");
        if ($failed) {
            $rolls = $results->only($failed)->pluck('student.roll_number')->implode(', ');
            $redirect->withErrors(['sms' => 'Delivery request failed or a mobile number is missing for Std. IDs '.$rolls.'.']);
        }

        return $redirect;
    }

    public function shared(Request $request)
    {
        [$academyId, $filters] = json_decode(Crypt::decryptString($request->query('card')), true, flags: JSON_THROW_ON_ERROR);
        $academy = Academy::findOrFail($academyId);
        abort_unless($academy->is_enabled, 404);
        $results = $this->results($academy->id, $filters);
        abort_unless($results->count() === 1, 404);
        $section = DB::table('sections')->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->where('sections.id', $filters['section_id'])->where('classes.academy_id', $academy->id)
            ->first(['sections.name', 'classes.name as class_name']);
        $details = ResultCardDetails::load($academy->id, $filters, $results);

        return response()->view('examinations.period-print', [
            'academy' => $academy, 'results' => $results, 'section' => $section, 'details' => $details,
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([...ExaminationAccess::PERIOD_RULES, 'section_id' => 'required|integer',
            'group_id' => 'nullable|integer', 'std_id' => 'nullable|digits:6', 'subject' => 'nullable|string|max:100',
            'tests' => 'nullable|string|max:500', 'test_choices' => 'sometimes|array|max:100',
            'test_choices.*' => 'required|string|max:150|distinct', 'students' => 'sometimes|array|list|max:2000',
            'students.*' => 'required|integer|distinct|min:1', 'selection' => ['nullable', 'string', 'max:24000', 'regex:/\A[0-9,]+\z/']]);
        if (!empty($data['selection'])) {
            $data['students'] = PrintSelection::ids($data['selection']);
            validator($data, ['students' => 'array|max:2000'])->validate();
        }
        unset($data['selection']);
        $data['tests'] = $data['test_choices'] ?? array_values(array_filter(array_map('trim', explode(',', $data['tests'] ?? '')), fn ($test) => $test !== ''));

        return $data;
    }

    private function results(int $academyId, array $filters): Collection
    {
        $query = DB::table('examination_marks as mark')
            ->join('examination_papers as paper', 'paper.id', '=', 'mark.examination_paper_id')
            ->join('examinations as exam', 'exam.id', '=', 'paper.examination_id')
            ->join('sections', 'sections.id', '=', 'exam.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->join('students', 'students.id', '=', 'mark.student_id')
            ->join('subjects', 'subjects.id', '=', 'paper.subject_id')
            ->where('classes.academy_id', $academyId)->where('students.academy_id', $academyId)->where('subjects.academy_id', $academyId)
            ->where('exam.section_id', $filters['section_id'])->whereNotNull('exam.published_at')->where('mark.excluded', false)
            ->whereBetween('exam.exam_date', ExaminationAccess::period($filters))
            ->when($filters['tests'], fn ($query, $tests) => $query->whereIn('exam.name', $tests))
            ->when($filters['group_id'] ?? null, fn ($query, $group) => $query->where('students.subject_group_id', $group))
            ->when($filters['subject'] ?? null, fn ($query, $subject) => $query->whereLike('subjects.name', "%{$subject}%"));

        $positions = null;
        if (isset($filters['students']) || isset($filters['std_id'])) {
            $totals = (clone $query)->selectRaw('students.id, SUM(mark.marks) as marks, SUM(paper.max_marks) as maximum')
                ->groupBy('students.id')->get()->mapWithKeys(fn ($row) => [
                    $row->id => $this->percentage((float) $row->marks, (int) $row->maximum),
                ]);
            $positions = $this->positions($totals);
            $query->when(isset($filters['students']), fn ($query) => $query->whereIntegerInRaw('students.id', $filters['students']))
                ->when($filters['std_id'] ?? null, fn ($query, $roll) => $query->where('students.roll_number', $roll));
        }

        $entries = $query->orderBy('exam.exam_date')->orderBy('exam.name')->orderBy('subjects.name')
            ->get(['students.id', 'students.roll_number', 'students.name', 'students.father_name', 'students.mobile', 'students.photo',
                'paper.id as paper_id', 'subjects.id as subject_id', 'subjects.name as subject_name', 'exam.name as test',
                'paper.max_marks', 'mark.marks', 'mark.absent']);
        $results = $entries->groupBy('id')->map(function ($entries) {
            $marks = $entries->sum('marks');
            $maximum = $entries->sum('max_marks');

            return ['student' => $entries->first(), 'entries' => $entries->keyBy('paper_id'), 'marks' => $marks,
                'maximum' => $maximum, 'absent' => $entries->where('absent', true)->count(),
                'percentage' => $this->percentage((float) $marks, (int) $maximum)];
        })->sortByDesc('percentage');
        $positions ??= $this->positions($results->map(fn ($result) => $result['percentage']));

        return $results->map(fn ($result, $id) => [...$result, 'position' => $positions[$id]]);
    }

    private function percentage(float $marks, int $maximum): float
    {
        return $maximum ? round($marks / $maximum * 100, 2) : 0.0;
    }

    private function positions(Collection $percentages): Collection
    {
        $previous = null;
        $position = $row = 0;
        return $percentages->sortDesc()->map(function ($percentage) use (&$previous, &$position, &$row) {
            $row++;
            if ($percentage !== $previous) {
                $position = $row;
                $previous = $percentage;
            }

            return $position;
        });
    }

    private function classSheetColumns(Collection $results): Collection
    {
        $subjects = [];
        foreach ($results as $result) {
            foreach ($result['entries'] as $entry) {
                $id = $entry->subject_id;
                $subjects[$id] ??= ['name' => $entry->subject_name, 'marks' => 0, 'maximum' => 0, 'papers' => []];
                $subjects[$id]['marks'] += $entry->marks ?? 0;
                $subjects[$id]['maximum'] += $entry->max_marks;
                $subjects[$id]['papers'][$entry->paper_id] = [
                    'id' => $entry->paper_id, 'subject_id' => $id, 'subject_name' => $entry->subject_name,
                    'test' => $entry->test, 'maximum' => $entry->max_marks,
                ];
            }
        }

        return collect($subjects)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->flatMap(function (array $subject) {
                $percentage = $subject['maximum'] ? $subject['marks'] / $subject['maximum'] * 100 : 0;

                return collect($subject['papers'])->sortBy('id')->values()->map(fn ($paper) => [...$paper, 'percentage' => $percentage]);
            })->chunk(12)->map(fn ($columns) => $columns->groupBy('subject_id'));
    }
}
