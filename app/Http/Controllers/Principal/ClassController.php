<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClassController extends Controller
{
    public function index()
    {
        $classes = AcademicClass::with('sections')->where('academy_id', Auth::user()->academy_id)->get();
        return view('classes.index', compact('classes'));
    }

    public function storeClass(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        AcademicClass::create([
            'academy_id' => Auth::user()->academy_id,
            'name' => $request->name
        ]);

        return back()->with('success', 'Class successfully create ho gayi.');
    }

    public function storeSection(Request $request)
    {
        $request->validate([
            'academic_class_id' => 'required|exists:academic_classes,id',
            'name' => 'required|string|max:255'
        ]);

        $class = AcademicClass::where('id', $request->academic_class_id)
                              ->where('academy_id', Auth::user()->academy_id)
                              ->firstOrFail();

        Section::create([
            'academic_class_id' => $class->id,
            'name' => $request->name
        ]);

        return back()->with('success', 'Section successfully add ho gaya.');
    }

    public function editClass($id)
    {
        $class = AcademicClass::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        return view('classes.edit', compact('class'));
    }

    public function updateClass(Request $request, $id)
    {
        $class = AcademicClass::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $request->validate(['name' => 'required|string|max:255']);
        
        $class->update(['name' => $request->name]);
        return redirect()->route('classes.index')->with('success', 'Class name successfully update ho gaya.');
    }

    public function destroyClass($id)
    {
        $class = AcademicClass::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        // Cascade delete laga hua hai, toh is class ke sections automatically delete ho jayenge
        $class->delete(); 
        return back()->with('success', 'Class aur uske tamam sections delete ho gaye hain.');
    }

    public function destroySection($id)
    {
        $section = Section::whereHas('academicClass', function($query) {
            $query->where('academy_id', Auth::user()->academy_id);
        })->findOrFail($id);
        
        $section->delete();
        return back()->with('success', 'Section delete ho gaya hai.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                => 'required|string|max:255',
            'start_time'          => 'nullable',
            'end_time'            => 'nullable',
            'late_margin_minutes' => 'required|integer|min:0',
        ]);

        AcademicClass::create([
            'academy_id'          => Auth::user()->academy_id,
            'name'                => $request->name,
            'start_time'          => $request->start_time,
            'end_time'            => $request->end_time,
            'late_margin_minutes' => $request->late_margin_minutes,
        ]);

        return back()->with('success', 'Class created successfully with timings!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'                => 'required|string|max:255',
            'start_time'          => 'nullable',
            'end_time'            => 'nullable',
            'late_margin_minutes' => 'required|integer|min:0',
        ]);

        $class = AcademicClass::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        $class->update([
            'name'                => $request->name,
            'start_time'          => $request->start_time,
            'end_time'            => $request->end_time,
            'late_margin_minutes' => $request->late_margin_minutes,
        ]);

        return redirect()->route('classes.index')->with('success', 'Class updated successfully!');
    }
}