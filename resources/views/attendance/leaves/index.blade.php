<x-app-layout title="Manage Leaves">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Manage Leaves</h1>
            <a class="portal-action portal-action-primary px-4 py-2 text-sm" href="#add-leave">Add Leave</a>
        </div>
    </x-slot>
    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        <div class="portal-management-grid">
            
            <!-- LEAVES LIST -->
            <div class="portal-panel overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="font-bold text-gray-800 dark:text-white">Recent Leaves Record</h3>
                </div>
                <div tabindex="0" role="region" aria-label="Leave records table" class="portal-table-scroll overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-950 text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Applicant</th>
                                <th class="px-4 py-3">Dates</th>
                                <th class="px-4 py-3">Type & Reason</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($leaves as $leave)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-gray-900 dark:text-white">{{ $leave->leaveable->name ?? 'N/A' }}</p>
                                        <p class="text-xs text-gray-500">
                                            @if($leave->leaveable instanceof \App\Models\Student)
                                                Std. ID {{ $leave->leaveable->roll_number }}
                                            @else
                                                {{ class_basename($leave->leaveable_type) }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d M') }} 
                                        to 
                                        {{ \Carbon\Carbon::parse($leave->end_date)->format('d M, y') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $leave->type }}</span>
                                        <p class="text-xs text-gray-500 truncate max-w-[150px]">{{ $leave->reason }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase 
                                            {{ $leave->status == 'Approved' ? 'bg-green-100 text-green-700' : ($leave->status == 'Pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                                            {{ $leave->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($leave->status == 'Pending')
                                            <form action="{{ route('leaves.updateStatus', $leave->id) }}" method="POST" class="inline">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="Approved">
                                                <button type="submit" class="text-green-600 font-bold text-xs hover:underline">Approve</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">No leaves found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $leaves->links() }}</div>
            </div>

            <!-- ADD NEW LEAVE FORM -->
            <div id="add-leave" tabindex="-1" class="portal-panel p-6 h-fit">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b pb-2 dark:border-gray-800">Add New Leave</h3>
                
                <form action="{{ route('leaves.store') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Applicant Type</label>
                        <select name="applicant_type" id="applicant_type" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2" required>
                            <option value="student">Student</option>
                            <option value="staff">Staff Member</option>
                        </select>
                    </div>

                    <!-- Students Dropdown -->
                    <div id="student_div">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Select Student</label>
                        <select name="applicant_id" id="student_select" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2">
                            <option value="">-- Choose Student --</option>
                            @foreach($students as $std)
                                <option value="{{ $std->id }}">{{ $std->name }} (Std. ID {{ $std->roll_number }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Staff Dropdown (Hidden by default) -->
                    <div id="staff_div" class="hidden">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Select Staff</label>
                        <select name="applicant_id" id="staff_select" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2" disabled>
                            <option value="">-- Choose Staff --</option>
                            @foreach($staffs as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Start Date</label>
                            <input type="date" name="start_date" value="{{ date('Y-m-d') }}" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">End Date</label>
                            <input type="date" name="end_date" value="{{ date('Y-m-d') }}" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Leave Type</label>
                        <select name="type" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2" required>
                            <option value="Sick">Sick Leave</option>
                            <option value="Urgent">Urgent Work</option>
                            <option value="Casual">Casual Leave</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Reason (Optional)</label>
                        <textarea name="reason" rows="2" class="w-full bg-gray-50 border-gray-300 rounded text-sm px-3 py-2"></textarea>
                    </div>

                    <button type="submit" class="portal-action portal-action-primary w-full font-bold py-2 transition">
                        Submit & Approve Leave
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Toggle logic for Student/Staff select dropdown -->
    <script>
        document.getElementById('applicant_type').addEventListener('change', function() {
            let type = this.value;
            let stdDiv = document.getElementById('student_div');
            let staffDiv = document.getElementById('staff_div');
            let stdSelect = document.getElementById('student_select');
            let staffSelect = document.getElementById('staff_select');

            if(type === 'student') {
                stdDiv.classList.remove('hidden');
                staffDiv.classList.add('hidden');
                stdSelect.disabled = false;
                stdSelect.required = true;
                staffSelect.disabled = true;
                staffSelect.required = false;
            } else {
                stdDiv.classList.add('hidden');
                staffDiv.classList.remove('hidden');
                stdSelect.disabled = true;
                stdSelect.required = false;
                staffSelect.disabled = false;
                staffSelect.required = true;
            }
        });
    </script>
</x-app-layout>
