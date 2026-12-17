<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use App\Models\Student;
use App\Support\StudentCardVerification;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class StudentCardVerificationController extends Controller
{
    public function __invoke(StudentCardVerification $verification, int $academy, int $student, string $proof): Response
    {
        $school = $record = null;
        if ($verification->matches($academy, $student, $proof)) {
            $school = Academy::query()->where('is_enabled', true)->find($academy, ['id', 'name']);
            if ($school) {
                $record = Student::query()->where('academy_id', $school->id)->where('status', 'Active')
                    ->find($student, ['id', 'name', 'roll_number']);
            }
        }

        // Anyone holding the QR may open this page. Keep full student records behind login.
        $initials = $record ? Str::substr(Str::initials($record->name, capitalize: true), 0, 2) : null;
        $rollEnding = $record ? Str::substr((string) $record->roll_number, -2) : null;
        $academyName = $record ? $school->name : null;

        return response()->view('students.verify-card', compact('initials', 'rollEnding', 'academyName'), $record ? 200 : 404)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
