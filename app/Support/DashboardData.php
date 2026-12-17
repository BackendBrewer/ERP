<?php

namespace App\Support;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\AdmissionInquiry;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeLedger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Facades\DB;

class DashboardData
{
    public function __construct(private readonly FeeLedger $fees) {}

    public function forRoute(User $user, string $route): array
    {
        $title = match ($route) {
            'superadmin.dashboard' => 'Platform overview',
            'principal.dashboard' => 'Academy overview',
            'vc.dashboard' => 'Academic operations',
            'coordinator.reception_dashboard' => 'Reception overview',
            'coordinator.class_dashboard' => 'My classes',
            'teacher.dashboard' => 'Teaching overview',
            default => 'My dashboard',
        };

        $today = CarbonImmutable::today();
        $data = [
            'title' => $title,
            'role' => match ($route) {
                'superadmin.dashboard' => 'Superadmin',
                'principal.dashboard' => 'Principal',
                'vc.dashboard' => 'Vice Principal',
                'coordinator.reception_dashboard' => 'Reception Coordinator',
                'coordinator.class_dashboard' => 'Class Coordinator',
                'teacher.dashboard' => 'Teacher',
                default => 'Staff dashboard',
            },
            'today' => $today,
            'metrics' => [],
            'summary' => null,
            'trend' => null,
            'activity' => null,
            'assignments' => null,
            'shortcuts' => [],
            'empty' => 'No academy is linked to your account.',
        ];

        if ($route === 'superadmin.dashboard') {
            abort_unless($user->hasRole('Superadmin'), 403);

            return array_replace($data, $this->platform($today));
        }

        if (! $user->academy) {
            return $data;
        }

        if (in_array($route, ['principal.dashboard', 'vc.dashboard', 'coordinator.reception_dashboard'], true)) {
            return array_replace($data, $this->academy($user, $today, $route === 'coordinator.reception_dashboard'));
        }

        return array_replace($data, $this->assigned($user, $today, $route === 'teacher.dashboard'));
    }

