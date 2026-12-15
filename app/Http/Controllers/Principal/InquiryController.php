<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AdmissionInquiry;
use App\Models\AcademicClass;
use App\Support\PrintSelection;
use App\Support\ReportPreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InquiryController extends Controller
{
    public function index()
    {
        $academyId = Auth::user()->academy_id;
        
        $inquiries = AdmissionInquiry::with('academicClass')
            ->where('academy_id', $academyId)
            ->latest()
            ->get();
            
        $classes = AcademicClass::where('academy_id', $academyId)->get();

        return view('inquiries.index', compact('inquiries', 'classes'));
    }

    public function printList(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'string', 'regex:/\A[0-9,]+\z/']]);
        $academy = $request->user()->academy;
        abort_unless($academy, 403);
        $inquiries = AdmissionInquiry::with('academicClass:id,name')->where('academy_id', $academy->id)
            ->whereIntegerInRaw('id', PrintSelection::ids($data['ids']))->latest()->get();

        return ReportPreview::respond($request, 'inquiries.print', compact('academy', 'inquiries'), 'Admission Inquiries');
    }

    // Form Dikhane ke liye (Updated for Inquiry Conversion)
    public function create(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        $classes = AcademicClass::where('academy_id', $academyId)->get();
        
        $inquiry = null;
        // Agar convert ka button daba kar aaya hai toh inquiry fetch karein
        if ($request->has('inquiry_id')) {
            $inquiry = \App\Models\AdmissionInquiry::where('academy_id', $academyId)->find($request->inquiry_id);
        }

        return view('inquiries.create', compact('classes', 'inquiry'));
    }

    public function store(Request $request)
    {
        // 1. Validation
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
        ]);

        // 2. Data Save
        $inquiry = new AdmissionInquiry();
        $inquiry->academy_id = Auth::user()->academy_id;
        $inquiry->name = $request->name;
        $inquiry->father_name = $request->father_name;
        $inquiry->phone = $request->phone;
        $inquiry->academic_class_id = $request->academic_class_id ?: null;
        $inquiry->remarks = $request->remarks;
        $inquiry->status = 'Pending';
        $inquiry->save(); 

        // 3. Redirect to List with Success Message
        return redirect()->route('inquiries.index')->with('success', 'Inquiry successfully record ho gayi hai.');
    }

    public function edit($id)
    {
        $inquiry = AdmissionInquiry::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $classes = AcademicClass::where('academy_id', Auth::user()->academy_id)->get();
        
        return view('inquiries.edit', compact('inquiry', 'classes'));
    }

    public function update(Request $request, $id)
    {
        $inquiry = AdmissionInquiry::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $inquiry->update([
            'name' => $request->name,
            'father_name' => $request->father_name,
            'phone' => $request->phone,
            'academic_class_id' => $request->academic_class_id ?: null,
            'remarks' => $request->remarks,
            'status' => $request->status // Status (Pending, Closed) update karne ke liye
        ]);

        return redirect()->route('inquiries.index')->with('success', 'Inquiry updated successfully.');
    }

    public function destroy($id)
    {
        $inquiry = AdmissionInquiry::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $inquiry->delete();
        
        return back()->with('success', 'Inquiry deleted successfully.');
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:admission_inquiries,id'
        ]);

        AdmissionInquiry::where('academy_id', \Illuminate\Support\Facades\Auth::user()->academy_id)
            ->whereIn('id', $request->ids)
            ->delete();

        return back()->with('success', count($request->ids) . ' inquiries deleted successfully.');
    }
}
