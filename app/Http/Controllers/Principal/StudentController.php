<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\AcademicClass;
use App\Support\PrintSelection;
use App\Support\ReportPreview;
use App\Support\StudentDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentController extends Controller
{

    public function find()
    {
        // Sirf khali search page return karega
        return view('students.find');
    }
    // ==========================================
    // 1. STUDENT DIRECTORY (INDEX)
    // ==========================================
    public function index(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        $classes = AcademicClass::where('academy_id', $academyId)->get();

        $query = Student::withPlacementDetails($academyId)
                        ->where('academy_id', $academyId);

        $students = $this->directoryFilters($query, $request)->latest()->orderByDesc('id')
            ->paginate(20, ['id', 'name', 'roll_number', 'mobile', 'academic_class_id', 'section_id', 'status'])->withQueryString();

        return view('students.index', compact('students', 'classes'));
    }

    private function directoryFilters(Builder $query, Request $request): Builder
    {
        $data = $request->validate([
            'class_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(['Active', 'Pass out', 'Struck off'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        if (isset($data['class_id'])) {
            $query->where('academic_class_id', $data['class_id']);
        }
        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (isset($data['search'])) {
            $search = $data['search'];
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('roll_number', 'like', "%{$search}%")
                  ->orWhere('legacy_roll_number', $search)
                  ->orWhere('rfid_card_number', 'like', "%{$search}%") // Scanner Ready
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    // ==========================================
    // 2. LIVE AJAX SEARCH (For CampusAdmin Style)
    // ==========================================
    public function liveSearch(Request $request)
    {
        $data = $request->validate(['query' => ['nullable', 'string', 'max:100']]);
        $search = $data['query'] ?? '';
        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }
        $academyId = Auth::user()->academy_id;

        $students = Student::withPlacementDetails($academyId)
            ->where('academy_id', $academyId)
            ->where(function($q) use ($search) {
                $q->where('rfid_card_number', $search) // Exact match for Barcode/RFID scanner
                  ->orWhere('roll_number', 'like', "%{$search}%")
                  ->orWhere('legacy_roll_number', $search)
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('cnic_bform', 'like', "%{$search}%");
            })
            ->orderByRaw('CASE WHEN roll_number = ? THEN 0 ELSE 1 END', [$search])
            ->orderBy('name')->take(10)
            ->get(['id', 'name', 'roll_number', 'father_name', 'photo', 'status', 'academic_class_id', 'section_id']);

        return response()->json($students->map(function (Student $student) {
            $data = $student->toArray();
            $data['photo'] = $student->photo ? route('photos.students', $student->id, absolute: false) : null;

            return $data;
        }));
    }

    // ==========================================
    // 3. CRUD: CREATE & STORE (Admission)
    // ==========================================
    public function create()
    {
        $academyId = Auth::user()->academy_id;
        $classes = AcademicClass::where('academy_id', $academyId)->get();
        return view('admission.create', compact('classes'));
    }

    // ==========================================
    // 4. CRUD: SHOW (Profile View)
    // ==========================================
    public function show($id)
    {
        $academyId = Auth::user()->academy_id;
        $student = Student::withPlacementDetails($academyId, includeGroup: true)
                          ->where('academy_id', $academyId)
                          ->findOrFail($id);
                          
        return view('students.show', compact('student'));
    }

    // ==========================================
    // 5. CRUD: EDIT & UPDATE
    // ==========================================
    public function edit($id)
    {
        $academyId = Auth::user()->academy_id;
        
        // Student ka data fetch karein
        $student = Student::where('academy_id', $academyId)->findOrFail($id);
        
        // Classes load karein dropdowns ke liye
        $classes = AcademicClass::where('academy_id', $academyId)->get();
        
        // Yahan change karna hai: 'students.edit' ki bajaye apna wahi admission wala view dein
        return view('admission.create', compact('student', 'classes'));
    }

    public function update(Request $request, $id)
    {
        $student = Student::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $class = $request->integer('academic_class_id', $student->academic_class_id);
        $rules = StudentDetails::rules($student->academy_id, $class, $student);
        if ($request->isMethod('PATCH')) {
            $fields = $request->all();
            if ($class !== (int) $student->academic_class_id) {
                $fields['subject_group_id'] ??= null;
            }
            $rules = array_intersect_key($rules, $fields);
        }

        $data = $request->validate($rules);
        foreach (['admission_fee', 'tuition_fee', 'fee_adjustment', 'net_charges', 'admission_date', 'attendance_start_date', 'photo'] as $field) {
            if (($data[$field] ?? null) === null) {
                unset($data[$field]);
            }
        }
        if ($class !== (int) $student->academic_class_id) {
            $data['section_id'] ??= null;
        }
        $oldPhoto = $student->photo;
        $newPhoto = $request->file('photo')?->store('student_photos', 'local');
        abort_if($newPhoto === false, 500);
        if ($newPhoto !== null) {
            $data['photo'] = $newPhoto;
        }
        try {
            $student->update($data);
        } catch (Throwable $exception) {
            if ($newPhoto) {
                Storage::disk('local')->delete($newPhoto);
            }
            throw $exception;
        }
        if ($newPhoto && str_starts_with($oldPhoto ?? '', 'student_photos/')) {
            Storage::disk('local')->delete($oldPhoto);
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('students.index')->with('success', 'Student updated successfully!');
    }

    // ==========================================
    // 6. TOGGLE STATUS (Single Student)
    // ==========================================
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:Active,Pass out,Struck off']);
        
        $student = Student::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $student->update(['status' => $request->status]);

        return back()->with('success', "Student status updated to {$request->status}");
    }

    // ==========================================
    // 7. SOFT DELETE & RESTORE
    // ==========================================
    public function destroy($id)
    {
        $student = Student::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $student->delete(); // Soft delete (Trash mein jayega)

        return back()->with('success', 'Student moved to trash.');
    }

    // ==========================================
    // 8. BULK ACTIONS (Multiple Select Logic)
    // ==========================================
    public function bulkActions(Request $request)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'list', 'max:2000'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'action' => ['required', Rule::in(['struck_off', 'pass_out', 'promote', 'print'])],
        ]);
        if ($data['action'] === 'print') {
            return redirect()->route('students.print', ['ids' => implode(',', $data['student_ids']), 'pdf' => 1]);
        }
        Gate::authorize('edit students');
        $academyId = Auth::user()->academy_id;
        $students = Student::where('academy_id', $academyId)->whereIntegerInRaw('id', $data['student_ids']);
        abort_unless((clone $students)->count() === count($data['student_ids']), 403);

        if ($data['action'] === 'promote') {
            $class = $request->integer('new_class_id');
            $placement = $request->validate([
                'new_class_id' => ['bail', 'required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
                'new_section_id' => ['bail', 'nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $class)],
                'new_subject_group_id' => ['bail', 'required', 'integer', Rule::exists('subject_groups', 'id')->where('academy_id', $academyId)->where('academic_class_id', $class)],
            ]);
            $students->update(['academic_class_id' => $placement['new_class_id'], 'section_id' => $placement['new_section_id'] ?? null,
                'subject_group_id' => $placement['new_subject_group_id']]);

            return back()->with('success', 'Selected students promoted successfully.');
        }
        $status = $data['action'] === 'pass_out' ? 'Pass out' : 'Struck off';
        $students->update(['status' => $status]);

        return back()->with('success', "Selected students marked as {$status}.");
    }

    // ==========================================
    // 9. PRINT VIEW (Landscape format)
    // ==========================================
    public function printList(Request $request)
    {
        $academy = $request->user()->academy;
        abort_unless($academy, 403);
        $data = $request->validate(['ids' => [$request->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:24000', 'regex:/\A[0-9,]+\z/']]);
        $students = Student::withPlacementDetails($academy->id)
            ->where('academy_id', $academy->id)
            ->when(isset($data['ids']), fn ($query) => $query->whereIntegerInRaw('id', PrintSelection::ids($data['ids'])),
                fn ($query) => $this->directoryFilters($query, $request))
            ->latest()->orderBy('id')->get(['id', 'academic_class_id', 'section_id', 'roll_number', 'name', 'father_name', 'mobile', 'status']);

        return ReportPreview::respond($request, 'students.print', compact('students', 'academy'), 'Students List');
    }

    // ==========================================
    // 10. GOOGLE CONTACTS CSV (Existing)
    // ==========================================
    public function exportContacts(Request $request): StreamedResponse
    {
        $academy = $request->user()->academy;
        $students = Student::withPlacementDetails($academy->id)
            ->where('academy_id', $academy->id)->where('status', 'Active')
            ->select('id', 'name', 'father_name', 'mobile', 'roll_number', 'academic_class_id', 'section_id');

        return response()->streamDownload(function () use ($students, $academy) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Given Name', 'Family Name', 'Phone 1 - Type', 'Phone 1 - Value', 'Organization 1 - Name', 'Notes'], escape: '');

            foreach ($students->lazyById(500) as $student) {
                $className = $student->academicClass->name ?? '';
                $sectionName = $student->section ? '-' . $student->section->name : '';
                
                fputcsv($file, array_map(static function ($value) {
                    return preg_match('/\A(?:\s*[=+@-]|[\t\r\n])/u', $value ?? '') ? "'".$value : $value;
                }, [
                    $student->name,
                    $student->father_name,
                    'Mobile',
                    $student->mobile,
                    $academy->name,
                    "Std. ID: {$student->roll_number}, Class: {$className}{$sectionName}"
                ]), escape: '');
            }
            fclose($file);
        }, 'students_contacts.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
