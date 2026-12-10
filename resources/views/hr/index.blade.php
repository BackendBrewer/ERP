<x-app-layout title="HR & Staff">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">HR & Staff</h1>
            <a class="portal-action portal-action-primary px-4 py-2 text-sm" href="#add-staff">Add Staff</a>
        </div>
    </x-slot>

    @if(session('success'))
        <p role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</p>
    @endif

    <div class="portal-management-grid">
        
        <!-- Staff List Table -->
        <div class="portal-panel p-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Academy Staff Directory</h3>
            <div tabindex="0" role="region" aria-label="Staff directory table" class="portal-table-scroll">
                <table class="min-w-[35rem] text-left text-sm">
                    <thead class="uppercase tracking-wider border-b-2 border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 text-gray-600 dark:text-gray-400 text-xs font-semibold">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($staff as $member)
                            <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            
                                <!-- Name with Link to Profile -->
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('hr.show', $member->id) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:underline transition-colors">
                                        {{ $member->name }}
                                    </a>
                                </td>
                            
                                <td class="break-all px-4 py-3 text-gray-600 dark:text-gray-400">{{ $member->email }}</td>
                                <td class="px-4 py-3">
                                    <span class="bg-blue-100 dark:bg-blue-900/60 text-blue-800 dark:text-blue-300 px-2 py-1 rounded text-xs font-semibold">
                                        {{ $member->roles->pluck('name')->first() ?? 'No Role' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="portal-toolbar-actions">
                                        <!-- Advanced Rights Button (Dark Mode Added) -->
                                        <a href="{{ route('hr.staff.rights', $member->id) }}" class="text-purple-600 dark:text-purple-400 hover:text-purple-900 dark:hover:text-purple-300 font-medium bg-purple-50 dark:bg-purple-950/40 px-2 py-1 rounded text-xs border border-purple-200 dark:border-purple-900">
                                            Advanced Rights
                                        </a>
                                
                                        <a href="{{ route('hr.edit', $member->id) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 font-medium">Edit</a>
                                
                                        <form action="{{ route('hr.destroy', $member->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this staff member?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 font-medium">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No staff members found yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Staff Form -->
        <div id="add-staff" tabindex="-1" class="portal-panel p-6 transition-colors">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Add New Staff</h3>
            
            <form action="{{ route('hr.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <!-- Full Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Full Name *</label>
                        <input type="text" name="name" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone Number *</label>
                        <input type="text" name="phone" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email Address *</label>
                        <input type="email" name="email" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password *</label>
                        <input type="password" name="password" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required minlength="8">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <!-- Qualification -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Qualification</label>
                        <input type="text" name="qualification" placeholder="e.g. MS Computer Science" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <!-- Joining Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Joining Date</label>
                        <input type="date" name="joining_date" value="{{ date('Y-m-d') }}" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Profile Picture</label>
                    <input type="file" name="photo" accept="image/*" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Assign Role *</label>
                    <select name="role" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        <option value="">Select Role...</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="portal-action portal-action-primary w-full px-4 py-2 transition">
                    Save & Create Staff
                </button>
            </form>
        </div>
    </div>
</x-app-layout>