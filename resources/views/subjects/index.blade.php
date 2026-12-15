<x-app-layout title="Subjects & Groups">
    <x-slot name="header">
        <h1 class="portal-heading">
            {{ __('Manage Subjects & Groups') }}
        </h1>
    </x-slot>

    <div>
        <div class="min-w-0 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Left Side: Add Master Subject -->
                <div class="md:col-span-1 space-y-6">
                    
                    @if(session('success'))
                        <div class="p-3 bg-green-50 dark:bg-green-950/60 text-green-700 dark:text-green-300 rounded border border-green-200 dark:border-green-900 text-sm">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="portal-panel p-6 transition-colors">
                        @can('manage subjects')
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Add Master Subject</h3>
                        <form action="{{ route('subjects.store') }}" method="POST">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Subject Name (e.g. Physics) *</label>
                                <input type="text" name="name" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            </div>
                            <button type="submit" class="portal-action portal-action-primary w-full px-4 py-2 transition">Save Subject</button>
                        </form>
                        @endcan

                        <div class="portal-inset mt-4 max-h-40 overflow-y-auto border border-gray-200 dark:border-gray-800 rounded p-2">
                            <p class="text-xs font-bold text-gray-500 dark:text-gray-400 mb-2 uppercase">Available Subjects</p>
                            <div class="flex flex-wrap gap-1">
                                @forelse($subjects as $sub)
                                    <span class="bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-xs px-2 py-1 rounded shadow-sm">{{ $sub->name }}</span>
                                @empty
                                    <span class="text-xs text-gray-400">No subjects yet.</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Create Subject Group -->
                @can('manage subjects')
                <div class="portal-panel md:col-span-2 p-6 transition-colors">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Create Subject Group & Map</h3>
                    
                    <form action="{{ route('subject-groups.store') }}" method="POST">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Select Class *</label>
                                <select name="academic_class_id" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm" required>
                                    <option value="">Choose Class...</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Group Name (e.g. Pre-Med, ICS) *</label>
                                <input type="text" name="name" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select Subjects for this Group *</label>
                            <div class="portal-inset grid grid-cols-2 sm:grid-cols-3 gap-2 p-4 rounded border border-gray-200 dark:border-gray-800 max-h-48 overflow-y-auto">
                                @foreach($subjects as $subject)
                                    <label class="flex items-center space-x-2 text-sm cursor-pointer hover:bg-white dark:hover:bg-gray-800 p-1 rounded text-gray-700 dark:text-gray-300 transition">
                                        <input type="checkbox" name="subjects[]" value="{{ $subject->id }}" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-blue-600 focus:ring-blue-500">
                                        <span>{{ $subject->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        
                        <button type="submit" class="portal-action portal-action-primary px-6 py-2 transition w-full sm:w-auto">
                            Create Group & Assign Subjects
                        </button>
                    </form>
                </div>
                @endcan

                <!-- Bottom: Group Directory -->
                <div class="portal-panel md:col-span-3 p-6 mt-2 transition-colors">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Subject Groups Directory</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($groups as $group)
                            <div class="border border-blue-100 dark:border-blue-900/50 bg-blue-50/30 dark:bg-blue-950/20 rounded p-4 relative hover:shadow transition">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <span class="text-xs font-bold bg-blue-100 dark:bg-blue-900/60 text-blue-800 dark:text-blue-300 px-2 py-0.5 rounded">{{ $group->academicClass->name ?? 'N/A' }}</span>
                                        <h4 class="font-bold text-gray-900 dark:text-white mt-1">{{ $group->name }}</h4>
                                    </div>
                                    @can('manage subjects')
                                    <form action="{{ route('subject-groups.destroy', $group->id) }}" method="POST" onsubmit="return confirm('Delete this group?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 font-bold">&times;</button>
                                    </form>
                                    @endcan
                                </div>
                                <div class="flex flex-wrap gap-1 mt-3">
                                    @foreach($group->subjects as $mappedSub)
                                        <span class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 text-[11px] px-1.5 py-0.5 rounded shadow-sm">
                                            {{ $mappedSub->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="col-span-3 text-center py-6 text-gray-400 dark:text-gray-500 border-2 border-dashed border-gray-200 dark:border-gray-800 rounded">
                                No subject groups created yet.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
