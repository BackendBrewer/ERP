<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AdmissionInquiry;
use App\Models\Student;
use App\Models\SubjectGroup;
use App\Support\StudentDetails;
use App\Support\StudentRollNumbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class AdmissionController extends Controller
{

    public function getClassData($classId)
    {
        $academyId = Auth::user()->academy_id;
        
        $class = AcademicClass::where('academy_id', $academyId)->findOrFail($classId);
        $sections = $class->sections()->orderBy('name')->get(['id', 'name']);
        $groups = SubjectGroup::where('academic_class_id', $classId)
                              ->where('academy_id', $academyId)->orderBy('name')->get(['id', 'name']);
        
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
        $data = $request->validate([
            ...StudentDetails::rules($academyId, $request->integer('academic_class_id')),
            'inquiry_id' => ['bail', 'nullable', 'integer', Rule::exists('admission_inquiries', 'id')->where('academy_id', $academyId)],
        ]);

        $inquiryId = $data['inquiry_id'] ?? null;
        unset($data['inquiry_id'], $data['photo']);
        $data['academy_id'] = $academyId;
        if (($data['status'] ?? null) !== 'Struck off') {
            unset($data['struck_off_reason']);
        }
        $data['admission_date'] ??= today()->toDateString();
        $data['attendance_start_date'] ??= $data['admission_date'];
        foreach (['admission_fee', 'tuition_fee', 'fee_adjustment', 'net_charges'] as $fee) {
            if (($data[$fee] ?? null) === null) {
                unset($data[$fee]);
            }
        }

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('student_photos', 'local');
            abort_if($data['photo'] === false, 500);
        }

        try {
            $student = DB::transaction(function () use ($inquiryId, $data, $academyId) {
                $student = Student::create([...$data, 'roll_number' => StudentRollNumbers::next()]);

                if ($inquiryId) {
                    AdmissionInquiry::whereKey($inquiryId)
                        ->where('academy_id', $academyId)
                        ->update(['status' => 'Admitted']);
                }

                return $student;
            }, 3);
        } catch (Throwable $exception) {
            if (isset($data['photo'])) {
                Storage::disk('local')->delete($data['photo']);
            }
            throw $exception;
        }

        $redirect = $request->routeIs('students.store') ? redirect()->route('students.index') : back();

        return $redirect->with('success_roll', $student->roll_number);
    }
}
