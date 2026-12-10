<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class HRController extends Controller
{
    public function index()
    {
        $academyId = Auth::user()->academy_id;
        
        $staff = User::where('academy_id', $academyId)
                     ->where('id', '!=', Auth::id())
                     ->whereDoesntHave('roles', function($query) {
                         $query->where('name', 'Principal');
                     })
                     ->get();

        $roles = Role::whereIn('name', ['Vice Principal', 'Reception Coordinator', 'Class Coordinator', 'Teacher'])->get();

        return view('hr.index', compact('staff', 'roles'));
    }

    public function show($id)
    {
        $staff = User::with(['roles', 'permissions', 'assignedSections.academicClass', 'assignedSubjects'])->findOrFail($id);
        
        // Teacher k subjects pivot m section_id hota hai, usko map krne k liye sab sections fetch kr lein
        $sections = Section::with('academicClass')->get()->keyBy('id');

        return view('hr.show', compact('staff', 'sections'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|string|email|max:255|unique:users',
            'password'      => 'required|string|min:8',
            'role'          => 'required|string',
            'phone'         => 'required|string|max:20',
            'qualification' => 'nullable|string|max:255',
            'joining_date'  => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('staff_photos', 'public');
        }

        // User create karte waqt academy_id lazmi deni hai
        $staff = User::create([
            'name'          => $request->name,
            'email'         => $request->email,
            'password'      => Hash::make($request->password),
            'phone'         => $request->phone,
            'qualification' => $request->qualification,
            'joining_date'  => $request->joining_date,
            'is_active'     => 1,
            'photo'         => $photoPath,
            'academy_id'    => Auth::user()->academy_id, // <--- YEH LINE ADD KAREIN
        ]);

        $staff->assignRole($request->role);

        return redirect()->back()->with('success', 'Staff member added successfully!');
    }

    public function edit($id)
    {
        $user = User::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        if ($user->hasRole('Principal')) {
            abort(403, 'Aap Principal ka account edit nahi kar sakte.');
        }

        $roles = Role::whereIn('name', ['Vice Principal', 'Reception Coordinator', 'Class Coordinator', 'Teacher'])->get();
        return view('hr.edit', compact('user', 'roles'));
    }

    public function update(Request $request, $id)
    {
        // Yahan se dd($request->all()); remove kar diya gaya hai!

        $user = User::where('academy_id', Auth::user()->academy_id)->findOrFail($id);

        // Security Check
        if ($user->hasRole('Principal')) {
            abort(403, 'Aap Principal ka account update nahi kar sakte.');
        }

        if (Auth::user()->hasRole('Vice Principal') && $request->role === 'Principal') {
            return back()->withErrors(['role' => 'Aap kisi ko Principal ka role assign nahi kar sakte.']);
        }

        // Validation (Photo ki validation add kar di gayi hai)
        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email,' . $id,
            'role'          => 'required|exists:roles,name',
            'phone'         => 'required|string|max:20',
            'qualification' => 'nullable|string|max:255',
            'joining_date'  => 'nullable|date',
            'photo'         => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Max 2MB image
        ]);

        // ==== IMAGE UPLOAD LOGIC ====
        $photoPath = $user->photo; // By default purani photo ka path rakhein
        if ($request->hasFile('photo')) {
            // Agar nayi photo aayi hai, tu usay 'storage/app/public/staff_photos' m save kro
            $photoPath = $request->file('photo')->store('staff_photos', 'public');
        }

        // Saara data aur Nayi Photo Database mein Update karein
        $user->update([
            'name'          => $request->name,
            'email'         => $request->email,
            'phone'         => $request->phone,
            'qualification' => $request->qualification,
            'joining_date'  => $request->joining_date,
            'is_active'     => $request->has('is_active') ? 1 : 0,
            'photo'         => $photoPath, // <--- Nayi image database m chali gayi
        ]);

        // Agar password fill kiya hai toh update karein, warna purana hi rehne dein
        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        // Naya role assign karein
        $user->syncRoles([$request->role]);

        return redirect()->route('hr.index')->with('success', 'Staff details aur photo successfully update ho gayi hain.');
    }

    public function destroy($id)
    {
        $user = User::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        if ($user->hasRole('Principal')) {
            abort(403, 'Action Not Allowed: Aap Principal ko delete nahi kar sakte.');
        }

        $user->delete();
        return back()->with('success', 'Staff account successfully delete ho gaya hai.');
    }

    public function permissions($id)
    {
        $user = User::where('academy_id', Auth::user()->academy_id)->findOrFail($id);

        return redirect()->route('hr.staff.rights', $user);
    }

    public function updatePermissions(Request $request, $id)
    {
        $user = User::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        
        $user->syncPermissions($request->permissions ?? []);

        return redirect()->route('hr.index')->with('success', $user->name . ' ki permissions successfully update ho gayi hain.');
    }

    public function editRights($id)
    {
        $academyId = Auth::user()->academy_id;
        $staff = User::where('academy_id', $academyId)->findOrFail($id);
        
        if ($staff->hasRole('Principal')) {
            return back()->with('error', 'Super Admin (Principal) cannot be modified.');
        }

        $roles = Role::all(); 
        $permissions = Permission::all(); 
        $classes = AcademicClass::where('academy_id', $academyId)->get();

        return view('hr.rights', compact('staff', 'roles', 'permissions', 'classes'));
    }

    public function updateRights(Request $request, $id)
    {
        $staff = User::findOrFail($id);

        // 1. Direct Modules (Permissions) ko update karein (Spatie)
        $permissions = $request->input('permissions', []);
        $staff->syncPermissions($permissions);

        // ==========================================
        // 2. TEACHER LOGIC: Subject-Level Binding
        // ==========================================
        if ($staff->hasRole('Teacher')) {
            
            // Pehle is teacher ki tamam purani allocations remove kar dein (taake update easily ho sake)
            $staff->assignedSubjects()->detach();

            if ($request->has('allocations')) {
                foreach ($request->allocations as $sectionId => $subjects) {
                    foreach ($subjects as $subjectId => $subjectData) {
                        
                        // Agar subject 'assigned' wala checkbox tick hai, toh database mein entry attach karein
                        if (isset($subjectData['assigned']) && $subjectData['assigned'] == '1') {
                            $staff->assignedSubjects()->attach($subjectId, [
                                'section_id'             => $sectionId,
                                'can_view_students'      => 1, // By default allow
                                'can_mark_attendance'    => isset($subjectData['mark_attendance']) ? 1 : 0,
                                'can_send_announcements' => isset($subjectData['send_announcements']) ? 1 : 0,
                            ]);
                        }
                    }
                }
            }
        } 
        // ==========================================
        // 3. COORDINATOR LOGIC: Section-Level Binding
        // ==========================================
        else {
            $sectionSyncData = [];
            
            if ($request->has('sections')) {
                foreach ($request->sections as $sectionId => $sectionData) {
                    
                    // Agar 'assigned' ka checkbox tick hai, tabhi prepare karein
                    if (isset($sectionData['assigned']) && $sectionData['assigned'] == '1') {
                        
                        $section = Section::find($sectionId);
                        
                        if ($section) {
                            $sectionSyncData[$sectionId] = [
                                'academic_class_id'   => $section->academic_class_id,
                                'can_view_students'   => isset($sectionData['view_students']) ? 1 : 0,
                                'can_mark_attendance' => isset($sectionData['mark_attendance']) ? 1 : 0,
                                'can_manage_results'  => isset($sectionData['manage_results']) ? 1 : 0,
                            ];
                        }
                    }
                }
            }
            
            // Sync method automatically purane wale hata kar naye add kar dega
            $staff->assignedSections()->sync($sectionSyncData);
        }

        return redirect()->back()->with('success', 'Advanced rights and assignments updated successfully!');
    }
}
