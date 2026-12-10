<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\AcademicClass;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $query = Student::with(['academicClass', 'section'])
                        ->where('academy_id', $academyId);

        // Filters
        if ($request->filled('class_id')) {
            $query->where('academic_class_id', $request->class_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('roll_number', 'like', "%{$search}%")
                  ->orWhere('rfid_card_number', 'like', "%{$search}%") // Scanner Ready
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        $students = $query->latest()->paginate(20);

        return view('students.index', compact('students', 'classes'));
    }

    // ==========================================
    // 2. LIVE AJAX SEARCH (For CampusAdmin Style)
    // ==========================================
    public function liveSearch(Request $request)
    {
        $search = $request->input('query');
        $academyId = Auth::user()->academy_id;

        $students = Student::with(['academicClass', 'section'])
            ->where('academy_id', $academyId)
            ->where(function($q) use ($search) {
                $q->where('rfid_card_number', $search) // Exact match for Barcode/RFID scanner
                  ->orWhere('roll_number', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('cnic_bform', 'like', "%{$search}%");
            })
            ->take(10) // Fast rendering k liye sirf top 10 results
            ->get();

        return response()->json($students);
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

    public function store(Request $request)
    {
        // Validation logic yahan aayegi
        $data = $request->except(['_token', 'photo', 'inquiry_id']);
        $data['academy_id'] = Auth::user()->academy_id;
        
        // Image Upload Logic
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('student_photos', 'public');
        }

        Student::create($data);

        return redirect()->route('students.index')->with('success', 'Student admitted successfully!');
    }

    // ==========================================
    // 4. CRUD: SHOW (Profile View)
    // ==========================================
    public function show($id)
    {
        $student = Student::with(['academicClass', 'section', 'subjectGroup'])
                          ->where('academy_id', Auth::user()->academy_id)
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
        
        $data = $request->except(['_token', '_method', 'photo', 'inquiry_id']);
        
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('student_photos', 'public');
        }

        $student->update($data);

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
        $request->validate([
            'student_ids' => 'required|array',
            'action' => 'required|string'
        ]);

        $ids = $request->student_ids;
        $academyId = Auth::user()->academy_id;

        switch ($request->action) {
            case 'struck_off':
                Student::where('academy_id', $academyId)->whereIn('id', $ids)->update(['status' => 'Struck off']);
                $msg = "Selected students have been struck off.";
                break;

            case 'pass_out':
                Student::where('academy_id', $academyId)->whereIn('id', $ids)->update(['status' => 'Pass out']);
                $msg = "Selected students marked as passed out.";
                break;
                
            case 'promote':
                // Require new class/section inputs from a modal
                $request->validate(['new_class_id' => 'required', 'new_section_id' => 'nullable']);
                Student::where('academy_id', $academyId)->whereIn('id', $ids)->update([
                    'academic_class_id' => $request->new_class_id,
                    'section_id' => $request->new_section_id
                ]);
                $msg = "Selected students promoted successfully.";
                break;

            case 'print':
                // Redirects to the landscape print view with selected IDs
                return redirect()->route('students.print', ['ids' => implode(',', $ids)]);

            default:
                $msg = "No valid action selected.";
        }

        return back()->with('success', $msg);
    }

    // ==========================================
    // 9. PRINT VIEW (Landscape format)
    // ==========================================
    public function printList(Request $request)
    {
        $academy = Auth::user()->academy; // Assuming User belongsTo Academy
        
        // IDs comma-separated pass hongi bulk action se
        if ($request->has('ids')) {
            $ids = explode(',', $request->ids);
            $students = Student::with(['academicClass', 'section'])
                               ->where('academy_id', $academy->id)
                               ->whereIn('id', $ids)
                               ->get();
        } else {
            // Agar koi bulk select nahi kiya tu filters k mutabiq print nikal dega
            $students = Student::with(['academicClass', 'section'])
                               ->where('academy_id', $academy->id)
                               ->when($request->class_id, fn($q, $id) => $q->where('academic_class_id', $id))
                               ->when($request->status, fn($q, $status) => $q->where('status', $status))
                               ->get();
        }

        // Return a specialized print view
        return view('students.print', compact('students', 'academy'));
    }

    // ==========================================
    // 10. GOOGLE CONTACTS CSV (Existing)
    // ==========================================
    public function exportContacts()
    {
        $academyId = Auth::user()->academy_id;
        $students = Student::where('academy_id', $academyId)->where('status', 'Active')->get();

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=students_contacts.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($students) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Given Name', 'Family Name', 'Phone 1 - Type', 'Phone 1 - Value', 'Organization 1 - Name', 'Notes']);

            foreach ($students as $student) {
                $className = $student->academicClass->name ?? '';
                $sectionName = $student->section ? '-' . $student->section->name : '';
                
                fputcsv($file, [
                    $student->name,
                    $student->father_name,
                    'Mobile',
                    $student->mobile,
                    Auth::user()->academy->name ?? 'MSZ ERP',
                    "Roll No: {$student->roll_number}, Class: {$className}{$sectionName}"
                ]);
            }
            fclose($file);
        };

        return new StreamedResponse($callback, 200, $headers);
    }
}
