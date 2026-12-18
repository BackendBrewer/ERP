<?php

namespace App\Services;

use App\Models\User;
use App\Support\TeachingAssignments;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CommunicationAudience
{
    public const VARIABLES = ['name', 'academy', 'class', 'section', 'student_id', 'father_name', 'time', 'date'];

    public const ROSTERS = ['active_roster' => 'Active', 'pass_out' => 'Pass out', 'struck_off' => 'Struck off'];

    private const VARIABLE_PATTERN = '/\{\{\s*([a-z_]+)\s*\}\}/';

    public function global(User $user): bool
    {
        return $user->hasAnyRole(['Principal', 'Vice Principal']) || $user->can('manage communication');
    }

    public function canTargetSpecialAudience(User $user, string $audience): bool
    {
        return $this->global($user) && match ($audience) {
            'sheet', 'active_roster', 'pass_out', 'struck_off' => true,
            'inquiries' => $user->can('view inquiries'),
            default => false,
        };
    }

    public function sections(User $user): Builder
    {
        return DB::table('sections as s')->join('academic_classes as c', 'c.id', '=', 's.academic_class_id')
            ->where('c.academy_id', $user->academy_id)
            ->when(! $this->global($user), fn (Builder $q) => $q->where(function (Builder $access) use ($user) {
                $access->whereExists(DB::table('section_user as su')->where('su.user_id', $user->id)
                    ->where('su.can_view_students', true)->whereColumn('su.section_id', 's.id')->whereColumn('su.academic_class_id', 'c.id'))
                    ->orWhereExists(DB::table('academic_class_user as cu')->where('cu.user_id', $user->id)
                        ->where('cu.can_view_students', true)->whereColumn('cu.academic_class_id', 'c.id'));
                if ($user->hasRole('Teacher')) {
                    $access->orWhereExists(TeachingAssignments::for($user)->where('assignment.can_send_announcements', true)
                        ->whereColumn('assignment.section_id', 's.id')->selectRaw('1'));
                }
            }));
    }

    public function validateTarget(User $user, array $draft): void
    {
        if (in_array($draft['audience'], ['sheet', 'inquiries', ...array_keys(self::ROSTERS)], true)) {
            abort_unless($this->canTargetSpecialAudience($user, $draft['audience']), 403);
            if ($draft['channel'] !== 'sms') {
                throw ValidationException::withMessages(['audience' => 'This audience requires SMS.']);
            }
        }
        if (($draft['audience'] !== 'section' && ! $this->global($user))
            || ($draft['channel'] === 'notice' && ! in_array($draft['audience'], ['staff', 'section'], true))) {
            throw ValidationException::withMessages(['audience' => 'Choose an authorized audience. In-app notices are for staff accounts.']);
        }
        if ($draft['audience'] === 'section' && ! $this->sections($user)->where('s.id', $draft['section_id'] ?? 0)->exists()) {
            throw ValidationException::withMessages(['section_id' => 'Select an accessible section.']);
        }
        if ($draft['audience'] === 'class' && ! DB::table('academic_classes')->where('academy_id', $user->academy_id)
            ->where('id', $draft['class_id'] ?? 0)->exists()) {
            throw ValidationException::withMessages(['class_id' => 'Select an accessible class.']);
        }
    }

    public function preview(User $user, array $draft): array
    {
        $this->validateTarget($user, $draft);
        $variables = $this->validateTemplate($draft['body']);
        $usesAttendance = array_intersect($variables, ['time', 'date']) !== [];
        $requiresStudent = $usesAttendance || in_array('father_name', $variables, true);
        if ($requiresStudent && $this->staff($draft)) {
            throw ValidationException::withMessages(['body' => 'Father name and attendance variables are for student-contact SMS only.']);
        }
        if ($usesAttendance && in_array($draft['audience'], ['inquiries', 'pass_out', 'struck_off'], true)) {
            throw ValidationException::withMessages(['body' => 'Attendance variables are only available for active students.']);
        }
        $query = $this->query($user, $draft);
        if ($draft['audience'] === 'sheet') {
            $ids = $draft['student_ids'] ?? [];
            if ($ids === []) {
                throw ValidationException::withMessages(['sheet' => 'Upload a sheet with registered Student IDs.']);
            }
            $query->whereIn('st.roll_number', $ids);
        }
        if (isset(self::ROSTERS[$draft['audience']])) {
            $ids = $draft['roster_ids'] ?? [];
            if ($ids === []) {
                throw ValidationException::withMessages(['roster_ids' => 'Select at least one student.']);
            }
            $query->whereIntegerInRaw('st.id', $ids);
            if ((clone $query)->count() !== count($ids)) {
                throw ValidationException::withMessages(['roster_ids' => 'Some selected students are not eligible. Refresh the list and select again.']);
            }
        }
        if ($usesAttendance) {
            if (! $user->canManageAcademyAttendance()) {
                throw ValidationException::withMessages(['body' => 'You need academy attendance access to use attendance variables.']);
            }
            $date = $draft['attendance_date'] ?? null;
            if (! $date) {
                throw ValidationException::withMessages(['attendance_date' => 'Select the attendance date for this message.']);
            }
            $query->join('attendances as att', fn ($join) => $join
                ->on('att.student_id', '=', 'st.id')->on('att.academy_id', '=', 'st.academy_id')->where('att.date', $date))
                ->whereIn('att.status', ['Present', 'Late'])->whereNotNull('att.time_in')
                ->addSelect('att.time_in as check_in_time', 'att.date as check_in_date');
        }
        $rows = $query->limit(251)->get();
        if ($usesAttendance && $rows->isEmpty()) {
            throw ValidationException::withMessages(['attendance_date' => 'No recorded check-ins with a time for this date and audience.']);
        }
        if ($rows->count() > 250) {
            throw ValidationException::withMessages(['audience' => 'More than 250 records. Select a narrower class or section.']);
        }
        $seen = [];
        $skipped = 0;
        $recipients = [];
        foreach ($rows as $row) {
            $contact = $draft['channel'] === 'sms' ? $this->phone($row->phone) : null;
            if ($draft['channel'] === 'sms' && ($contact === null || isset($seen[$contact]))) {
                $skipped++;
                continue;
            }
            if ($contact !== null) {
                $seen[$contact] = true;
            }
            $vars = [
                'name' => $row->name, 'academy' => $user->academy->name, 'class' => $row->class_name,
                'section' => $row->section_name, 'student_id' => $row->roll_number,
                'father_name' => filled($row->father_name ?? null) ? $row->father_name : 'Parent/Guardian',
                'time' => isset($row->check_in_time) ? substr($row->check_in_time, 0, 5) : '',
                'date' => isset($row->check_in_date) ? substr($row->check_in_date, 0, 10) : '',
            ];
            $message = trim(preg_replace_callback(self::VARIABLE_PATTERN, fn ($m) => (string) ($vars[$m[1]] ?? ''), $draft['body']));
            if ($message === '' || mb_strlen($message) > ($draft['channel'] === 'sms' ? 500 : 2000)) {
                throw ValidationException::withMessages(['body' => 'A rendered message is empty or exceeds the channel limit (500 SMS / 2,000 notice characters).']);
            }
            $recipients[] = ['kind' => $this->staff($draft) ? 'staff' : ($draft['audience'] === 'inquiries' ? 'inquiry' : 'student'), 'id' => (int) $row->id,
                'name' => $row->name, 'contact' => $contact, 'message' => $message];
        }
        $missing = $draft['audience'] === 'sheet' ? count($ids) - $rows->count() : 0;
        return [$recipients, $skipped, $missing];
    }

    public function existingContact(User $user, array $draft, int $id): ?string
    {
        try {
            $this->validateTarget($user, $draft);
        } catch (ValidationException) {
            return null;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 403) {
                throw $exception;
            }
            return null;
        }
        $column = $this->staff($draft) ? 'u.id' : ($draft['audience'] === 'inquiries' ? 'i.id' : 'st.id');
        $row = $this->query($user, $draft)->where($column, $id)->first();
        return $row ? $this->phone($row->phone) : null;
    }

    public function validateTemplate(string $body): array
    {
        $variables = [];
        $rest = preg_replace_callback(self::VARIABLE_PATTERN, function ($match) use (&$variables) {
            if (! in_array($match[1], self::VARIABLES, true)) {
                throw ValidationException::withMessages(['body' => 'Unknown variable: '.$match[1].'.']);
            }
            $variables[] = $match[1];
            return '';
        }, $body);
        if (str_contains($rest, '{{') || str_contains($rest, '}}')) {
            throw ValidationException::withMessages(['body' => 'Use the displayed {{variable}} syntax.']);
        }
        return $variables;
    }

    private function staff(array $draft): bool
    {
        return $draft['channel'] === 'notice' || $draft['audience'] === 'staff';
    }

    private function query(User $user, array $draft): Builder
    {
        if ($this->staff($draft)) {
            return DB::table('users as u')->where('u.academy_id', $user->academy_id)->where('u.is_active', true)
                ->when($draft['audience'] === 'section', fn ($q) => $q->where(function ($access) use ($draft) {
                    $access->whereExists(DB::table('section_user as su')->whereColumn('su.user_id', 'u.id')->where('su.section_id', $draft['section_id']))
                        ->orWhereExists(DB::table('teacher_subject_allocations as a')->whereColumn('a.user_id', 'u.id')->where('a.section_id', $draft['section_id']));
                }))
                ->select('u.id', 'u.name', 'u.phone')->selectRaw('NULL as class_name, NULL as section_name, NULL as roll_number')->orderBy('u.id');
        }
        if ($draft['audience'] === 'inquiries') {
            return DB::table('admission_inquiries as i')->where('i.academy_id', $user->academy_id)->where('i.status', 'Pending')
                ->leftJoin('academic_classes as c', fn ($j) => $j->on('c.id', '=', 'i.academic_class_id')->on('c.academy_id', '=', 'i.academy_id'))
                ->when($draft['class_id'] ?? null, fn ($q, $class) => $q->where('c.id', $class))
                ->select('i.id', 'i.name', 'i.father_name', 'i.phone', 'c.name as class_name')
                ->selectRaw('NULL as section_name, NULL as roll_number')->orderBy('i.id');
        }
        return DB::table('students as st')->where('st.academy_id', $user->academy_id)->where('st.status', self::ROSTERS[$draft['audience']] ?? 'Active')->whereNull('st.deleted_at')
            ->leftJoin('academic_classes as c', fn ($j) => $j->on('c.id', '=', 'st.academic_class_id')->on('c.academy_id', '=', 'st.academy_id'))
            ->leftJoin('sections as s', fn ($j) => $j->on('s.id', '=', 'st.section_id')->on('s.academic_class_id', '=', 'c.id'))
            ->when($draft['audience'] === 'class', fn ($q) => $q->where('c.id', $draft['class_id']))
            ->when($draft['audience'] === 'section', fn ($q) => $q->where('s.id', $draft['section_id']))
            ->select('st.id', 'st.name', 'st.father_name', 'st.mobile as phone', 'st.roll_number', 'c.name as class_name', 's.name as section_name')->orderBy('st.id');
    }

    public function roster(User $user, array $filters): Builder
    {
        abort_unless(isset(self::ROSTERS[$filters['audience']]) && $this->canTargetSpecialAudience($user, $filters['audience']), 403);

        return $this->query($user, [...$filters, 'channel' => 'sms'])
            ->leftJoin('subject_groups as g', fn ($join) => $join->on('g.id', '=', 'st.subject_group_id')->on('g.academy_id', '=', 'st.academy_id'))
            ->select('st.id', 'st.name', 'st.father_name', 'st.roll_number', 'st.status', 'st.status_changed_at', 'c.name as class_name', 's.name as section_name', 'g.name as group_name')
            ->when($filters['class_id'] ?? null, fn ($q, $id) => $q->where('c.id', $id))
            ->when($filters['section_id'] ?? null, fn ($q, $id) => $q->where('s.id', $id))
            ->when(isset($filters['status_from'], $filters['status_until']), fn ($q) => $q
                ->where('st.status_changed_at', '>=', $filters['status_from'])->where('st.status_changed_at', '<', $filters['status_until']))
            ->when($filters['group_id'] ?? null, fn ($q, $id) => $q->where('g.id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($match) => $match
                ->whereLike('st.name', '%'.$term.'%')->orWhereLike('st.father_name', '%'.$term.'%')->orWhere('st.roll_number', $term)))
            ->reorder('st.name')->orderBy('st.id');
    }

    public function whatsappStudents(User $user): Builder
    {
        return $this->query($user, ['channel' => 'sms', 'audience' => 'academy'])
            ->when(! $this->global($user), fn ($q) => $q->whereIn('s.id', $this->sections($user)->select('s.id')))
            ->reorder('st.name')->orderBy('st.id');
    }

    public function phone(?string $raw): ?string
    {
        $phone = preg_replace('/[\s()-]+/', '', (string) $raw);
        if (preg_match('/\A03\d{9}\z/', $phone)) {
            $phone = '+92'.substr($phone, 1);
        } elseif (preg_match('/\A923\d{9}\z/', $phone)) {
            $phone = '+'.$phone;
        }
        return preg_match('/\A\+?[0-9]{10,15}\z/', $phone) ? $phone : null;
    }
}
