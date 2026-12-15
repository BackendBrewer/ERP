<x-app-layout title="Proofread Absent SMS">
    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-4 text-green-700 bg-green-50 p-4 rounded-md font-medium border border-green-200">
                {{ session('success') }}
            </div>
        @endif
        <x-input-error :messages="$errors->get('sms')" class="mb-4" />

        <div class="portal-panel p-6">
            <div class="portal-toolbar flex-col md:flex-row mb-6 border-b pb-4 dark:border-gray-800">
                <div>
                    <h1 class="portal-heading">Proofread Absent SMS</h1>
                    <p class="text-sm text-gray-500 mt-1">Review the absent list before sending final SMS to parents. (Students on leave are excluded).</p>
                </div>
                
                <form action="{{ route('attendance.proofread') }}" method="GET" class="flex gap-2 mt-4 md:mt-0">
                    <input type="date" name="date" value="{{ $date }}" class="border-gray-300 rounded-md text-sm dark:bg-gray-800 dark:text-white">
                    <button type="submit" class="portal-action portal-action-primary px-4 py-2 text-sm">Load</button>
                </form>
            </div>

            <form action="{{ route('attendance.sendSms') }}" method="POST">
                @csrf
                <div tabindex="0" role="region" aria-label="Absent SMS review table" class="portal-table-scroll overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 font-bold">
                            <tr>
                                <th class="px-4 py-3"><input type="checkbox" id="select-all" checked class="rounded border-gray-300 text-red-600"></th>
                                <th class="px-4 py-3">Std. ID</th>
                                <th class="px-4 py-3">Student Name</th>
                                <th class="px-4 py-3">Class</th>
                                <th class="px-4 py-3">Parent Mobile</th>
                                <th class="px-4 py-3 text-center">SMS Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($absentees as $attendance)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                    <td class="px-4 py-3">
                                        <input type="checkbox" name="attendance_ids[]" value="{{ $attendance->id }}" checked class="sms-checkbox rounded border-gray-300 text-red-600">
                                    </td>
                                    <td class="px-4 py-3 font-bold dark:text-gray-300">{{ $attendance->student->roll_number }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-gray-900 dark:text-white">{{ $attendance->student->name }}</p>
                                        <p class="text-xs text-gray-500">S/O: {{ $attendance->student->father_name }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $attendance->academicClass->name ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-300">{{ $attendance->student->mobile }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded-full font-bold">Pending Approval</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-gray-500">
                                        No pending absentees found for this date. Either everyone is present/on leave, or SMS has already been sent!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($absentees->count() > 0)
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="portal-action portal-action-danger font-bold px-8 py-3 flex items-center transition" onclick="return confirm('Are you sure you want to send SMS to selected parents?')">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            Dispatch Absent SMS Now
                        </button>
                    </div>
                @endif
            </form>
            <div class="mt-4">{{ $absentees->links() }}</div>
        </div>
    </div>

    <script>
        document.getElementById('select-all').addEventListener('change', function(e) {
            document.querySelectorAll('.sms-checkbox').forEach(cb => cb.checked = e.target.checked);
        });
    </script>
</x-app-layout>
