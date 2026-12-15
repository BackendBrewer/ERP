<x-app-layout title="Classes & Sections">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Classes & Sections</h1>
            @can('manage classes')
                <a class="portal-action portal-action-primary px-4 py-2 text-sm" href="#add-class">Add Class</a>
            @endcan
        </div>
    </x-slot>

    @if(session('success'))
        <p role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</p>
    @endif

    <div class="portal-management-grid">
        
        <!-- Class Directory -->
        <div class="portal-panel p-6 transition-colors">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Classes & Sections Directory</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse($classes as $class)
                    <div class="portal-inset border border-gray-200 dark:border-gray-800 rounded p-4 flex flex-col justify-between hover:shadow-md transition">
                        <div>
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <h4 class="font-bold text-lg text-gray-900 dark:text-white">{{ $class->name }}</h4>
                                    <!-- NEW: Class Time Display -->
                                    @if($class->start_time)
                                        <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 mt-0.5 flex items-center">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            {{ \Carbon\Carbon::parse($class->start_time)->format('h:i A') }} - 
                                            {{ $class->end_time ? \Carbon\Carbon::parse($class->end_time)->format('h:i A') : 'N/A' }} 
                                            <span class="text-red-500 dark:text-red-400 ml-1">(Late: {{ $class->late_margin_minutes }}m)</span>
                                        </p>
                                    @endif
                                </div>
                                
                                @can('manage classes')
                                <div class="portal-panel flex space-x-2 items-center px-2 py-1">
                                    <a href="{{ route('classes.edit', $class->id) }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">Edit</a>
                                    <span class="text-gray-300 dark:text-gray-600">|</span>
                                    <form action="{{ route('classes.destroy', $class->id) }}" method="POST" onsubmit="return confirm('Class aur iske sab sections delete ho jayenge. Are you sure?');" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300">Delete</button>
                                    </form>
                                </div>
                                @endcan
                            </div>
                            
                            <div class="mt-3 flex flex-wrap gap-2">
                                @forelse($class->sections as $section)
                                    <div class="flex items-center bg-blue-50 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 text-xs pl-2 pr-1 py-1 rounded border border-blue-200 dark:border-blue-900">
                                        <span>{{ $section->name }}</span>
                                        @can('manage classes')
                                        <form action="{{ route('sections.destroy', $section->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this section?');" class="inline ml-1">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-400 hover:text-red-600 dark:hover:text-red-300 focus:outline-none flex items-center justify-center h-4 w-4 rounded hover:bg-red-100 dark:hover:bg-red-900/50 transition">&times;</button>
                                        </form>
                                        @endcan
                                    </div>
                                @empty
                                    <span class="text-xs text-gray-500 dark:text-gray-400 italic">No sections added.</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 text-center text-gray-500 dark:text-gray-400 py-10 border-2 border-dashed border-gray-200 dark:border-gray-800 rounded">
                        No classes added yet.
                    </div>
                @endforelse
            </div>
        </div>

        @can('manage classes')
        <div id="add-class" tabindex="-1" class="space-y-6">
            <!-- Add Class Form -->
            <div class="portal-panel p-6 transition-colors">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Add New Class</h3>
                
                <form action="{{ route('classes.store') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Class Name (e.g. 9th, 10th) *</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>

                    <!-- NEW: Time & Attendance Settings (Vertical for narrow sidebar) -->
                    <div class="bg-blue-50 dark:bg-gray-800/50 p-4 rounded-md border border-blue-100 dark:border-gray-700 mb-5 space-y-3">
                        <div>
                            <h4 class="text-sm font-bold text-gray-800 dark:text-white">Time & Attendance Settings</h4>
                            <p class="text-[11px] text-gray-500 leading-tight mt-1">Student is time k baad automatic "Late" count hoga.</p>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Class Start Time</label>
                            <input type="time" name="start_time" value="{{ old('start_time') }}" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white rounded-md">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Class End Time</label>
                            <input type="time" name="end_time" value="{{ old('end_time') }}" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white rounded-md">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Late Margin (Minutes) *</label>
                            <input type="number" name="late_margin_minutes" value="{{ old('late_margin_minutes', 15) }}" placeholder="e.g. 15" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white rounded-md" required>
                        </div>
                    </div>

                    <button type="submit" class="portal-action portal-action-primary w-full px-4 py-2 transition">
                        Save Class
                    </button>
                </form>
            </div>

            <!-- Add Section Form -->
            <div class="portal-panel p-6 transition-colors">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Add Section to Class</h3>
                
                <form action="{{ route('sections.store') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Select Class *</label>
                        <select name="academic_class_id" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            <option value="">Choose Class...</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Section Name (e.g. A, B, Morning) *</label>
                        <input type="text" name="name" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-green-500 focus:ring-green-500" required>
                    </div>
                    <button type="submit" class="portal-action portal-action-primary w-full px-4 py-2 transition">
                        Save Section
                    </button>
                </form>
            </div>
        </div>
        @endcan
    </div>
</x-app-layout>
