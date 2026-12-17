<thead>
    <tr><th scope="col">Admission date</th><th scope="col">Student ID</th><th scope="col">Name</th><th scope="col">Current placement</th><th scope="col">Status</th></tr>
</thead>
<tbody>
    @forelse($students as $student)
        <tr>
            <td>{{ $student->admission_date }}</td>
            <td>{{ $student->roll_number }}</td>
            <td>{{ $student->name }}</td>
            <td>{{ $student->academicClass?->name ?? 'Unassigned' }}{{ $student->section ? ' / '.$student->section->name : '' }}</td>
            <td>{{ $student->status }}</td>
        </tr>
    @empty
        <tr><td colspan="5">No admissions found in the date range.</td></tr>
    @endforelse
</tbody>
