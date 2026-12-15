<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AdmissionInquiry;
use App\Models\Student;
use App\Models\SubjectGroup;
use App\Support\StudentRollNumbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdmissionController extends Controller
{

    public function getClassData($classId)
    {
        $academyId = Auth::user()->academy_id;
        
        $class = AcademicClass::where('academy_id', $academyId)->findOrFail($classId);
        $sections = $class->sections()->get();
        $groups = SubjectGroup::where('academic_class_id', $classId)
                              ->where('academy_id', $academyId)->get();
        
        $className = $class->name;
        $defaultFee = 0;
        if (str_contains(strtolower($className), '9th') || str_contains(strtolower($className), '10th')) {
            $defaultFee = 6000;
        } elseif (str_contains(strtolower($className), '1st') || str_contains(strtolower($className), '2nd')) {
            $defaultFee = 7000;
        }

        return response()->json([
            'sections' => $sections,
            'groups' => $groups,
            'defaultFee' => $defaultFee
        ]);
    }

    public function create(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        $classes = AcademicClass::where('academy_id', $academyId)->get();
        
        $inquiry = null;
        
        if ($request->has('inquiry_id')) {
            $inquiry = AdmissionInquiry::where('academy_id', $academyId)
                            ->find($request->inquiry_id);
        }

        return view('admission.create', compact('classes', 'inquiry'));
    }

    public function store(Request $request)
    {
        $academyId = $request->user()->academy_id;
        abort_unless($academyId, 403);
        $classId = $request->input('academic_class_id');
        $data = $request->validate([
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $classId)],
            'subject_group_id' => ['required', 'integer', Rule::exists('subject_groups', 'id')->where('academy_id', $academyId)->where('academic_class_id', $classId)],
            'inquiry_id' => ['nullable', 'integer', Rule::exists('admission_inquiries', 'id')->where('academy_id', $academyId)],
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
            'rfid_card_number' => ['nullable', 'string', 'max:255', Rule::unique('students')],
            'admission_fee' => 'nullable|numeric',
            'tuition_fee' => 'nullable|numeric',
            'fee_adjustment' => 'nullable|numeric',
            'net_charges' => 'nullable|numeric',
            'admission_date' => 'nullable|date_format:Y-m-d',
            'attendance_start_date' => 'nullable|date_format:Y-m-d',
            'status' => 'sometimes|in:Active,Pass out,Struck off',
            'photo' => 'nullable|image|max:5120',
        ]);

        $inquiryId = $data['inquiry_id'] ?? null;
        unset($data['inquiry_id'], $data['photo']);
        $data['academy_id'] = $academyId;
        $data['admission_date'] ??= today()->toDateString();
        $data['attendance_start_date'] ??= $data['admission_date'];
        foreach (['admission_fee', 'tuition_fee', 'fee_adjustment', 'net_charges'] as $fee) {
            if (($data[$fee] ?? null) === null) {
                unset($data[$fee]);
            }
        }

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('student_photos', 'public');
        }

        $student = DB::transaction(function () use ($inquiryId, $data, $academyId) {
            $student = Student::create([...$data, 'roll_number' => StudentRollNumbers::next()]);

            if ($inquiryId) {
                AdmissionInquiry::whereKey($inquiryId)
                    ->where('academy_id', $academyId)
                    ->update(['status' => 'Admitted']);
            }

            return $student;
        }, 3);

        $redirect = $request->routeIs('students.store') ? redirect()->route('students.index') : back();

        return $redirect->with('success_roll', $student->roll_number);
    }
}
