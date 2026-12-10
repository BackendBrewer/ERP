<x-app-layout title="Edit Class">
    <x-slot name="header">
        <h1 class="portal-heading">
            {{ __('Edit Class Name') }} - {{ $class->name }}
        </h1>
    </x-slot>

    <div class="portal-panel max-w-2xl mx-auto p-6 mt-6 transition-colors">
        
        <div class="portal-toolbar mb-6 border-b border-gray-100 dark:border-gray-800 pb-4">
            <h3 class="text-lg font-bold text-gray-800 dark:text-white">Update Class</h3>
            <a href="{{ route('classes.index') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 underline">&larr; Back to Directory</a>
        </div>

        <form action="{{ route('classes.update', $class->id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Class Name (e.g. 9th, 10th) *</label>
                <input type="text" name="name" value="{{ old('name', $class->name) }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
            </div>

            <!-- NEW: Time & Attendance Settings -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4 bg-blue-50 dark:bg-gray-800/50 p-5 rounded-md border border-blue-100 dark:border-gray-700 mb-8">
                <div class="md:col-span-3 mb-1">
                    <h4 class="text-sm font-bold text-gray-800 dark:text-white">Time & Attendance Settings</h4>
                    <p class="text-xs text-gray-500">Student is time k baad automatic "Late" count hoga.</p>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Class Start Time</label>
                    <input type="time" name="start_time" value="{{ old('start_time', $class->start_time ? \Carbon\Carbon::parse($class->start_time)->format('H:i') : '') }}" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white rounded-md">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Class End Time</label>
                    <input type="time" name="end_time" value="{{ old('end_time', $class->end_time ? \Carbon\Carbon::parse($class->end_time)->format('H:i') : '') }}" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white rounded-md">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Late Margin (Minutes) *</label>
                    <input type="number" name="late_margin_minutes" value="{{ old('late_margin_minutes', $class->late_margin_minutes ?? 15) }}" placeholder="e.g. 15" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white rounded-md" required>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('classes.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-700 rounded-md text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition">Cancel</a>
                <button type="submit" class="portal-action portal-action-primary px-6 py-2 transition">
                    Update Class
                </button>
            </div>
        </form>
    </div>
</x-app-layout>