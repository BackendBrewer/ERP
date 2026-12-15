<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class HRController extends Controller
{
    private const STAFF_ROLES = [
        'Vice Principal',
        'Reception Coordinator',
        'Class Coordinator',
        'Teacher',
    ];

    public function index(Request $request)
    {
        $actor = $request->user();
        $staff = $this->staffQuery($actor)->with('roles')->orderBy('name')->orderBy('id')
            ->paginate(50, ['id', 'name', 'email', 'phone', 'qualification', 'joining_date', 'is_active']);
        $roles = $actor->can('create staff') ? $this->assignableRoles($actor) : collect();

        return view('hr.index', compact('staff', 'roles'));
    }

    public function show(Request $request, $id)
    {
        $actor = $request->user();
        $academyId = $actor->academy_id;

        $staff = $this->staffQuery($actor)->with([
            'roles',
            'permissions',
            'assignedSections' => fn ($query) => $query
                ->whereHas('academicClass', fn ($class) => $class->where('academy_id', $academyId))
                ->with('academicClass'),
            'assignedSubjects' => fn ($query) => $query
                ->where('subjects.academy_id', $academyId),
        ])->findOrFail($id);

        $sections = $this->academySections($academyId)
            ->whereKey($staff->assignedSubjects->pluck('pivot.section_id')->all())
            ->with('academicClass')
            ->get()
            ->keyBy('id');

        return view('hr.show', compact('staff', 'sections'));
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        abort_if($actor->academy_id === null, 403);

        $roles = $this->assignableRoles($actor);
        $data = $this->validateStaff($request, $roles);
        $role = $roles->firstWhere('name', $data['role']);

        $photo = $request->file('photo')?->store('staff_photos', 'local');
        abort_if($photo === false, 500);

        $this->saveWithPhoto($photo, function () use ($actor, $data, $role, $photo) {
            $staff = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'],
                'qualification' => $data['qualification'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
                'is_active' => true,
                'photo' => $photo,
                'academy_id' => $actor->academy_id,
            ]);

            $staff->assignRole($role);
        });

        return back()->with('success', 'Staff member added successfully!');
    }

    public function edit(Request $request, $id)
    {
        $actor = $request->user();
        $user = $this->editableStaff($actor, $id);
        $roles = $this->assignableRoles($actor);

        return view('hr.edit', compact('user', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $actor = $request->user();
        $user = $this->editableStaff($actor, $id);
        $roles = $this->assignableRoles($actor);
        $data = $this->validateStaff($request, $roles, $user);
        $role = $roles->firstWhere('name', $data['role']);
        abort_unless($user->hasRole($role) || $actor->can('manage permissions'), 403);

        $photo = $request->file('photo')?->store('staff_photos', 'local');
        abort_if($photo === false, 500);
        $oldPhoto = $user->photo;
        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'qualification' => $data['qualification'] ?? null,
            'joining_date' => $data['joining_date'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'photo' => $photo ?? $oldPhoto,
        ];

        if ($request->filled('password')) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $this->saveWithPhoto($photo, function () use ($user, $attributes, $role) {
            $user->fill($attributes);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();
            $user->syncRoles([$role]);
        });
        if ($photo && str_starts_with($oldPhoto ?? '', 'staff_photos/')) {
            Storage::disk('local')->delete($oldPhoto);
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('hr.index')
            ->with('success', 'Staff details updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $this->editableStaff($request->user(), $id)->delete();

        return back()->with('success', 'Staff account deleted successfully.');
    }

    public function permissions(Request $request, $id)
    {
        $staff = $this->editableStaff($request->user(), $id);

        return redirect()->route('hr.staff.rights', $staff);
    }

    public function updatePermissions(Request $request, $id)
    {
        $staff = $this->editableStaff($request->user(), $id);
        $staff->syncPermissions($this->validatedPermissions($request));

        return redirect()->route('hr.index')
            ->with('success', 'Staff permissions updated successfully.');
    }

    public function editRights(Request $request, $id)
    {
        $actor = $request->user();
        $staff = $this->editableStaff($actor, $id);
        $staff->load(['assignedSubjects', 'assignedSections']);

        $subjectAssignments = $staff->assignedSubjects
            ->groupBy('pivot.section_id')
            ->map(fn ($subjects) => $subjects->keyBy('id'));

        $permissions = $this->grantablePermissions($actor);
        $classes = AcademicClass::where('academy_id', $actor->academy_id)
            ->with([
                'sections',
                'subjectGroups.subjects' => fn ($query) => $query
                    ->where('subjects.academy_id', $actor->academy_id),
            ])
            ->get();

        return view('hr.rights', compact(
            'staff', 'permissions', 'classes', 'subjectAssignments'
        ));
    }

    public function updateRights(Request $request, $id)
    {
        $actor = $request->user();
        $staff = $this->editableStaff($actor, $id);
        $permissions = $this->validatedPermissions($request);

        $data = $request->validate([
            'allocations' => ['sometimes', 'array', 'max:500'],
            'allocations.*' => ['array', 'max:250'],
            'allocations.*.*' => ['array:assigned,mark_attendance,send_announcements'],
            'allocations.*.*.*' => ['boolean'],
            'sections' => ['sometimes', 'array', 'max:500'],
            'sections.*' => ['array:assigned,view_students,mark_attendance,manage_results'],
            'sections.*.*' => ['boolean'],
        ]);

        $teacher = $staff->hasRole('Teacher');
        $submitted = $teacher ? ($data['allocations'] ?? []) : ($data['sections'] ?? []);

        $sections = $this->academySections($actor->academy_id)
            ->whereIntegerInRaw('id', array_keys($submitted))
            ->get()
            ->keyBy('id');

        if (array_diff(array_keys($submitted), $sections->keys()->all()) !== []) {
            throw ValidationException::withMessages([
                'assignments' => 'Select sections that belong to your academy.',
            ]);
        }

        if ($teacher) {
            $subjectIds = collect($submitted)
                ->flatMap(fn ($subjects) => array_keys($subjects))
                ->unique();

            $validIds = Subject::where('academy_id', $actor->academy_id)
                ->whereIntegerInRaw('id', $subjectIds)
                ->pluck('id');

            if ($subjectIds->diff($validIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'assignments' => 'Select subjects that belong to your academy.',
                ]);
            }
        }

        DB::transaction(function () use ($staff, $permissions, $teacher, $submitted, $sections) {
            User::whereKey($staff->id)->lockForUpdate()->firstOrFail(['id']);
            $staff->syncPermissions($permissions);

            if ($teacher) {
                $staff->assignedSubjects()->detach();
                $rows = [];
                $now = now();
                foreach ($submitted as $sectionId => $subjects) {
                    foreach ($subjects as $subjectId => $rights) {
                        if ($rights['assigned'] ?? false) {
                            $rows[] = [
                                'user_id' => $staff->id,
                                'subject_id' => $subjectId,
                                'section_id' => $sectionId,
                                'can_view_students' => true,
                                'can_mark_attendance' => $rights['mark_attendance'] ?? false,
                                'can_send_announcements' => $rights['send_announcements'] ?? false,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
                foreach (array_chunk($rows, 100) as $batch) {
                    DB::table('teacher_subject_allocations')->insert($batch);
                }

                return;
            }

            $sectionAssignments = [];

            foreach ($submitted as $sectionId => $rights) {
                if ($rights['assigned'] ?? false) {
                    $sectionAssignments[$sectionId] = [
                        'academic_class_id' => $sections[$sectionId]->academic_class_id,
                        'can_view_students' => $rights['view_students'] ?? false,
                        'can_mark_attendance' => $rights['mark_attendance'] ?? false,
                        'can_manage_results' => $rights['manage_results'] ?? false,
                    ];
                }
            }

            $staff->assignedSections()->sync($sectionAssignments);
        });

        return back()->with('success', 'Staff rights and assignments updated successfully.');
    }

    private function staffQuery(User $actor): Builder
    {
        abort_if($actor->academy_id === null, 403);

        return User::query()
            ->where('academy_id', $actor->academy_id)
            ->whereKeyNot($actor->id)
            ->whereDoesntHave('roles', fn (Builder $query) => $query
                ->whereIn('name', ['Principal', 'Superadmin']));
    }

    private function editableStaff(User $actor, $id): User
    {
        $staff = $this->staffQuery($actor)
            ->with(['roles.permissions', 'permissions'])
            ->findOrFail($id);

        abort_if($staff->hasRole('Vice Principal') && ! $actor->hasRole('Principal'), 403);
        abort_unless(
            $staff->getAllPermissions()->every(fn ($permission) => $actor->can($permission->name)),
            403
        );

        return $staff;
    }

    private function academySections(int $academyId): Builder
    {
        return Section::query()
            ->whereHas('academicClass', fn (Builder $query) => $query->where('academy_id', $academyId));
    }

    private function saveWithPhoto(?string $photo, callable $save): void
    {
        try {
            DB::transaction($save);
        } catch (Throwable $exception) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            throw $exception;
        }
    }

    private function assignableRoles(User $actor): Collection
    {
        return Role::where('guard_name', 'web')
            ->whereIn('name', self::STAFF_ROLES)
            ->when(! $actor->hasRole('Principal'), fn ($query) => $query->where('name', '!=', 'Vice Principal'))
            ->with('permissions')
            ->get()
            ->filter(fn ($role) => $role->permissions
                ->every(fn ($permission) => $actor->can($permission->name)));
    }

    private function grantablePermissions(User $actor): Collection
    {
        return Permission::where('guard_name', 'web')
            ->get()
            ->filter(fn ($permission) => $actor->can($permission->name));
    }

    private function validatedPermissions(Request $request): array
    {
        $allowed = $this->grantablePermissions($request->user())->pluck('name')->all();

        return $request->validate([
            'permissions' => ['sometimes', 'array', 'list'],
            'permissions.*' => ['string', 'distinct', Rule::in($allowed)],
        ])['permissions'] ?? [];
    }

    private function validateStaff(Request $request, Collection $roles, ?User $user = null): array
    {
        $email = Rule::unique('users', 'email');

        if ($user !== null) {
            $email->ignore($user);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $email],
            'password' => [$user === null ? 'required' : 'nullable', 'string', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['required', 'string', Rule::in($roles->pluck('name')->all())],
            'phone' => ['required', 'string', 'max:20'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'joining_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);
    }
}
