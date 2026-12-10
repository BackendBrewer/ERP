<x-app-layout title="Staff Rights">
    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-6 bg-green-50 dark:bg-green-950/60 border-l-4 border-green-500 text-green-700 dark:text-green-300 p-4 rounded shadow-sm">
                {{ session('success') }}
            </div>
        @endif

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
                                            {{ $staff->hasDirectPermission($permission->name) ? 'checked' : '' }} 
                                            class="form-checkbox h-4 w-4 text-blue-600 rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 focus:ring-blue-500">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 capitalize">{{ str_replace('_', ' ', $permission->name) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Granular Section/Subject Allocation (Hidden for Top Roles) -->
                    @if(!$staff->hasAnyRole(['Principal', 'Vice Principal', 'Reception Coordinator']))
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
                                                    <div class="border-l-2 border-indigo-200 dark:border-indigo-800 pl-4 py-2">
                                                        
                                                        @if($staff->hasRole('Teacher'))
                                                            <!-- ========================================= -->
                                                            <!-- TEACHER BLOCK: SUBJECT LEVEL BINDING      -->
                                                            <!-- ========================================= -->
                                                            <h5 class="text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">Section: {{ $section->name }}</h5>
                                                            <div class="grid grid-cols-1 gap-3 pl-4">
                                                                @forelse($class->subjects ?? [] as $subject)
                                                                    @php
                                                                        $isSubjectAssigned = $staff->assignedSubjects()->wherePivot('section_id', $section->id)->where('subject_id', $subject->id)->exists();
                                                                        $pivotData = $isSubjectAssigned ? $staff->assignedSubjects()->wherePivot('section_id', $section->id)->where('subject_id', $subject->id)->first()->pivot : null;
                                                                    @endphp

                                                                    <div class="portal-inset p-3 rounded border border-gray-200 dark:border-gray-700">
                                                                        <label class="flex items-center space-x-3 cursor-pointer mb-2 border-b border-gray-100 dark:border-gray-700 pb-2">
                                                                            <input type="checkbox" name="allocations[{{ $section->id }}][{{ $subject->id }}][assigned]" value="1"
                                                                                {{ $isSubjectAssigned ? 'checked' : '' }} 
                                                                                class="subject-assign-toggle form-checkbox h-4 w-4 text-indigo-600 rounded focus:ring-indigo-500">
                                                                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-300">Subject: {{ $subject->name }}</span>
                                                                        </label>

                                                                        <div class="flex space-x-4 pl-7 subject-granular-options {{ $isSubjectAssigned ? '' : 'opacity-40 pointer-events-none' }}">
                                                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                                                <input type="checkbox" name="allocations[{{ $section->id }}][{{ $subject->id }}][mark_attendance]" value="1"
                                                                                    {{ ($pivotData && $pivotData->can_mark_attendance) ? 'checked' : '' }}
                                                                                    class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Attendance</span>
                                                                            </label>
                                                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                                                <input type="checkbox" name="allocations[{{ $section->id }}][{{ $subject->id }}][send_announcements]" value="1"
                                                                                    {{ ($pivotData && $pivotData->can_send_announcements) ? 'checked' : '' }}
                                                                                    class="form-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Announcements</span>
                                                                            </label>
                                                                        </div>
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
                                                                $isAssigned = $staff->assignedSections->contains($section->id);
                                                                $pivotData = $isAssigned ? $staff->assignedSections->where('id', $section->id)->first()->pivot : null;
                                                            @endphp

                                                            <label class="flex items-center space-x-3 cursor-pointer mb-2">
                                                                <input type="checkbox" name="sections[{{ $section->id }}][assigned]" value="1"
                                                                    {{ $isAssigned ? 'checked' : '' }} 
                                                                    class="section-assign-toggle form-checkbox h-4 w-4 text-blue-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 focus:ring-blue-500">
                                                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200">Section: {{ $section->name }}</span>
                                                            </label>

                                                            <div class="pl-7 grid grid-cols-1 sm:grid-cols-3 gap-3 section-granular-options {{ $isAssigned ? '' : 'opacity-40 pointer-events-none' }}">
                                                                <label class="flex items-center space-x-2 cursor-pointer">
                                                                    <input type="checkbox" name="sections[{{ $section->id }}][view_students]" value="1"
                                                                        {{ ($pivotData && $pivotData->can_view_students) ? 'checked' : '' }}
                                                                        class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">View Students</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2 cursor-pointer">
                                                                    <input type="checkbox" name="sections[{{ $section->id }}][mark_attendance]" value="1"
                                                                        {{ ($pivotData && $pivotData->can_mark_attendance) ? 'checked' : '' }}
                                                                        class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Mark Attendance</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2 cursor-pointer">
                                                                    <input type="checkbox" name="sections[{{ $section->id }}][manage_results]" value="1"
                                                                        {{ ($pivotData && $pivotData->can_manage_results) ? 'checked' : '' }}
                                                                        class="form-checkbox h-3.5 w-3.5 text-green-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Manage Results</span>
                                                                </label>
                                                            </div>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Coordinator Logic (Section Level)
            const sectionToggles = document.querySelectorAll('.section-assign-toggle');
            sectionToggles.forEach(toggle => {
                toggle.addEventListener('change', function() {
                    const optionsDiv = this.closest('.border-l-2').querySelector('.section-granular-options');
                    if(optionsDiv) {
                        if(this.checked) {
                            optionsDiv.classList.remove('opacity-40', 'pointer-events-none');
                        } else {
                            optionsDiv.classList.add('opacity-40', 'pointer-events-none');
                            const subCheckboxes = optionsDiv.querySelectorAll('input[type="checkbox"]');
                            subCheckboxes.forEach(cb => cb.checked = false);
                        }
                    }
                });
            });

            // Teacher Logic (Subject Level)
            const subjectToggles = document.querySelectorAll('.subject-assign-toggle');
            subjectToggles.forEach(toggle => {
                toggle.addEventListener('change', function() {
                    const optionsDiv = this.closest('.bg-gray-50, .dark\\:bg-gray-800').querySelector('.subject-granular-options');
                    if(optionsDiv) {
                        if(this.checked) {
                            optionsDiv.classList.remove('opacity-40', 'pointer-events-none');
                        } else {
                            optionsDiv.classList.add('opacity-40', 'pointer-events-none');
                            const subCheckboxes = optionsDiv.querySelectorAll('input[type="checkbox"]');
                            subCheckboxes.forEach(cb => cb.checked = false);
                        }
                    }
                });
            });
        });
    </script>
</x-app-layout>