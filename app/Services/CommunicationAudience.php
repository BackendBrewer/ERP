<?php

namespace App\Services;

use App\Models\User;
use App\Support\TeachingAssignments;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CommunicationAudience
{
    public const VARIABLES = ['name', 'academy', 'class', 'section', 'student_id'];

    public function global(User $user): bool
    {
        return $user->hasAnyRole(['Principal', 'Vice Principal']) || $user->can('manage communication');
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
        $this->validateTemplate($draft['body']);
        $rows = $this->query($user, $draft)->limit(251)->get();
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
            ];
            $message = trim(preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => (string) ($vars[$m[1]] ?? ''), $draft['body']));
            if ($message === '' || mb_strlen($message) > ($draft['channel'] === 'sms' ? 500 : 2000)) {
                throw ValidationException::withMessages(['body' => 'A rendered message is empty or exceeds the channel limit (500 SMS / 2,000 notice characters).']);
            }
            $recipients[] = ['kind' => $this->staff($draft) ? 'staff' : 'student', 'id' => (int) $row->id,
                'name' => $row->name, 'contact' => $contact, 'message' => $message];
        }
        return [$recipients, $skipped];
    }

    public function existingContact(User $user, array $draft, int $id): ?string
    {
        try {
            $this->validateTarget($user, $draft);
        } catch (ValidationException) {
            return null;
        }
        $row = $this->query($user, $draft)->where($this->staff($draft) ? 'u.id' : 'st.id', $id)->first();
        return $row ? $this->phone($row->phone) : null;
    }

    public function validateTemplate(string $body): void
    {
        $rest = preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function ($match) {
            if (! in_array($match[1], self::VARIABLES, true)) {
                throw ValidationException::withMessages(['body' => 'Unknown variable: '.$match[1].'.']);
            }
            return '';
        }, $body);
        if (str_contains($rest, '{{') || str_contains($rest, '}}')) {
            throw ValidationException::withMessages(['body' => 'Use the displayed {{variable}} syntax.']);
        }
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
        return DB::table('students as st')->where('st.academy_id', $user->academy_id)->where('st.status', 'Active')->whereNull('st.deleted_at')
            ->leftJoin('academic_classes as c', fn ($j) => $j->on('c.id', '=', 'st.academic_class_id')->on('c.academy_id', '=', 'st.academy_id'))
            ->leftJoin('sections as s', fn ($j) => $j->on('s.id', '=', 'st.section_id')->on('s.academic_class_id', '=', 'c.id'))
            ->when($draft['audience'] === 'class', fn ($q) => $q->where('c.id', $draft['class_id']))
            ->when($draft['audience'] === 'section', fn ($q) => $q->where('s.id', $draft['section_id']))
            ->select('st.id', 'st.name', 'st.mobile as phone', 'st.roll_number', 'c.name as class_name', 's.name as section_name')->orderBy('st.id');
    }

    private function phone(?string $raw): ?string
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
