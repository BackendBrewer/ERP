<x-app-layout title="Staff Profile">
    <div class="min-w-0">
        
        <div class="portal-toolbar mb-6">
            <h1 class="portal-heading">Staff Profile</h1>
            <a href="{{ route('hr.index') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 underline">&larr; Back to HR Directory</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- LEFT COLUMN: Profile Overview -->
            <div class="md:col-span-1 space-y-6">
                <!-- Profile Card -->
                <div class="portal-panel p-6 transition-colors text-center">
                    <div class="h-24 w-24 rounded-full bg-blue-100 dark:bg-blue-900/50 flex items-center justify-center mx-auto mb-4 border-2 border-blue-200 dark:border-blue-800 overflow-hidden">
                        @if($staff->photo)
                            <img src="{{ route('photos.staff', $staff->id) }}" alt="{{ $staff->name }}" class="h-full w-full object-cover">
                        @else
                            <span class="text-3xl font-bold text-blue-600 dark:text-blue-300">
                                {{ strtoupper(substr($staff->name, 0, 1)) }}
                            </span>
                        @endif
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">{{ $staff->name }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ $staff->email }}</p>
                    
                    <span class="inline-block bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 text-xs px-3 py-1.5 rounded-full font-semibold border border-blue-200 dark:border-blue-900 mb-2">
                        {{ $staff->roles->pluck('name')->first() ?? 'No Role' }}
                    </span>
                    
                    <div class="mt-2">
                        @if($staff->is_active)
                            <span class="text-xs text-green-600 dark:text-green-400 font-medium bg-green-50 dark:bg-green-950/30 px-2 py-1 rounded border border-green-200 dark:border-green-900/50">Active Status</span>
                        @else
                            <span class="text-xs text-red-600 dark:text-red-400 font-medium bg-red-50 dark:bg-red-950/30 px-2 py-1 rounded border border-red-200 dark:border-red-900/50">Inactive</span>
                        @endif
                    </div>
                </div>

                <!-- Personal Info -->
                <div class="portal-panel p-6 transition-colors">
                    <h4 class="font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-2 mb-4">Personal Details</h4>
                    
                    <div class="space-y-3 text-sm">
                        <div>
                            <span class="block text-gray-500 dark:text-gray-400 text-xs">Phone Number</span>
                            <span class="font-medium text-gray-900 dark:text-gray-200">{{ $staff->phone ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-500 dark:text-gray-400 text-xs">Qualification</span>
                            <span class="font-medium text-gray-900 dark:text-gray-200">{{ $staff->qualification ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-500 dark:text-gray-400 text-xs">Joining Date</span>
                            <span class="font-medium text-gray-900 dark:text-gray-200">{{ $staff->joining_date ? \Carbon\Carbon::parse($staff->joining_date)->format('d M, Y') : 'N/A' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Access & Assignments -->
            <div class="md:col-span-2 space-y-6">
                
                <!-- Direct Permissions -->
                <div class="portal-panel p-6 transition-colors">
                    <h4 class="font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-2 mb-4">Direct Module Access</h4>
                    @if($staff->permissions->count() > 0)
                        <div class="flex flex-wrap gap-2">
                            @foreach($staff->permissions as $permission)
                                <span class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs px-2.5 py-1.5 rounded border border-gray-200 dark:border-gray-700 capitalize">
                                    {{ str_replace('_', ' ', $permission->name) }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No extra direct permissions assigned.</p>
                    @endif
                </div>

                <!-- Academic Assignments -->
                <div class="portal-panel p-6 transition-colors">
                    <h4 class="font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-2 mb-4">Academic Assignments</h4>
                    
                    @if($staff->hasAnyRole(['Principal', 'Vice Principal', 'Reception Coordinator']))
                        <div class="bg-blue-50 dark:bg-blue-950/30 p-4 rounded border border-blue-100 dark:border-blue-900/50">
                            <p class="text-blue-800 dark:text-blue-300 font-medium">Global Academic Access</p>
                            <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">This role has access to all academy classes and students by default.</p>
                        </div>
                    
                    @elseif($staff->hasRole('Teacher'))
                        @if($staff->assignedSubjects->count() > 0)
                            <div class="space-y-4">
                                @foreach($staff->assignedSubjects as $subject)
                                    @php $section = $sections[$subject->pivot->section_id] ?? null; @endphp
                                    @if($section)
                                        <div class="portal-toolbar portal-inset p-3 rounded border border-gray-100 dark:border-gray-700">
                                            <div>
                                                <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $section->academicClass->name ?? 'Class' }} - {{ $section->name }}</span>
                                                <h5 class="font-bold text-gray-800 dark:text-gray-200">{{ $subject->name }}</h5>
                                            </div>
                                            <div class="flex space-x-2">
                                                @if($subject->pivot->can_mark_attendance)<span class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded">Attendance</span>@endif
                                                @if($subject->pivot->can_send_announcements)<span class="text-[10px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded">Announcements</span>@endif
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400 italic">No subjects assigned yet.</p>
                        @endif

                    @else
                        <!-- For Coordinators -->
                        @if($staff->assignedSections->count() > 0)
                            <div class="space-y-3">
                                @foreach($staff->assignedSections as $section)
                                    <div class="portal-toolbar portal-inset p-3 rounded border border-gray-100 dark:border-gray-700">
                                        <div>
                                            <span class="text-xs font-bold text-blue-600 dark:text-blue-400">{{ $section->academicClass->name ?? 'Class' }}</span>
                                            <h5 class="font-bold text-gray-800 dark:text-gray-200">Section: {{ $section->name }}</h5>
                                        </div>
                                        <div class="flex space-x-2">
                                            @if($section->pivot->can_view_students)<span class="text-[10px] bg-gray-200 text-gray-700 px-1.5 py-0.5 rounded">Students</span>@endif
                                            @if($section->pivot->can_mark_attendance)<span class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded">Attendance</span>@endif
                                            @if($section->pivot->can_manage_results)<span class="text-[10px] bg-purple-100 text-purple-700 px-1.5 py-0.5 rounded">Results</span>@endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400 italic">No sections assigned yet.</p>
                        @endif
                    @endif

                </div>
            </div>
            
        </div>
    </div>
</x-app-layout>