    private function platform(CarbonImmutable $today): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset) => $today->startOfMonth()->subMonths($offset));
        $query = Academy::query()->toBase()
            ->where('created_at', '>=', $months->first())
            ->where('created_at', '<', $today->addDay());
        foreach ($months as $index => $month) {
            $query->selectRaw("COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS month_{$index}", [
                $month, $month->addMonth(),
            ]);
        }

        $counts = $query->first();
        $recent = Academy::query()->latest()->orderByDesc('id')->limit(4)->get(['name', 'created_at']);
        $academyAccounts = User::whereHas('academy');
        $academiesWithPrincipals = (clone $academyAccounts)
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Principal'))
            ->distinct()->count('academy_id');

        return [
            'metrics' => [
                ['Total academies', Academy::count(), 'building'],
                ['With a principal', $academiesWithPrincipals, 'users'],
                ['Academy accounts', $academyAccounts->count(), 'students'],
            ],
            'summary' => ['Opened this month', number_format($counts->month_5), $today->format('F Y'), 'building'],
            'trend' => [
                'Academy registrations', 'New academy records by month', 'Count',
                $months->map(fn ($month, $index) => [$month->format('M'), (int) $counts->{"month_{$index}"}])->all(),
                'No academies were registered in this period.',
            ],
            'activity' => [
                'Recently registered', $recent->map(fn ($academy) => [
                    $academy->name, $academy->created_at?->format('M j, Y'),
                ])->all(), 'No academies have been registered.',
            ],
            'shortcuts' => ['superadmin.academies.index'],
        ];
    }

    private function academy(User $user, CarbonImmutable $today, bool $reception): array
    {
        $academyId = $user->academy_id;
        $students = Student::where('academy_id', $academyId);
        $inquiries = AdmissionInquiry::where('academy_id', $academyId);
        $metrics = [];
        $summary = $trend = $activity = null;

        if ($user->can('view students')) {
            $metrics[] = ['Active students', (clone $students)->where('status', 'Active')->count(), 'students'];
        }

        if ($user->can('view classes')) {
            $metrics[] = ['Classes', AcademicClass::where('academy_id', $academyId)->count(), 'layers'];
        }

        if (! $reception && $user->can('view staff')) {
            $metrics[] = ['Active staff', User::where('academy_id', $academyId)->where('is_active', true)
                ->whereDoesntHave('roles', fn (Builder $roles) => $roles->where('name', 'Principal'))->count(), 'users'];
        }

        if ($user->can('view inquiries')) {
            $pending = (clone $inquiries)->where('status', 'Pending')->count();

            if ($reception) {
                $metrics = [['Total inquiries', (clone $inquiries)->count(), 'inbox'], ...$metrics];
                $summary = ['Pending inquiries', number_format($pending), 'Awaiting follow-up', 'inbox'];
                $trend = $this->inquiryTrend($inquiries, $today);
            } else {
                $metrics[] = ['Pending inquiries', $pending, 'inbox'];
            }
        }

        if ($user->can('view fee')) {
            $reportDate = CarbonImmutable::now(config('app.report_timezone'))->toDateString();
            [$collected, $overdue] = $this->fees->dashboardTotals($academyId, $reportDate);
            $metrics[] = ["Today's fee collections", FeeLedger::display($collected), 'book', route('fees.index', ['closing_on' => $reportDate]).'#daily-closing'];
            $metrics[] = ['Overdue fee bills', $overdue, 'calendar', route('fees.index', ['overdue' => 1]).'#cashier'];
        }

        if (! $reception) {
            [$summary, $trend] = $this->attendance($this->academyAttendance($academyId), $today);
            $pendingLeaves = Leave::where('academy_id', $academyId)->where('status', 'Pending')->count();
            $activity = ['Leave requests', [['Pending approval', number_format($pendingLeaves)]], 'No pending requests.'];
        } elseif ($user->can('view inquiries')) {
            $recent = (clone $inquiries)->latest()->orderByDesc('id')->limit(4)->get(['name', 'status']);
            $activity = ['Recent inquiries', $recent->map(fn ($inquiry) => [$inquiry->name, $inquiry->status])->all(),
                'No inquiries have been recorded.'];
        }

        return [
            'metrics' => $metrics,
            'summary' => $summary,
            'trend' => $trend,
            'activity' => $activity,
            'shortcuts' => $reception
                ? ['inquiries.index', 'admission.create', 'students.find']
                : ['attendance.students', 'leaves.index', 'inquiries.index'],
            'empty' => 'No dashboard metrics are available for your current permissions.',
        ];
    }

    private function inquiryTrend(Builder $inquiries, CarbonImmutable $today): array
    {
        $start = $today->subDays(6);
        $counts = (clone $inquiries)->toBase()
            ->where('created_at', '>=', $start)->where('created_at', '<', $today->addDay())
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        return [
            'Admission inquiries', 'New inquiries over the last 7 days', 'Count',
            $this->days($today, fn (string $day) => (int) ($counts[$day] ?? 0)),
            'No inquiries were recorded in the last 7 days.',
        ];
    }

    private function academyAttendance(int $academyId): Builder
    {
        return Attendance::where('attendances.academy_id', $academyId)
            ->whereIn('student_id', Student::where('academy_id', $academyId)->select('id'));
    }

    private function attendance(Builder $attendance, CarbonImmutable $today): array
    {
        $records = $attendance->toBase()
            ->where('date', '>=', $today->subDays(6)->toDateString())
            ->where('date', '<', $today->addDay()->toDateString())
            ->selectRaw("DATE(date) AS day, COUNT(*) AS total, COUNT(CASE WHEN status IN ('Present', 'Late') THEN 1 END) AS attended")
            ->groupByRaw('DATE(date)')->get()->keyBy('day');
        $rate = fn ($record) => $record ? (int) round(100 * $record->attended / $record->total) : null;
        $current = $records->get($today->toDateString());

        return [
            ['Attendance today', $current ? $rate($current).'%' : '—',
                $current ? number_format($current->total).' student records' : 'No attendance recorded', 'check'],
            ['Student attendance', 'Present and late as a share of recorded attendance', 'Percent',
                $this->days($today, fn (string $day) => $rate($records->get($day))),
                'No attendance was recorded in the last 7 days.'],
        ];
    }

    private function assigned(User $user, CarbonImmutable $today, bool $teacher): array
    {
        $assignments = $this->assignments($user, $teacher);
        $metrics = [
            ['Assigned classes', (clone $assignments)->distinct()->count('sections.academic_class_id'), 'layers'],
            ['Assigned sections', (clone $assignments)->distinct()->count('sections.id'), 'students'],
        ];

        if ($teacher) {
            $metrics[] = ['Assigned subjects', (clone $assignments)->distinct()->count('subjects.id'), 'book'];
        }

        $viewable = (clone $assignments)->where('assignment.can_view_students', true);
        if ($viewable->exists()) {
            $students = Student::where('academy_id', $user->academy_id)->where('status', 'Active')
                ->whereExists($this->assignedStudents($viewable, $teacher));
            $metrics[] = ['Active assigned students', $students->count(), 'users'];
        }

        $summary = $trend = null;
        $markable = (clone $assignments)->where('assignment.can_mark_attendance', true);
        if ($markable->exists()) {
            $attendance = $this->academyAttendance($user->academy_id)->whereExists(
                Student::whereColumn('students.id', 'attendances.student_id')
                    ->where('students.academy_id', $user->academy_id)
                    ->whereExists($this->assignedStudents($markable, $teacher)
                        ->whereColumn('sections.id', 'attendances.section_id')
                        ->whereColumn('sections.academic_class_id', 'attendances.academic_class_id'))
                    ->selectRaw('1')->toBase()
            );
            [$summary, $trend] = $this->attendance($attendance, $today);
        }

        $columns = ['classes.name as class_name', 'sections.name as section_name'];
        if ($teacher) {
            $columns[] = 'subjects.name as subject_name';
        }
        $list = (clone $assignments)->orderBy('classes.name')->orderBy('sections.name')->orderBy('sections.id');
        if ($teacher) {
            $list->orderBy('subjects.name')->orderBy('subjects.id');
        }

        $rows = $list->limit(6)->get($columns)->map(fn ($row) => [
            $row->class_name.' · '.$row->section_name, $teacher ? $row->subject_name : null,
        ])->all();

        return [
            'metrics' => $metrics,
            'summary' => $summary ?? [
                $teacher ? 'Teaching allocations' : 'Section assignments',
                number_format((clone $assignments)->count()),
                $teacher ? 'Subject and section combinations' : 'Sections assigned to you',
                $teacher ? 'book' : 'layers',
            ],
            'trend' => $trend,
            'assignments' => [
                $teacher ? 'Teaching assignments' : 'Assigned classes and sections',
                $rows, $teacher ? 'No subjects have been assigned to you.' : 'No sections have been assigned to you.',
            ],
        ];
    }

    private function assignments(User $user, bool $teacher): Query
    {
        if ($teacher) {
            return TeachingAssignments::for($user);
        }

        return SectionAssignments::for($user);
    }

    private function assignedStudents(Query $assignments, bool $teacher): Query
    {
        $query = (clone $assignments)->selectRaw('1')
            ->whereColumn('sections.id', 'students.section_id')
            ->whereColumn('sections.academic_class_id', 'students.academic_class_id');

        if ($teacher) {
            $query->whereExists(DB::table('subject_subject_group as enrollment')
                ->join('subject_groups', 'subject_groups.id', '=', 'enrollment.subject_group_id')
                ->whereColumn('enrollment.subject_group_id', 'students.subject_group_id')
                ->whereColumn('enrollment.subject_id', 'assignment.subject_id')
                ->whereColumn('subject_groups.academic_class_id', 'sections.academic_class_id')
                ->whereColumn('subject_groups.academy_id', 'classes.academy_id')
                ->selectRaw('1'));
        }

        return $query;
    }

    private function days(CarbonImmutable $today, callable $value): array
    {
        return array_map(function (int $offset) use ($today, $value) {
            $day = $today->subDays($offset);

            return [$day->format('D'), $value($day->toDateString())];
        }, range(6, 0));
    }
}
