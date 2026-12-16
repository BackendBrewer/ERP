<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AdmissionInquiry;
use App\Models\AcademicClass;
use App\Support\PrintSelection;
use App\Support\ReportPreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function index()
    {
        $academyId = Auth::user()->academy_id;
        
        $inquiries = AdmissionInquiry::with(['academicClass' => fn ($query) => $query->where('academy_id', $academyId)->select('id', 'name')])
            ->where('academy_id', $academyId)
            ->latest()->orderByDesc('id')
            ->paginate(50);
            
        return view('inquiries.index', compact('inquiries'));
    }

    public function printList(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'string', 'max:24000', 'regex:/\A[0-9,]+\z/']]);
        $academy = $request->user()->academy;
        abort_unless($academy, 403);
        $inquiries = AdmissionInquiry::with(['academicClass' => fn ($query) => $query->where('academy_id', $academy->id)->select('id', 'name')])->where('academy_id', $academy->id)
            ->whereIntegerInRaw('id', PrintSelection::ids($data['ids']))->latest()->get();

        return ReportPreview::respond($request, 'inquiries.print', compact('academy', 'inquiries'), 'Admission Inquiries', preferLogo: true);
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
        $academyId = $request->user()->academy_id;
        $data = $request->validate($this->inquiryRules($academyId));
        AdmissionInquiry::create([...$data, 'academy_id' => $academyId, 'status' => 'Pending']);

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
        
        $data = $request->validate([
            ...$this->inquiryRules($request->user()->academy_id),
            'status' => ['required', Rule::in(['Pending', 'Closed', 'Admitted'])],
        ]);
        $inquiry->update($data);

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
        $data = $request->validate([
            'ids' => ['required', 'array', 'list', 'max:1000'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $deleted = AdmissionInquiry::where('academy_id', $request->user()->academy_id)
            ->whereIntegerInRaw('id', $data['ids'])
            ->delete();

        return back()->with('success', "$deleted inquiries deleted successfully.");
    }

    private function inquiryRules(int $academyId): array
    {
        return [
            'name' => 'required|string|max:255',
            'father_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'academic_class_id' => ['bail', 'nullable', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
            'remarks' => 'nullable|string|max:2000',
        ];
    }
}
