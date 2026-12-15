<x-app-layout title="Edit Staff">
    <x-slot name="header">
        <h1 class="portal-heading">
            {{ __('Edit Staff Details') }} - {{ $user->name }}
        </h1>
    </x-slot>

    <div class="portal-panel max-w-4xl mx-auto p-6 mt-6 transition-colors">
        
        <div class="portal-toolbar mb-6 border-b border-gray-100 dark:border-gray-800 pb-4">
            <h3 class="text-lg font-bold text-gray-800 dark:text-white">Update Information</h3>
            <a href="{{ route('hr.index') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 underline">&larr; Back to Directory</a>
        </div>
        @if ($errors->any())
            <div class="mb-6 bg-red-50 dark:bg-red-900/30 p-4 rounded-lg border border-red-200 dark:border-red-800">
                <div class="font-bold text-red-800 dark:text-red-300 mb-2">Oops! Kuch masla hai:</div>
                <ul class="list-disc pl-5 text-sm text-red-700 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('hr.update', $user->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone Number *</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email Address (Login ID) *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Profile Picture</label>
                    <input type="file" name="photo" accept="image/*" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Assign Role *</label>
                    <select name="role" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        <option value="">Select Role...</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" {{ $user->hasRole($role->name) ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Qualification</label>
                    <input type="text" name="qualification" value="{{ old('qualification', $user->qualification) }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Joining Date</label>
                    <input type="date" name="joining_date" value="{{ old('joining_date', $user->joining_date ? \Carbon\Carbon::parse($user->joining_date)->format('Y-m-d') : '') }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
            </div>

            <div class="portal-toolbar portal-inset mb-4 p-4 rounded border border-gray-200 dark:border-gray-700">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Account Status</label>
                    <p class="text-xs text-gray-500 dark:text-gray-400">If unchecked, the user will not be able to log in.</p>
                </div>
                <label class="flex items-center cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active ?? 1) ? 'checked' : '' }} class="form-checkbox h-5 w-5 text-blue-600 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 focus:ring-blue-500">
                    <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">Active</span>
                </label>
            </div>

            <div class="portal-inset mb-6 p-4 rounded border border-gray-200 dark:border-gray-700">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Change Password (Optional)</label>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Leave blank if you don't want to change the password.</p>
                <input type="password" name="password" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" minlength="12" autocomplete="new-password">
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('hr.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-700 rounded-md text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition">Cancel</a>
                <button type="submit" class="portal-action portal-action-primary px-6 py-2 transition">
                    Update Details
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
