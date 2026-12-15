<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    // 1. LEAVES DASHBOARD / LIST
    public function index(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        
        // Active students list for the dropdown
        $students = Student::where('academy_id', $academyId)->where('status', 'Active')->orderBy('name')->get(['id', 'name', 'roll_number']);
        
        // Staff list for the dropdown
        $staffs = User::where('academy_id', $academyId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // Fetching leaves
        $leaves = Leave::with([
            'leaveable' => fn ($relation) => $relation->constrain([
                Student::class => fn ($query) => $query->where('academy_id', $academyId)->select('id', 'name'),
                User::class => fn ($query) => $query->where('academy_id', $academyId)->select('id', 'name'),
            ]),
            'approvedBy' => fn ($query) => $query->where('academy_id', $academyId)->select('id', 'name'),
        ])
                       ->where('academy_id', $academyId)
                       ->latest()
                       ->paginate(15);

        return view('attendance.leaves.index', compact('leaves', 'students', 'staffs'));
    }

    // 2. STORE NEW LEAVE
    public function store(Request $request)
    {
        $data = $request->validate([
            'applicant_type' => 'required|in:student,staff',
            'applicant_id'   => 'required|integer',
            'start_date'     => 'required|date_format:Y-m-d',
            'end_date'       => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'type'           => 'required|in:Sick,Urgent,Casual,Other',
            'reason'         => 'nullable|string|max:2000',
        ]);

        $academyId = Auth::user()->academy_id;

        // Polymorphic logic
        $leaveableType = $data['applicant_type'] === 'student' ? Student::class : User::class;
        $leaveableType::where('academy_id', $academyId)->findOrFail($data['applicant_id']);

        Leave::create([
            'academy_id'     => $academyId,
            'leaveable_type' => $leaveableType,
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
        $data = $request->validate(['status' => ['required', Rule::in(['Pending', 'Approved', 'Rejected'])]]);
        $leave = Leave::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        $leave->update([
            'status' => $data['status'],
            'approved_by' => Auth::id()
        ]);

        return back()->with('success', 'Leave status updated to ' . $request->status);
    }
}
