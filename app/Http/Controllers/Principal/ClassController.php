<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    public function index()
    {
        $classes = AcademicClass::with('sections')->where('academy_id', Auth::user()->academy_id)->get();
        return view('classes.index', compact('classes'));
    }

    public function storeClass(Request $request)
    {
        AcademicClass::create([
            ...$request->validate($this->classRules()),
            'academy_id' => Auth::user()->academy_id,
        ]);

        return back()->with('success', 'Class successfully create ho gayi.');
    }

    public function storeSection(Request $request)
    {
        $request->validate([
            'academic_class_id' => ['bail', 'required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $request->user()->academy_id)],
            'name' => 'required|string|max:255'
        ]);

        Section::create([
            'academic_class_id' => $request->academic_class_id,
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
        $class->update($request->validate($this->classRules()));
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

    private function classRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'start_time' => 'sometimes|nullable|date_format:H:i,H:i:s',
            'end_time' => 'sometimes|nullable|date_format:H:i,H:i:s',
            'late_margin_minutes' => 'sometimes|required|integer|between:0,1440',
        ];
    }
}
