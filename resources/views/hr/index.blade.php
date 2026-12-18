<x-app-layout title="HR & Staff">
    @php
        $canCreateStaff = auth()->user()->can('create staff');
        $canManageRights = auth()->user()->can('manage permissions');
        $canEditStaff = auth()->user()->can('edit staff');
        $canDeleteStaff = auth()->user()->can('delete staff');
        $showActions = $canManageRights || $canEditStaff || $canDeleteStaff;

        $inputClasses = 'mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white';
        $labelClasses = 'block text-sm font-medium text-gray-700 dark:text-gray-300';
    @endphp

    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">HR & Staff</h1>

            <div class="portal-toolbar-actions">
                @if ($canManageRights && auth()->user()->hasRole('Principal'))
                    <a href="{{ route('hr.face-attendance.index') }}" class="portal-action portal-action-secondary px-4 py-2 text-sm">
                        Face Attendance Access
                    </a>
                @endif
                @if ($canCreateStaff)
                    <a href="#add-staff" class="portal-action portal-action-primary px-4 py-2 text-sm">Add Staff</a>
                @endif
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <p role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
            {{ session('success') }}
        </p>
    @endif

    @if ($errors->any())
        <ul role="alert" class="mb-4 list-disc rounded-lg border border-red-200 bg-red-50 p-3 pl-8 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <div @class(['portal-management-grid' => $canCreateStaff])>
        <div class="portal-panel p-6">
            <h2 class="mb-4 border-b border-gray-100 pb-2 text-lg font-bold text-gray-900 dark:border-gray-800 dark:text-white">
                Academy Staff Directory
            </h2>

            <div tabindex="0" role="region" aria-label="Staff directory table" class="portal-table-scroll">
                <table class="min-w-[35rem] text-left text-sm">
                    <thead class="border-b-2 border-gray-200 bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400">
                        <tr>
                            <th scope="col" class="px-4 py-3">Name</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">Role</th>

                            @if ($showActions)
                                <th scope="col" class="px-4 py-3">Actions</th>
                            @endif
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($staff as $member)
                            <tr class="border-b border-gray-100 transition hover:bg-gray-50 dark:border-gray-800/60 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('hr.show', $member->id) }}"
                                       class="text-blue-600 transition-colors hover:text-blue-800 hover:underline dark:text-blue-400 dark:hover:text-blue-300">
                                        {{ $member->name }}
                                    </a>
                                </td>

                                <td class="break-all px-4 py-3 text-gray-600 dark:text-gray-400">
                                    {{ $member->email }}
                                </td>

                                <td class="px-4 py-3">
                                    <span class="rounded bg-blue-100 px-2 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-900/60 dark:text-blue-300">
                                        {{ $member->roles->first()?->name ?? 'No Role' }}
                                    </span>
                                </td>

                                @if ($showActions)
                                    <td class="px-4 py-3">
                                        <div class="portal-toolbar-actions">
                                            @if ($canManageRights)
                                                <a href="{{ route('hr.staff.rights', $member->id) }}"
                                                   class="rounded border border-purple-200 bg-purple-50 px-2 py-1 text-xs font-medium text-purple-600 hover:text-purple-900 dark:border-purple-900 dark:bg-purple-950/40 dark:text-purple-400 dark:hover:text-purple-300">
                                                    Advanced Rights
                                                </a>
                                            @endif

                                            @if ($canEditStaff)
                                                <a href="{{ route('hr.edit', $member->id) }}"
                                                   class="font-medium text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300">
                                                    Edit
                                                </a>
                                            @endif

                                            @if ($canDeleteStaff)
                                                <form action="{{ route('hr.destroy', $member->id) }}"
                                                      method="POST"
                                                      class="inline"
                                                      onsubmit="return confirm('Are you sure you want to delete this staff member?');">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="font-medium text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300">
                                                        Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showActions ? 4 : 3 }}"
                                    class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    No staff members found yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $staff->links() }}</div>
        </div>

        @if ($canCreateStaff)
            <div id="add-staff" tabindex="-1" class="portal-panel p-6 transition-colors">
                <h2 class="mb-4 border-b border-gray-100 pb-2 text-lg font-bold text-gray-900 dark:border-gray-800 dark:text-white">
                    Add New Staff
                </h2>

                @if ($roles->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        No staff roles are available for you to assign.
                    </p>
                @else
                    <form action="{{ route('hr.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="staff-name" class="{{ $labelClasses }}">Full Name *</label>
                                <input id="staff-name" type="text" name="name" value="{{ old('name') }}"
                                       class="{{ $inputClasses }}" maxlength="255" required>
                            </div>

                            <div>
                                <label for="staff-phone" class="{{ $labelClasses }}">Phone Number *</label>
                                <input id="staff-phone" type="tel" name="phone" value="{{ old('phone') }}"
                                       class="{{ $inputClasses }}" maxlength="20" required>
                            </div>

                            <div>
                                <label for="staff-email" class="{{ $labelClasses }}">Email Address *</label>
                                <input id="staff-email" type="email" name="email" value="{{ old('email') }}"
                                       class="{{ $inputClasses }}" maxlength="255" required>
                            </div>

                            <div>
                                <label for="staff-password" class="{{ $labelClasses }}">Password *</label>
                                <input id="staff-password" type="password" name="password" autocomplete="new-password"
                                       class="{{ $inputClasses }}" minlength="12" required>
                            </div>

                            <div>
                                <label for="staff-qualification" class="{{ $labelClasses }}">Qualification</label>
                                <input id="staff-qualification" type="text" name="qualification"
                                       value="{{ old('qualification') }}" placeholder="e.g. MS Computer Science"
                                       class="{{ $inputClasses }}" maxlength="255">
                            </div>

                            <div>
                                <label for="staff-joining-date" class="{{ $labelClasses }}">Joining Date</label>
                                <input id="staff-joining-date" type="date" name="joining_date"
                                       value="{{ old('joining_date', now()->toDateString()) }}"
                                       class="{{ $inputClasses }}">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="staff-photo" class="{{ $labelClasses }}">Profile Picture</label>
                            <input id="staff-photo" type="file" name="photo"
                                   accept="image/jpeg,image/png,image/gif" class="{{ $inputClasses }}">
                        </div>

                        <div class="mb-6">
                            <label for="staff-role" class="{{ $labelClasses }}">Assign Role *</label>
                            <select id="staff-role" name="role" class="{{ $inputClasses }}" required>
                                <option value="">Select Role...</option>

                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}" @selected(old('role') === $role->name)>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="portal-action portal-action-primary w-full px-4 py-2 transition">
                            Save & Create Staff
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
