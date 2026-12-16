<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResultCardDetails
{
    private function __construct(
        public readonly CarbonImmutable $month,
        private readonly ?int $activeDays,
        private readonly Collection $attendance,
        private readonly Collection $history,
    ) {}

    public static function load(int $academy, array $filters, Collection $results): self
    {
        [$start, $end] = ExaminationAccess::period($filters);
        $month = CarbonImmutable::parse($start);
        if ($results->isEmpty()) {
            return new self($month, null, collect(), collect());
        }

        $sessionStart = CarbonImmutable::create($month->month < 4 ? $month->year - 1 : $month->year, 4, 1);
        $studentIds = $results->keys()->all();
        $section = $filters['section_id'];
        $attendanceQuery = DB::table('attendances')->where('academy_id', $academy)->where('section_id', $section)
            ->whereBetween('date', [$start, $end]);
        $activeDays = (clone $attendanceQuery)->distinct()->count('date');
        $attendance = $attendanceQuery->whereIntegerInRaw('student_id', $studentIds)->groupBy('student_id')
            ->selectRaw("student_id, COUNT(CASE WHEN status IN ('Present', 'Late') THEN 1 END) AS attended")
            ->pluck('attended', 'student_id');

        $history = DB::table('examination_marks as mark')
            ->join('examination_papers as paper', 'paper.id', '=', 'mark.examination_paper_id')
            ->join('examinations as exam', 'exam.id', '=', 'paper.examination_id')
            ->join('subjects', 'subjects.id', '=', 'paper.subject_id')
            ->where('subjects.academy_id', $academy)->where('exam.section_id', $section)
            ->whereNotNull('exam.published_at')->where('mark.excluded', false)
            ->whereBetween('exam.exam_date', [$sessionStart->toDateString(), $end])
            ->whereIntegerInRaw('mark.student_id', $studentIds)
            ->selectRaw('mark.student_id, paper.subject_id, subjects.name AS subject, SUBSTR(exam.exam_date, 1, 7) AS month_key')
            ->selectRaw('SUM(paper.max_marks) AS maximum, SUM(mark.marks) AS marks')
            ->groupBy('mark.student_id', 'paper.subject_id', 'subjects.name', 'month_key')
            ->orderBy('month_key')->orderBy('subjects.name')->get()->groupBy('student_id');

        return new self($month, $activeDays ?: null, $attendance, $history);
    }

    public function card(array $result): array
    {
        $student = $result['student'];
        $entries = $result['entries'];
        $tests = $entries->pluck('test')->unique()->values();
        $current = $entries->groupBy('subject_id')->sortBy('0.subject_name');
        $assessments = $tests->chunk(5)->map(function (Collection $tests) use ($current, $entries) {
            $rows = $current->map(function (Collection $subject) use ($tests) {
                $byTest = $subject->groupBy('test');

                return [$subject->first()->subject_name, ...$tests->map(fn ($test) => self::summary($byTest->get($test))), self::summary($subject)];
            })->values();
            $byTest = $entries->groupBy('test');
            $rows->push(['Total', ...$tests->map(fn ($test) => self::summary($byTest[$test])), self::summary($entries)]);

            return ['headers' => ['Subject', ...$tests, 'Overall'], 'rows' => $rows];
        });

        $history = $this->history->get($student->id, collect());
        $subjects = $history->pluck('subject', 'subject_id')->sort(SORT_NATURAL | SORT_FLAG_CASE);
        $months = $history->groupBy('month_key')->map->keyBy('subject_id');
        $historyTables = $subjects->chunk(8)->map(function (Collection $subjects) use ($months) {
            $rows = $months->map(function (Collection $entries, string $month) use ($subjects) {
                return [CarbonImmutable::parse($month.'-01')->format('M-y'), ...$subjects->keys()->map(function ($id) use ($entries) {
                    $entry = $entries->get($id);

                    return $entry ? self::score($entry->marks, $entry->maximum, false) : '-';
                })];
            })->values();

            return ['headers' => ['Month', ...$subjects->values()], 'rows' => $rows];
        });

        return [
            'assessments' => $assessments, 'history' => $historyTables, 'photo' => ReportPreview::studentPhoto($student->photo),
            'activeDays' => $this->activeDays ?? '-', 'attended' => $this->attendance->get($student->id, '-'),
            'grade' => self::grade($result['percentage']),
        ];
    }

    private static function summary(?Collection $entries): string
    {
        if (! $entries?->isNotEmpty()) {
            return '-';
        }

        return self::score($entries->whereNotNull('marks')->isEmpty() ? null : $entries->sum('marks'), $entries->sum('max_marks'));
    }

    private static function score($marks, $maximum, bool $showPercentage = true): string
    {
        if ($marks === null) {
            return "$maximum / Absent";
        }

        $percent = $maximum ? round($marks * 100 / $maximum, 2) : 0;
        $percentage = $showPercentage ? ' / '.$percent.'%' : '';

        return "$maximum / ".(float) $marks.$percentage.' / '.self::grade($percent);
    }

    private static function grade(float $percent): string
    {
        return match (true) {
            $percent >= 90 => 'A+', $percent >= 85 => 'A', $percent >= 80 => 'B+', $percent >= 75 => 'B',
            $percent >= 70 => 'C+', $percent >= 60 => 'C', $percent >= 50 => 'D', default => 'F',
        };
    }
}
