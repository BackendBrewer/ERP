<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\AcademicClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubjectController extends Controller
{
    public function index()
    {
        $academyId = Auth::user()->academy_id;
        $subjects = Subject::where('academy_id', $academyId)->get();
        $classes = AcademicClass::where('academy_id', $academyId)->get();
        
        $groups = SubjectGroup::with(['academicClass', 'subjects'])
                              ->where('academy_id', $academyId)
                              ->get();

        return view('subjects.index', compact('subjects', 'classes', 'groups'));
    }

    public function storeSubject(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        Subject::create([
            'academy_id' => Auth::user()->academy_id,
            'name' => $request->name
        ]);
        return back()->with('success', 'Subject add ho gaya.');
    }

    public function storeGroup(Request $request)
    {
        $request->validate([
            'academic_class_id' => 'required|exists:academic_classes,id',
            'name' => 'required|string|max:255',
            'subjects' => 'required|array',
            'subjects.*' => 'exists:subjects,id'
        ]);

        $group = SubjectGroup::create([
            'academy_id' => Auth::user()->academy_id,
            'academic_class_id' => $request->academic_class_id,
            'name' => $request->name
        ]);

        $group->subjects()->attach($request->subjects);

        return back()->with('success', 'Subject Group create ho kar subjects map ho gaye hain.');
    }
    
    public function destroyGroup($id)
    {
        $group = SubjectGroup::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $group->delete();
        return back()->with('success', 'Subject Group delete ho gaya.');
    }
}