<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Section;
use App\Models\Student;
use App\Support\ReportPreview;
use App\Support\StudentCardVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StudentOfficeReportController extends Controller
{
    public function admissions(Request $request)
    {
        $academy = $request->user()->academy;
        abort_unless($academy, 403);
        $input = $request->validate([
            'from' => 'nullable|date_format:Y-m-d|required_with:to',
            'to' => 'nullable|date_format:Y-m-d|required_with:from|after_or_equal:from',
            'class_id' => ['nullable', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academy->id)],
        ]);
        $classes = AcademicClass::where('academy_id', $academy->id)->orderBy('name')->get(['id', 'name']);
        $students = null;
        $columns = ['id', 'name', 'roll_number', 'admission_date', 'academic_class_id', 'section_id', 'status'];
        if (isset($input['from'], $input['to'])) {
            $query = Student::withPlacementDetails($academy->id)->where('academy_id', $academy->id)
                ->whereBetween('admission_date', [$input['from'], $input['to']])
                ->when($input['class_id'] ?? null, fn ($query, $class) => $query->where('academic_class_id', $class))
                ->orderByDesc('admission_date')->orderByDesc('id');

            if ($request->boolean('pdf')) {
                $students = $query->limit(501)->get($columns);
                if ($students->count() > 500) {
                    throw ValidationException::withMessages(['to' => 'Choose a narrower date range for a report of at most 500 records.']);
                }
                return ReportPreview::respond($request, 'students.admissions-print', compact('academy', 'students', 'input'), 'Admissions by date', 'A4');
            }
            $students = $query->paginate(30, $columns)->withQueryString();
        }

        return response()->view('students.admissions-report', compact('classes', 'students', 'input'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function idCards(Request $request, StudentCardVerification $verification, ?int $student = null)
    {
        $academy = $request->user()->academy;
        abort_unless($academy, 403);
        $input = $request->validate(['section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where(fn ($query) =>
            $query->whereIn('academic_class_id', DB::table('academic_classes')->where('academy_id', $academy->id)->select('id')))]]);
        $sections = $student === null
            ? Section::whereHas('academicClass', fn ($query) => $query->where('academy_id', $academy->id))
                ->with('academicClass:id,name')->get(['id', 'academic_class_id', 'name'])
                ->sortBy([['academicClass.name', 'asc'], ['name', 'asc']])
            : collect();
        $cards = collect();
        if ($student !== null || isset($input['section_id'])) {
            $query = Student::withPlacementDetails($academy->id, includeGroup: true)->where('academy_id', $academy->id)->where('status', 'Active');
            $columns = ['id', 'name', 'roll_number', 'academic_class_id', 'section_id', 'photo', 'subject_group_id', 'admission_date'];
            $cards = $student !== null ? collect([$query->findOrFail($student, $columns)])
                : $query->where('section_id', $input['section_id'])->orderBy('roll_number')->limit(251)->get($columns);
            if ($cards->count() > 250) {
                throw ValidationException::withMessages(['section_id' => 'This section is too large for one print run. Use individual student cards.']);
            }
        }
        $codes = $cards->mapWithKeys(function (Student $card) use ($academy, $verification) {
            $url = $verification->url($academy->id, $card->id);

            return [$card->id => ['url' => $url, 'image' => $verification->image($url)]];
        });

        return response()->view('students.id-cards', compact('academy', 'cards', 'sections', 'input', 'student', 'codes'))
            ->header('Cache-Control', 'private, no-store');
    }
}

