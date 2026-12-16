<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Validation\Rule;

class StudentDetails
{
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
            'admission_fee' => 'nullable|numeric|between:0,99999999.99',
            'tuition_fee' => 'nullable|numeric|between:0,99999999.99',
            'fee_adjustment' => 'nullable|numeric|between:-99999999.99,99999999.99',
            'net_charges' => 'nullable|numeric|between:0,99999999.99',
            'admission_date' => 'nullable|date_format:Y-m-d',
            'attendance_start_date' => 'nullable|date_format:Y-m-d',
            'status' => 'sometimes|in:Active,Pass out,Struck off',
            'struck_off_reason' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|max:5120|dimensions:max_width=4096,max_height=4096',
        ];
    }
}
