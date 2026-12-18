<?php

namespace App\Support;

use App\Models\AcademicClass;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentDetails
{
    public static function admissionClasses(int $academyId): Collection
    {
        return AcademicClass::query()->where('academy_id', $academyId)
            ->with([
                'sections' => fn ($query) => $query->select('id', 'academic_class_id', 'name')->orderBy('name')->orderBy('id'),
                'subjectGroups' => fn ($query) => $query->select('id', 'academic_class_id', 'name')
                    ->where('academy_id', $academyId)->orderBy('name')->orderBy('id'),
            ])
            ->get(['id', 'name']);
    }

    public static function rules(int $academy, int $class, ?Student $student = null): array
    {
        $rfid = Rule::unique('students');

        return [
            'academic_class_id' => ['bail', 'required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academy)],
            'section_id' => ['bail', 'nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $class)],
            'subject_group_id' => ['bail', 'required', 'integer', Rule::exists('subject_groups', 'id')->where('academy_id', $academy)->where('academic_class_id', $class)],
            'name' => 'required|string|max:255',
            'father_name' => 'required|string|max:255',
            'cnic_bform' => 'nullable|string|max:255',
            'father_occupation' => 'nullable|string|max:255',
            'dob' => 'required|date_format:Y-m-d',
            'gender' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'mobile' => 'required|string|max:255',
            'res_phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'blood_group' => 'nullable|string|max:255',
            'rfid_card_number' => ['bail', 'nullable', 'string', 'max:255', $student ? $rfid->ignore($student) : $rfid],
            'admission_fee' => 'nullable|numeric|decimal:0,2|between:0,99999999.99',

            'fee_adjustment' => 'nullable|numeric|decimal:0,2|between:-99999999.99,99999999.99',
            'admission_date' => 'nullable|date_format:Y-m-d',
            'attendance_start_date' => 'nullable|date_format:Y-m-d',
            'status' => 'sometimes|in:Active,Pass out,Struck off',
            'struck_off_reason' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|max:5120|dimensions:max_width=4096,max_height=4096',
        ];
    }

    public static function withAdmissionCharges(array $data, ?Student $student = null): array
    {
        $fields = ['admission_fee', 'tuition_fee', 'fee_adjustment'];
        if ($student && array_filter(array_intersect_key($data, array_flip($fields)), fn ($value) => $value !== null) === []) {
            return $data;
        }

        $cents = fn (string $key): int => (int) round((float) ($data[$key] ?? $student?->{$key} ?? 0) * 100);
        $net = max(0, $cents('admission_fee') + $cents('tuition_fee') - $cents('fee_adjustment'));
        if ($net > 9_999_999_999) {
            throw ValidationException::withMessages(['tuition_fee' => 'The total admission charges exceed the allowed amount.']);
        }
        $data['net_charges'] = number_format($net / 100, 2, '.', '');

        return $data;
    }
}
