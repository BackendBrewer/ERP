<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AdmissionInquiry;
use App\Models\Student;
use App\Models\SubjectGroup;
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
        $classId = $request->input('academic_class_id');
        $request->validate([
            'roll_number' => ['nullable', 'string', 'max:10', Rule::unique('students')->where('academy_id', $academyId)],
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $classId)],
            'subject_group_id' => ['required', 'integer', Rule::exists('subject_groups', 'id')->where('academy_id', $academyId)->where('academic_class_id', $classId)],
        ]);

        $data = $request->except(['_token', 'photo', 'inquiry_id']);
        $data['academy_id'] = $academyId;
        
        $rollNo = $request->input('roll_number');
        if ($rollNo === null) {
            do {
                $rollNo = random_int(100000, 999999);
            } while (Student::where('roll_number', $rollNo)->exists());
        }
        $data['roll_number'] = $rollNo;

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('student_photos', 'public');
        }

        DB::transaction(function () use ($request, $data, $academyId) {
            Student::create($data);

            if ($request->filled('inquiry_id')) {
                AdmissionInquiry::whereKey($request->input('inquiry_id'))
                    ->where('academy_id', $academyId)
                    ->update(['status' => 'Admitted']);
            }
        });

        return back()->with('success_roll', "Admission saved. Roll number $rollNo.");
    }
}
