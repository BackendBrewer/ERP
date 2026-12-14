<table @class(['min-w-[19rem] text-left text-sm' => $screen])>
    <thead>
        <tr>
            <th scope="col" class="px-3 py-3">Roll no.</th>
            <th scope="col" class="px-3 py-3">Student</th>
            <th scope="col" class="px-3 py-3">Attendance</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-200">
        @forelse($rows as $student)
            <tr>
                <td class="px-3 py-3">{{ $student->roll_number }}</td>
                <td class="break-words px-3 py-3">{{ $student->name }}</td>
                <td class="px-3 py-3">
                    @php
                        $status = $student->attendance_status ?? 'Unmarked';
                    @endphp
                    <span @class([
                        'inline-block rounded-full border px-2.5 py-1 text-xs font-semibold' => $screen,
                        'border-green-200 bg-green-50 text-green-700' => $screen && $status === 'Present',
                        'border-red-200 bg-red-50 text-red-700' => $screen && $status === 'Absent',
                        'border-yellow-200 bg-yellow-50 text-yellow-700' => $screen && $status === 'Late',
                        'border-gray-200 text-gray-400' => $screen && in_array($status, ['Leave', 'Unmarked'], true),
                    ])>{{ $status }}</span>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="px-3 py-5">{{ $absentOnly ? 'No absent students recorded for this section and date.' : 'No students for this section and date.' }}</td></tr>
        @endforelse
    </tbody>
</table>
