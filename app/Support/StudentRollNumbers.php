<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentRollNumbers
{
    public static function next(): string
    {
        // The caller saves the student in the same transaction as this allocation.
        $sequence = DB::table('student_roll_sequence')->where('id', 1);
        $sequence->increment('last_roll');
        $first = $roll = (int) $sequence->value('last_roll');

        while ($roll <= 999999 && DB::table('students')->where('roll_number', (string) $roll)->exists()) {
            $roll++;
        }
        if ($roll > 999999) {
            throw ValidationException::withMessages(['student' => 'All six-digit student IDs have been assigned.']);
        }
        if ($roll !== $first) {
            $sequence->update(['last_roll' => $roll]);
        }

        return (string) $roll;
    }
}
