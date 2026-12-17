<?php

namespace App\Services;

use App\Models\Academy;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicSessions
{
    public function open(int $academy, array $data): int
    {
        return DB::transaction(function () use ($academy, $data) {
            Academy::query()->whereKey($academy)->lockForUpdate()->firstOrFail();
            $sessions = DB::table('academic_sessions')->where('academy_id', $academy);
            $overlap = (clone $sessions)->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists();
            $lastEnd = (clone $sessions)->max('ends_on');
            if ($overlap || ($lastEnd && $data['starts_on'] <= $lastEnd)) {
                throw ValidationException::withMessages(['starts_on' => 'The new session must start after the previous session ends.']);
            }
            if ((clone $sessions)->where('name', $data['name'])->exists()) {
                throw ValidationException::withMessages(['name' => 'This session name is already in use.']);
            }

            $prior = (clone $sessions)->where('active_slot', 1)->value('id');
            $now = now();
            if ($prior) {
                (clone $sessions)->where('id', $prior)->update(['active_slot' => null, 'updated_at' => $now]);
                DB::table('student_enrollments')->where('academic_session_id', $prior)->where('active_slot', 1)
                    ->update(['active_slot' => null, 'ended_at' => $now]);
            }

            $id = DB::table('academic_sessions')->insertGetId([
                ...$data, 'academy_id' => $academy, 'active_slot' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            Student::query()->where('academy_id', $academy)->where('status', 'Active')
                ->withPlacementDetails($academy)
                ->chunkById(200, function ($students) use ($id, $now) {
                    DB::table('student_enrollments')->insert($students->map(fn (Student $student) => $this->snapshot($student, $id, $now))->all());
                });

            return $id;
        }, 3);
    }

    public function sync(Student $student): void
    {
        if (! $student->academy_id) {
            return;
        }

        DB::transaction(function () use ($student) {
            $school = Academy::withTrashed()->whereKey($student->academy_id)->lockForUpdate()->first();
            if (! $school || $school->trashed()) {
                return;
            }
            $session = DB::table('academic_sessions')->where('academy_id', $school->id)->where('active_slot', 1)->value('id');
            if (! $session) {
                return;
            }

            $open = DB::table('student_enrollments')->where('academic_session_id', $session)
                ->where('student_id', $student->id)->where('active_slot', 1);
            $existing = (clone $open)->first();
            $active = $student->status === 'Active' && ! $student->trashed() && $student->exists;
            if ($active && $existing
                && (int) $existing->academic_class_id === (int) $student->academic_class_id
                && (int) $existing->section_id === (int) $student->section_id
                && (int) $existing->subject_group_id === (int) $student->subject_group_id) {
                return;
            }

            $now = now();
            $open->update(['ended_at' => $now, 'active_slot' => null]);
            if ($active) {
                $student->loadMissing(['academicClass', 'section']);
                DB::table('student_enrollments')->insert($this->snapshot($student, $session, $now));
            }
        }, 3);
    }

    private function snapshot(Student $student, int $session, $now): array
    {
        return [
            'academic_session_id' => $session, 'student_id' => $student->id,
            'academic_class_id' => $student->academic_class_id, 'section_id' => $student->section_id,
            'subject_group_id' => $student->subject_group_id, 'student_name' => $student->name,
            'roll_number' => $student->roll_number, 'class_name' => $student->academicClass?->name ?? 'Class not recorded',
            'section_name' => $student->section?->name, 'started_at' => $now, 'ended_at' => null, 'active_slot' => 1,
        ];
    }
}
