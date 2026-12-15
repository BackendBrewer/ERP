<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\AcademicClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index()
    {
        $academyId = Auth::user()->academy_id;
        $subjects = Subject::where('academy_id', $academyId)->get();
        $classes = AcademicClass::where('academy_id', $academyId)->get();
        
        $groups = SubjectGroup::with([
            'academicClass' => fn ($query) => $query->where('academy_id', $academyId)->select('id', 'name'),
            'subjects' => fn ($query) => $query->where('subjects.academy_id', $academyId)->select('subjects.id', 'subjects.name'),
        ])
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
        $academyId = $request->user()->academy_id;
        $data = $request->validate([
            'academic_class_id' => ['bail', 'required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
            'name' => 'required|string|max:255',
            'subjects' => ['required', 'array', 'list', 'max:250'],
            'subjects.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);
        validator($data, ['subjects' => Rule::exists('subjects', 'id')->where('academy_id', $academyId)])->validate();

        DB::transaction(function () use ($academyId, $data) {
            $group = SubjectGroup::create([
                'academy_id' => $academyId,
                'academic_class_id' => $data['academic_class_id'],
                'name' => $data['name'],
            ]);
            $group->subjects()->attach($data['subjects']);
        });

        return back()->with('success', 'Subject Group create ho kar subjects map ho gaye hain.');
    }
    
    public function destroyGroup($id)
    {
        $group = SubjectGroup::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $group->delete();
        return back()->with('success', 'Subject Group delete ho gaya.');
    }
}
