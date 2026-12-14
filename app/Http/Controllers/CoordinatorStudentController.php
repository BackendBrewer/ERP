<?php

namespace App\Http\Controllers;

use App\Support\SectionAssignments;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoordinatorStudentController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['assignment' => ['sometimes', 'integer']]);
        $user = $request->user();
        $assignments = SectionAssignments::options($user, 'can_view_students')->get();
        $assignment = isset($data['assignment']) ? $assignments->firstWhere('id', $data['assignment']) : $assignments->first();
        abort_unless($assignment, 403);

        $students = SectionAssignments::students($user, $assignment)->orderBy('roll_number')->orderBy('id')
            ->paginate(25, ['id', 'roll_number', 'name', 'status'])->appends(['assignment' => $assignment->id]);

        return view('coordinator.students', compact('assignments', 'assignment', 'students'));
    }
}
