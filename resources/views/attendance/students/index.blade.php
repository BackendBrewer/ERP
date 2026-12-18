<x-app-layout title="Daily Attendance Register">
    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-4 text-green-700 bg-green-50 p-4 rounded-md font-medium border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('attendance.scan') }}" method="POST" class="portal-panel mb-6 flex flex-wrap items-end gap-4 p-6" aria-labelledby="scan-attendance-title">
            @csrf
            <div class="w-full">
                <h2 id="scan-attendance-title" class="text-lg font-semibold">Scanner Attendance</h2>
                <p class="text-sm">Enter or scan a six-digit Std. ID to mark today's attendance.</p>
            </div>
            @if(session('scan_success'))<p role="status" class="w-full text-sm text-green-300">{{ session('scan_success') }}</p>@endif
            @error('std_id')<p role="alert" class="w-full text-sm text-red-300">{{ $message }}</p>@enderror
            <label class="block text-sm">Std. ID
                <input name="std_id" class="mt-1 block w-full font-mono" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                    value="{{ old('std_id') }}" autocomplete="off" required @if(session('scan_success') || $errors->has('std_id')) autofocus @endif>
            </label>
            <button class="portal-action portal-action-primary px-4 py-2">Mark Attendance</button>
        </form>

        @unless($class_id)
            @include('attendance.students.qr-scanner')
        @else
            <p class="mb-4 text-sm">
                <a class="underline" href="{{ route('attendance.students') }}">Open QR check-in</a>
                before loading a class sheet. Reload the sheet after scanning to see the latest attendance.
            </p>
        @endunless

        <!-- Filter / Selection Section -->
        <div class="portal-panel p-6 mb-6">
            <h1 class="portal-heading">Daily Attendance Register</h1>
            
            <form action="{{ route('attendance.students') }}" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="flex-1 w-full">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Select Class <span class="text-red-500">*</span></label>
                    <select name="class_id" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 rounded-md text-sm px-3 py-2.5 dark:text-white" required>
                        <option value="">-- Choose Class --</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ $class_id == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 w-full">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Date <span class="text-red-500">*</span></label>
                    <input type="date" name="date" value="{{ $date }}" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 rounded-md text-sm px-3 py-2.5 dark:text-white" required>
                </div>
                <div>
                    <button type="submit" class="portal-action portal-action-primary font-medium px-8 py-2.5 transition w-full md:w-auto">
                        Load Sheet
                    </button>
                </div>
            </form>
        </div>

        <!-- Attendance Marking Sheet -->
        @if($class_id && $students)
            <div class="portal-panel overflow-hidden">
                
                <!-- Action Bar -->
                <div class="portal-toolbar portal-inset px-6 py-3 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="font-bold text-gray-700 dark:text-gray-200">
                        Total Active Students: <span class="text-blue-600">{{ $students->count() }}</span>
                    </h3>
                    <button type="button" onclick="markAllPresent()" class="portal-action portal-action-secondary font-bold text-xs px-4 py-2 transition border-green-300">
                        Quick: Mark All Present
                    </button>
                </div>

                <form action="{{ route('attendance.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $class_id }}">
                    <input type="hidden" name="date" value="{{ $date }}">

                    <div tabindex="0" role="region" aria-label="Student attendance sheet" class="portal-table-scroll overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-gray-100 dark:bg-gray-950 text-gray-500 dark:text-gray-400 font-semibold uppercase text-xs">
                                <tr>
                                    <th class="px-4 py-3">Std. ID</th>
                                    <th class="px-4 py-3">Student Info</th>
                                    <th class="px-4 py-3 min-w-[300px]">Attendance Status</th>
                                    <th class="px-4 py-3">Time In</th>
                                    <th class="px-4 py-3">Comments / Remarks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($students as $student)
                                    @php
                                        // Auto-detect previous status or leave
                                        $currentStatus = $student->attendance ? $student->attendance->status : '';
                                        if(!$currentStatus && $student->on_leave) {
                                            $currentStatus = 'Leave';
                                        }
                                    @endphp
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition {{ $student->on_leave ? 'bg-yellow-50 dark:bg-yellow-900/10' : '' }}">
                                        <td class="px-4 py-3 font-bold dark:text-white">{{ $student->roll_number }}</td>
                                        <td class="px-4 py-3">
                                            <p class="font-bold text-gray-900 dark:text-white">{{ $student->name }}</p>
                                            @if($student->on_leave)
                                                <span class="text-[10px] font-bold text-yellow-700 bg-yellow-100 px-2 py-0.5 rounded-full mt-1 inline-block">ON APPROVED LEAVE</span>
                                            @endif
                                        </td>
                                        
                                        <!-- Status Radio Buttons (Fast Data Entry) -->
                                        <td class="px-4 py-3">
                                            <div class="flex space-x-3">
                                                <label class="inline-flex items-center cursor-pointer">
                                                    <input type="radio" name="attendance[{{ $student->id }}]" value="Present" class="status-radio form-radio text-green-600 h-4 w-4" {{ $currentStatus == 'Present' ? 'checked' : '' }} required>
                                                    <span class="ml-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Present</span>
                                                </label>
                                                <label class="inline-flex items-center cursor-pointer">
                                                    <input type="radio" name="attendance[{{ $student->id }}]" value="Absent" class="form-radio text-red-600 h-4 w-4" {{ $currentStatus == 'Absent' ? 'checked' : '' }}>
                                                    <span class="ml-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Absent</span>
                                                </label>
                                                <label class="inline-flex items-center cursor-pointer">
                                                    <input type="radio" name="attendance[{{ $student->id }}]" value="Late" class="form-radio text-orange-500 h-4 w-4" {{ $currentStatus == 'Late' ? 'checked' : '' }}>
                                                    <span class="ml-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Late</span>
                                                </label>
                                                <label class="inline-flex items-center cursor-pointer">
                                                    <input type="radio" name="attendance[{{ $student->id }}]" value="Leave" class="form-radio text-blue-600 h-4 w-4" {{ $currentStatus == 'Leave' ? 'checked' : '' }}>
                                                    <span class="ml-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Leave</span>
                                                </label>
                                            </div>
                                        </td>
                                        
                                        <!-- Time In & Comments -->
                                        <td class="px-4 py-3">
                                            <input type="time" name="time_in[{{ $student->id }}]" value="{{ $student->attendance->time_in ?? '' }}" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-800 rounded px-2 py-1">
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="text" name="comments[{{ $student->id }}]" value="{{ $student->attendance->late_comment ?? '' }}" placeholder="Reason if late..." class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-800 rounded px-2 py-1 placeholder-gray-400">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                            No active students found in this class.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($students->count() > 0)
                        <div class="portal-inset px-6 py-4 border-t border-gray-100 dark:border-gray-700 flex justify-end">
                            <button type="submit" class="portal-action portal-action-primary font-bold px-10 py-2.5 transition">
                                Save Attendance
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @endif
    </div>

    <script>
        function markAllPresent() {
            // Selects all radio buttons that have the value 'Present' and checks them
            let presentRadios = document.querySelectorAll('input[type="radio"][value="Present"]');
            presentRadios.forEach(radio => {
                // Agar bacha leave pr hai toh usay present mark na kre
                let row = radio.closest('tr');
                if(!row.classList.contains('bg-yellow-50')) {
                    radio.checked = true;
                }
            });
        }
    </script>
</x-app-layout>
