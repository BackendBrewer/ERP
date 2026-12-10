<x-app-layout title="Students Directory">
    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-4 text-green-700 bg-green-50 p-3 rounded-md text-sm border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        <div class="portal-toolbar flex-col md:flex-row mb-6 gap-4">
            <h1 class="portal-heading">Students Directory</h1>
            
            <div class="portal-toolbar-actions">
                @can('manage admissions')
                    <a href="{{ route('admission.create') }}" class="portal-action portal-action-primary font-medium px-4 py-2 text-sm transition">
                        + New Admission
                    </a>
                @endcan
                <a href="{{ route('students.export') }}" class="portal-action portal-action-secondary font-medium px-4 py-2 text-sm transition">
                    Export CSV
                </a>
            </div>
        </div>

        <!-- Filters (Class & Status) -->
        <div class="portal-panel p-4 mb-6">
            <form action="{{ route('students.index') }}" method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Filter by Class</label>
                    <select name="class_id" class="w-full bg-gray-50 border-gray-200 rounded-md text-sm px-3 py-2">
                        <option value="">All Classes</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                    <select name="status" class="w-full bg-gray-50 border-gray-200 rounded-md text-sm px-3 py-2">
                        <option value="">All Status</option>
                        <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Pass out" {{ request('status') == 'Pass out' ? 'selected' : '' }}>Pass out</option>
                        <option value="Struck off" {{ request('status') == 'Struck off' ? 'selected' : '' }}>Struck off</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="portal-action portal-action-primary px-6 py-2 text-sm transition">Filter List</button>
                    @if(request()->has('class_id') || request()->has('status'))
                        <a href="{{ route('students.index') }}" class="ml-2 text-sm text-gray-500 hover:underline">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- BULK ACTION FORM & TABLE -->
        <form action="{{ route('students.bulkActions') }}" method="POST" id="bulk-form">
            @csrf
            
            <!-- Bulk Action Controls -->
            <div class="flex flex-wrap items-center gap-3 mb-4 bg-blue-50 dark:bg-blue-900/20 p-3 rounded-md border border-blue-100 dark:border-blue-800">
                <span class="text-sm font-bold text-blue-800 dark:text-blue-300">With Selected:</span>
                <select name="action" id="bulk-action-select" class="border-gray-300 rounded-md text-sm py-1.5" required>
                    <option value="">Choose Action...</option>
                    <option value="print">Print Selected (Landscape)</option>
                    <option value="promote">Promote to Class</option>
                    <option value="pass_out">Mark as Pass Out</option>
                    <option value="struck_off">Mark as Struck Off</option>
                </select>

                <!-- Hidden inputs for Promote Action -->
                <select name="new_class_id" id="promote-class" class="border-gray-300 rounded-md text-sm py-1.5 hidden" disabled>
                    <option value="">Select New Class...</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>

                <button type="submit" class="portal-action portal-action-primary px-4 py-1.5 text-sm font-medium transition" onclick="return confirm('Confirm this bulk action?')">Apply</button>
            </div>

            <!-- Students Table -->
            <div tabindex="0" role="region" aria-label="Students directory table" class="portal-table-scroll portal-panel overflow-x-auto">
                <table class="min-w-full text-left text-sm whitespace-nowrap">
                    <thead class="uppercase tracking-wider border-b-2 border-gray-100 bg-gray-50 text-gray-500 text-xs font-semibold">
                        <tr>
                            <th class="px-4 py-4"><input type="checkbox" id="select-all" class="rounded border-gray-300"></th>
                            <th class="px-4 py-4">Roll No</th>
                            <th class="px-6 py-4">Student Info</th>
                            <th class="px-6 py-4">Class</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $student)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4"><input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="student-checkbox rounded border-gray-300 text-blue-600"></td>
                                <td class="px-4 py-4 font-bold text-gray-900">{{ $student->roll_number }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-800">{{ $student->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $student->mobile }}</p>
                                </td>
                                <td class="px-6 py-4 text-gray-700">
                                    {{ $student->academicClass->name ?? 'N/A' }} 
                                    @if($student->section) <span class="bg-blue-100 text-blue-800 text-[10px] px-2 py-0.5 rounded ml-1">{{ $student->section->name }}</span> @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase 
                                        {{ $student->status == 'Active' ? 'bg-green-100 text-green-700' : ($student->status == 'Pass out' ? 'bg-blue-100 text-blue-700' : 'bg-red-100 text-red-700') }}">
                                        {{ $student->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('students.show', $student->id) }}" class="text-blue-600 font-semibold hover:underline">Profile</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-gray-500">No students found matching filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($students->hasPages()) <div class="px-6 py-4 border-t">{{ $students->links() }}</div> @endif
            </div>
        </form>
    </div>

    <script>
        // Checkbox Select All Logic
        document.getElementById('select-all').addEventListener('change', function(e) {
            document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = e.target.checked);
        });

        // Promote Class Dropdown Toggle
        document.getElementById('bulk-action-select').addEventListener('change', function(e) {
            const classSelect = document.getElementById('promote-class');
            if(e.target.value === 'promote') {
                classSelect.classList.remove('hidden');
                classSelect.disabled = false;
                classSelect.required = true;
            } else {
                classSelect.classList.add('hidden');
                classSelect.disabled = true;
                classSelect.required = false;
            }
        });
    </script>
</x-app-layout>
