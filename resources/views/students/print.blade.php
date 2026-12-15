<x-report-page title="Students List" :academy="$academy" :printable="$students->isNotEmpty()" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null">
    <x-slot name="controls"><div class="controls no-print"><a href="{{ route('students.index') }}">Back to Directory</a></div></x-slot>
    <x-slot name="details"><p>{{ $students->count() }} students</p></x-slot>
    <table>
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">Sr.</th>
                <th style="width: 10%">Std. ID</th>
                <th style="width: 20%">Student Name</th>
                <th style="width: 20%">Father Name</th>
                <th style="width: 15%">Class & Section</th>
                <th style="width: 15%">Mobile</th>
                <th style="width: 15%; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $index => $student)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="font-bold">{{ $student->roll_number }}</td>
                    <td class="font-bold">{{ $student->name }}</td>
                    <td>{{ $student->father_name }}</td>
                    <td>
                        {{ $student->academicClass->name ?? 'N/A' }}
                        @if($student->section) - {{ $student->section->name }} @endif
                    </td>
                    <td>{{ $student->mobile }}</td>
                    <td class="text-center">{{ $student->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="meta">Principal signature _____________________</p>
</x-report-page>
