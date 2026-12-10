<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    // 1. LEAVES DASHBOARD / LIST
    public function index(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        
        // Active students list for the dropdown
        $students = Student::where('academy_id', $academyId)->where('status', 'Active')->get();
        
        // Staff list for the dropdown
        $staffs = User::where('academy_id', $academyId)->get();

        // Fetching leaves
        $leaves = Leave::with(['leaveable', 'approvedBy'])
                       ->where('academy_id', $academyId)
                       ->latest()
                       ->paginate(15);

        return view('attendance.leaves.index', compact('leaves', 'students', 'staffs'));
    }

    // 2. STORE NEW LEAVE
    public function store(Request $request)
    {
        $request->validate([
            'applicant_type' => 'required|in:student,staff',
            'applicant_id'   => 'required|integer',
            'start_date'     => 'required|date',
            'end_date'       => 'required|date|after_or_equal:start_date',
            'type'           => 'required|in:Sick,Urgent,Casual,Other',
        ]);

        $academyId = Auth::user()->academy_id;

        // Polymorphic logic
        $leaveable_type = $request->applicant_type == 'student' ? Student::class : User::class;

        Leave::create([
            'academy_id'     => $academyId,
            'leaveable_type' => $leaveable_type,
            'leaveable_id'   => $request->applicant_id,
            'start_date'     => $request->start_date,
            'end_date'       => $request->end_date,
            'type'           => $request->type,
            'reason'         => $request->reason,
            'status'         => 'Approved', // Direct approval if added by Admin
            'approved_by'    => Auth::id(),
        ]);

        return back()->with('success', 'Leave record added successfully. This will automatically reflect in the attendance sheet.');
    }

    // 3. UPDATE LEAVE STATUS (Approve/Reject)
    public function updateStatus(Request $request, $id)
    {
        $leave = Leave::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        $leave->update([
            'status' => $request->status,
            'approved_by' => Auth::id()
        ]);

        return back()->with('success', 'Leave status updated to ' . $request->status);
    }
}