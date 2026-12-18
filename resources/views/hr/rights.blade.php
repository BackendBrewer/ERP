<x-app-layout title="Staff Rights">
    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-6 bg-green-50 dark:bg-green-950/60 border-l-4 border-green-500 text-green-700 dark:text-green-300 p-4 rounded shadow-sm">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <ul role="alert" class="mb-6 list-disc rounded-lg border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @php
            $hasOldRights = session()->hasOldInput();
        @endphp

        <div class="portal-panel p-8 transition-colors">
            <div class="portal-toolbar border-b border-gray-100 dark:border-gray-800 pb-4 mb-6">
                <div>
                    <h1 class="portal-heading">Advanced Rights Management</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Modifying Rights for: <span class="font-bold text-blue-600 dark:text-blue-400">{{ $staff->name }}</span> 
                        <span class="text-xs bg-gray-200 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-2 py-0.5 rounded ml-2">{{ $staff->roles->pluck('name')->first() }}</span>
                    </p>
                </div>
                <a href="{{ route('hr.index') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 underline">&larr; Back to HR</a>
            </div>

            @if(auth()->user()->hasRole('Principal') && $staff->hasRole('Class Coordinator'))
                @php
                    $faceAccess = \App\Support\FaceAttendanceAccess::directGrant($staff) !== null;
                @endphp
                <form action="{{ route('hr.staff.rights.face-attendance', $staff->id) }}" method="POST"
                    class="portal-inset mb-6 flex flex-wrap items-center justify-between gap-3 border p-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="face_attendance" value="{{ $faceAccess ? 0 : 1 }}">
                    <div>
                        <h2 class="font-semibold">Face Attendance</h2>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ $faceAccess ? 'Granted' : 'Not granted' }}. This coordinator can only use it in sections where Mark Attendance is enabled.
                            @unless(\App\Http\Controllers\CoordinatorFaceAttendanceController::enabled())
                                The face pilot is currently turned off.
                            @endunless
                        </p>
                    </div>
                    <button type="submit" class="portal-action portal-action-secondary px-4 py-2 text-sm">
                        {{ $faceAccess ? 'Remove Face Attendance Access' : 'Grant Face Attendance Access' }}
                    </button>
                </form>
            @endif

            <form action="{{ route('hr.staff.rights.update', $staff->id) }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    
                    <!-- LEFT COLUMN: Direct Modules (Extra Access) -->
                    <div class="lg:col-span-4 space-y-6">
                        <div class="portal-inset p-5 rounded border border-gray-200 dark:border-gray-800">
                            <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-2 border-b border-gray-200 dark:border-gray-800 pb-2">Direct Modules</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Assign extra module permissions overriding the base role.</p>
                            
                            <div class="space-y-3 max-h-[400px] overflow-y-auto pr-2 custom-scrollbar">
                                @foreach($permissions ?? [] as $permission)
                                    <label class="flex items-center space-x-3 cursor-pointer p-1.5 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                            @checked($hasOldRights ? in_array($permission->name, (array) old('permissions', []), true) : $staff->hasDirectPermission($permission->name))
                                            class="form-checkbox h-4 w-4 text-blue-600 rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 focus:ring-blue-500">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 capitalize">{{ str_replace('_', ' ', $permission->name) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Granular Section/Subject Allocation (Hidden for Top Roles) -->
                    @if(!$staff->hasGlobalAcademicAccess())
                    <div class="lg:col-span-8">
                        <div class="bg-blue-50 dark:bg-blue-950/30 p-6 rounded border border-blue-100 dark:border-blue-900/50">
                            <div class="mb-6 border-b border-blue-200 dark:border-blue-900 pb-2">
                                <h3 class="text-lg font-bold text-blue-900 dark:text-blue-300">Class & Section Allocation</h3>
                                <p class="text-xs text-blue-700 dark:text-blue-400 mt-1">Assign specific sections or subjects to this staff member.</p>
                            </div>
                            
                            <div class="space-y-5 max-h-[500px] overflow-y-auto pr-2 custom-scrollbar">
                                @foreach($classes ?? [] as $class)
                                    @if($class->sections && $class->sections->count() > 0)
                                        <div class="portal-panel p-4 border-blue-100">
                                            <h4 class="text-base font-bold text-gray-800 dark:text-white mb-3 pb-2 border-b border-gray-100 dark:border-gray-700">
                                                {{ $class->name }}
                                            </h4>

                                            <div class="space-y-4 pl-2">
                                                @foreach($class->sections ?? [] as $section)
                                                    <div class="border-l-2 border-indigo-200 dark:border-indigo-800 pl-4 py-2" @if(!$staff->hasRole('Teacher')) data-rights-assignment @endif>
                                                        
                                                        @if($staff->hasRole('Teacher'))
                                                            <!-- ========================================= -->
                                                            <!-- TEACHER BLOCK: SUBJECT LEVEL BINDING      -->
                                                            <!-- ========================================= -->
                                                            <h5 class="text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">Section: {{ $section->name }}</h5>
                                                            <div class="grid grid-cols-1 gap-3 pl-4">
                                                                @forelse($class->subjects ?? [] as $subject)
                                                                    @php
                                                                        $pivotData = ($subjectAssignments[$section->id][$subject->id] ?? null)?->pivot;
                                                                        $field = "allocations.{$section->id}.{$subject->id}";
                                                                        $isSubjectAssigned = $hasOldRights ? (bool) old($field.'.assigned') : $pivotData !== null;
                                                                    @endphp

                                                                    <div class="portal-inset p-3 rounded border border-gray-200 dark:border-gray-700" data-rights-assignment>
                                                                        <label class="flex items-center space-x-3 cursor-pointer mb-2 border-b border-gray-100 dark:border-gray-700 pb-2">
                                                                            <input type="checkbox" name="allocations[{{ $section->id }}][{{ $subject->id }}][assigned]" value="1"
                                                                                @checked($isSubjectAssigned) data-rights-toggle
                                                                                class="form-checkbox h-4 w-4 text-indigo-600 rounded focus:ring-indigo-500">
                                                                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-300">Subject: {{ $subject->name }}</span>
                                                                        </label>

                                                                        <fieldset data-rights-options @disabled(!$isSubjectAssigned) class="flex flex-wrap gap-4 pl-7 disabled:opacity-40">
                                                                            <legend class="sr-only">Permissions for {{ $subject->name }}</legend>
                                                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                                                <input type="checkbox" name="allocations[{{ $section->id }}][{{ $subject->id }}][mark_attendance]" value="1"
                                                                                    @checked($isSubjectAssigned && ($hasOldRights ? old($field.'.mark_attendance') : $pivotData?->can_mark_attendance))
                                                                                    class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Attendance</span>
                                                                            </label>
                                                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                                                <input type="checkbox" name="allocations[{{ $section->id }}][{{ $subject->id }}][send_announcements]" value="1"
                                                                                    @checked($isSubjectAssigned && ($hasOldRights ? old($field.'.send_announcements') : $pivotData?->can_send_announcements))
                                                                                    class="form-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Announcements</span>
                                                                            </label>
                                                                        </fieldset>
                                                                    </div>
                                                                @empty
                                                                    <p class="text-xs text-gray-500 italic">No subjects available in this section.</p>
                                                                @endforelse
                                                            </div>
                                                        @else
                                                            <!-- ========================================= -->
                                                            <!-- COORDINATOR BLOCK: SECTION LEVEL BINDING  -->
                                                            <!-- ========================================= -->
                                                            @php
                                                                $pivotData = $staff->assignedSections->find($section->id)?->pivot;
                                                                $field = "sections.{$section->id}";
                                                                $isAssigned = $hasOldRights ? (bool) old($field.'.assigned') : $pivotData !== null;
                                                            @endphp

                                                            <label class="flex items-center space-x-3 cursor-pointer mb-2">
                                                                <input type="checkbox" name="sections[{{ $section->id }}][assigned]" value="1"
                                                                    @checked($isAssigned) data-rights-toggle
                                                                    class="form-checkbox h-4 w-4 text-blue-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 focus:ring-blue-500">
                                                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200">Section: {{ $section->name }}</span>
                                                            </label>

                                                            <fieldset data-rights-options @disabled(!$isAssigned) class="pl-7 grid grid-cols-1 sm:grid-cols-3 gap-3 disabled:opacity-40">
                                                                <legend class="sr-only">Permissions for {{ $section->name }}</legend>
                                                                <label class="flex items-center space-x-2 cursor-pointer">
                                                                    <input type="checkbox" name="sections[{{ $section->id }}][view_students]" value="1"
                                                                        @checked($isAssigned && ($hasOldRights ? old($field.'.view_students') : $pivotData?->can_view_students))
                                                                        class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">View Students</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2 cursor-pointer">
                                                                    <input type="checkbox" name="sections[{{ $section->id }}][mark_attendance]" value="1"
                                                                        @checked($isAssigned && ($hasOldRights ? old($field.'.mark_attendance') : $pivotData?->can_mark_attendance))
                                                                        class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Mark Attendance</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2 cursor-pointer">
                                                                    <input type="checkbox" name="sections[{{ $section->id }}][manage_results]" value="1"
                                                                        @checked($isAssigned && ($hasOldRights ? old($field.'.manage_results') : $pivotData?->can_manage_results))
                                                                        class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Manage Results</span>
                                                                </label>
                                                            </fieldset>
                                                        @endif
                                                        
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                </div>

                <div class="flex justify-end mt-8 border-t border-gray-100 dark:border-gray-800 pt-5">
                    <button type="submit" class="portal-action portal-action-primary font-medium px-8 py-2.5 transition">
                        Lock Assignments
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-rights-assignment]').forEach(assignment => {
            const toggle = assignment.querySelector('[data-rights-toggle]');
            const options = assignment.querySelector('[data-rights-options]');

            const syncOptions = () => {
                options.disabled = !toggle.checked;
                if (options.disabled) {
                    options.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                        checkbox.checked = false;
                    });
                }
            };

            toggle.addEventListener('change', syncOptions);
            syncOptions();
        });
    </script>
</x-app-layout>
