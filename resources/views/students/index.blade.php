<x-app-layout :title="$title">
    <div class="min-w-0">
        <x-admission-success />
        
        @if(session('success'))
            <div class="mb-4 text-green-700 bg-green-50 p-3 rounded-md text-sm border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        <div class="portal-toolbar flex-col md:flex-row mb-6 gap-4">
            <h1 class="portal-heading">{{ $title }}</h1>
            
            <div class="portal-toolbar-actions">
                @if($status === 'Active')
                    <a href="{{ route('students.admissions-report') }}" class="portal-action portal-action-secondary px-4 py-2 text-sm">Admissions by date</a>
                    <a href="{{ route('students.id-cards') }}" class="portal-action portal-action-secondary px-4 py-2 text-sm">Print section ID cards</a>
                @endif
                <a href="{{ route($printRoute, [...request()->only(['class_id', 'search']), ...($status === 'Active' ? ['status' => $status] : []), 'pdf' => 1]) }}" target="_blank" rel="noopener"
                    class="portal-action portal-action-secondary px-4 py-2 text-sm">Preview Filtered List</a>
                @can('manage admissions')
                    <a href="{{ route('admission.create') }}" class="portal-action portal-action-primary font-medium px-4 py-2 text-sm transition">
                        + New Admission
                    </a>
                @endcan
                @if($status === 'Active')
                    <a href="{{ route('students.export') }}" class="portal-action portal-action-secondary font-medium px-4 py-2 text-sm transition">
                    Export CSV
                    </a>
                @endif
            </div>
        </div>

        <!-- Filters (Class & Status) -->
        <div class="portal-panel p-4 mb-6">
            <form action="{{ route($listRoute) }}" method="GET" class="flex flex-wrap gap-4 items-end">
                <label class="flex-1 min-w-[200px] text-xs font-medium text-gray-500">
                    Search students
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Name or Std. ID" class="mt-1 block w-full text-sm">
                </label>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Filter by Class</label>
                    <select name="class_id" class="w-full bg-gray-50 border-gray-200 rounded-md text-sm px-3 py-2">
                        <option value="">All Classes</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <button type="submit" class="portal-action portal-action-primary px-6 py-2 text-sm transition">Filter List</button>
                    @if(request()->filled('class_id') || request()->filled('search'))
                        <a href="{{ route($listRoute) }}" class="ml-2 text-sm text-gray-500 hover:underline">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- BULK ACTION FORM & TABLE -->
        <form method="POST" action="{{ route($selectedPrintRoute, ['pdf' => 1]) }}" id="student-preview-form" target="_blank" hidden>
            @csrf
            <input type="hidden" name="ids">
        </form>
        <form action="{{ route('students.bulkActions') }}" method="POST" id="bulk-form">
            @csrf
            
            <!-- Bulk Action Controls -->
            <div class="flex flex-wrap items-center gap-3 mb-4 bg-blue-50 dark:bg-blue-900/20 p-3 rounded-md border border-blue-100 dark:border-blue-800">
                <span class="text-sm font-bold text-blue-800 dark:text-blue-300">With Selected:</span>
                <select name="action" id="bulk-action-select" class="border-gray-300 rounded-md text-sm py-1.5" required>
                    <option value="">Choose Action...</option>
                    <option value="print">Preview Selected for Print</option>
                    @can('edit students')
                    <option value="promote">Promote to Class</option>
                    <option value="pass_out">Mark as Pass Out</option>
                    <option value="struck_off">Mark as Struck Off</option>
                    @endcan
                </select>

                <!-- Hidden inputs for Promote Action -->
                <select name="new_class_id" id="promote-class" class="border-gray-300 rounded-md text-sm py-1.5 hidden" disabled>
                    <option value="">Select New Class...</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
                <select name="new_section_id" id="promote-section" aria-label="New section" class="border-gray-300 rounded-md text-sm py-1.5 hidden" disabled>
                    <option value="">Select Section</option>
                </select>
                <select name="new_subject_group_id" id="promote-group" aria-label="New subject group" class="border-gray-300 rounded-md text-sm py-1.5 hidden" disabled>
                    <option value="">Select Subject Group</option>
                </select>
                @can('edit students')
                    <div id="bulk-reason-row" hidden>
                        <label for="bulk-reason" class="block text-xs font-medium">Struck Off Reason (Optional)</label>
                        <input type="text" id="bulk-reason" name="struck_off_reason" maxlength="1000" value="{{ old('struck_off_reason') }}" disabled>
                    </div>
                @endcan
                <x-input-error :messages="$errors->all()" />

                <button type="submit" class="portal-action portal-action-primary px-4 py-1.5 text-sm font-medium transition">Apply</button>
            </div>

            <!-- Students Table -->
            <div tabindex="0" role="region" aria-label="Students directory table" class="portal-table-scroll portal-panel overflow-x-auto">
                <table class="min-w-full text-left text-sm whitespace-nowrap">
                    <thead class="uppercase tracking-wider border-b-2 border-gray-100 bg-gray-50 text-gray-500 text-xs font-semibold">
                        <tr>
                            <th class="px-4 py-4"><input type="checkbox" id="select-all" class="rounded border-gray-300"></th>
                            <th class="px-4 py-4">Std. ID</th>
                            <th class="px-6 py-4">Student Info</th>
                            <th class="px-6 py-4">Class</th>
                            <th class="px-4 py-4">Status</th>
                            @if($status === 'Struck off')<th class="px-6 py-4">Reason</th>@endif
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
                                @if($status === 'Struck off')
                                    <td class="max-w-xs whitespace-normal break-words px-6 py-4">{{ $student->struck_off_reason ?: '—' }}</td>
                                @endif
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('students.show', $student->id) }}" class="text-blue-600 font-semibold hover:underline">Profile</a>
                                    @if($status !== 'Active')
                                        @can('edit students')
                                            <a href="{{ route('students.edit', $student) }}" class="text-blue-600 font-semibold hover:underline">Edit</a>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $status === 'Struck off' ? 7 : 6 }}" class="px-6 py-10 text-center text-gray-500">No students found matching filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($students->hasPages()) <div class="px-6 py-4 border-t">{{ $students->links() }}</div> @endif
            </div>
        </form>
    </div>

    <script>
        document.getElementById('bulk-form').addEventListener('submit', function (event) {
            if (document.getElementById('bulk-action-select').value !== 'print') {
                if (!confirm('Confirm this bulk action?')) event.preventDefault();
                return;
            }
            event.preventDefault();
            const ids = Array.from(this.querySelectorAll('input[name="student_ids[]"]:checked'), input => input.value);
            if (!ids.length) {
                alert('Select at least one student to preview.');
                return;
            }
            const preview = document.getElementById('student-preview-form');
            preview.elements.ids.value = ids.join(',');
            preview.submit();
        });
        // Checkbox Select All Logic
        document.getElementById('select-all').addEventListener('change', function(e) {
            document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = e.target.checked);
        });

        const promoteClass = document.getElementById('promote-class');
        const promoteSection = document.getElementById('promote-section');
        const promoteGroup = document.getElementById('promote-group');
        const reasonRow = document.getElementById('bulk-reason-row');
        const reasonInput = document.getElementById('bulk-reason');
        const classUrl = @js(route('admission.class-data', ['id' => '__class__']));
        let pending;
        document.getElementById('bulk-action-select').addEventListener('change', function () {
            const promote = this.value === 'promote';
            for (const select of [promoteClass, promoteSection, promoteGroup]) {
                select.classList.toggle('hidden', !promote);
                select.disabled = !promote;
            }
            promoteClass.required = promoteGroup.required = promote;
            if (reasonRow) {
                reasonRow.hidden = this.value !== 'struck_off';
                reasonInput.disabled = reasonRow.hidden;
            }
        });
        promoteClass.addEventListener('change', async function () {
            pending?.abort();
            const load = pending = new AbortController();
            promoteSection.replaceChildren(new Option('Select Section', ''));
            promoteGroup.replaceChildren(new Option('Select Subject Group', ''));
            if (!this.value) return;
            try {
                const response = await fetch(classUrl.replace('__class__', encodeURIComponent(this.value)), {signal: load.signal});
                if (!response.ok) throw new Error('Class options unavailable');
                const data = await response.json();
                if (load.signal.aborted) return;
                for (const section of data.sections) promoteSection.add(new Option(section.name, section.id));
                for (const group of data.groups) promoteGroup.add(new Option(group.name, group.id));
            } catch (error) {
                if (!load.signal.aborted) promoteGroup.options[0].text = 'Could not load subject groups';
            }
        });
    </script>
</x-app-layout>
