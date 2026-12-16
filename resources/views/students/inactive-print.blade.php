<x-report-page :title="$title" :academy="$academy" :printable="$students->isNotEmpty()" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null" prefer-logo>
    <x-slot name="controls"><div class="controls no-print"><a href="{{ route($listRoute) }}">Back to {{ $title }}</a></div></x-slot>
    <x-slot name="details"><p>{{ $students->count() }} {{ \Illuminate\Support\Str::plural('student', $students->count()) }}</p></x-slot>
    <x-slot name="styles">
        <style>
            .status-report { font-size: 9pt; }
            .status-report th, .status-report td { padding: 5px 7px; vertical-align: top; }
            .status-report .photo-column { width: 9%; text-align: center; }
            .student-photo { border-radius: 50%; object-fit: cover; }
        </style>
    </x-slot>
    <table class="status-report">
        <thead><tr>
            <th scope="col" class="photo-column">Photo</th>
            <th scope="col">Student</th>
            <th scope="col">Contact &amp; Address</th>
            <th scope="col">Class &amp; Admission</th>
            <th scope="col">Status @if($status === 'Struck off') / Reason @endif</th>
        </tr></thead>
        <tbody>
            @forelse($students as $student)
                @php
                    $photo = $student->photo ? route('photos.students', $student) : null;
                    if ($pdfMode ?? false) {
                        $portrait = \App\Support\ReportPreview::studentPhoto($student->photo);
                        $photo = $portrait ? 'data:image/jpeg;base64,'.base64_encode($portrait) : null;
                    }
                @endphp
                <tr>
                    <td class="photo-column">
                        @if($photo)
                            <img src="{{ $photo }}" class="student-photo" style="width: 16mm; height: 16mm" alt="Photo of {{ $student->name }}">
                        @else
                            No photo
                        @endif
                    </td>
                    <td>
                        <strong>{{ $student->name }}</strong><br>Std. ID {{ $student->roll_number }}<br>
                        Father: {{ $student->father_name }}
                        @if($student->father_occupation)<br>Father's occupation: {{ $student->father_occupation }}@endif
                        @if($student->dob)<br>Date of birth: {{ \Illuminate\Support\Carbon::parse($student->dob)->format('d M Y') }}@endif
                        <br>Gender: {{ $student->gender }}
                        @if($student->blood_group)<br>Blood group: {{ $student->blood_group }}@endif
                        @if($student->cnic_bform)<br>B-Form / CNIC: {{ $student->cnic_bform }}@endif
                    </td>
                    <td>
                        Mobile: {{ $student->mobile }}
                        @if($student->res_phone)<br>Home phone: {{ $student->res_phone }}@endif
                        @if($student->email)<br>Email: {{ $student->email }}@endif
                        @if($student->address)<br>Address: {{ $student->address }}@endif
                    </td>
                    <td>
                        Class: {{ $student->academicClass?->name ?? '—' }}
                        @if($student->section)<br>Section: {{ $student->section->name }}@endif
                        @if($student->subjectGroup)<br>Subject group: {{ $student->subjectGroup->name }}@endif
                        @if($student->admission_date)<br>Admission: {{ \Illuminate\Support\Carbon::parse($student->admission_date)->format('d M Y') }}@endif
                        @if($student->attendance_start_date)<br>Attendance start: {{ \Illuminate\Support\Carbon::parse($student->attendance_start_date)->format('d M Y') }}@endif
                        <br>Admission fee: Rs {{ number_format($student->admission_fee, 2) }}
                        <br>Tuition fee: Rs {{ number_format($student->tuition_fee, 2) }}
                        <br>Fee adjustment: Rs {{ number_format($student->fee_adjustment, 2) }}
                        <br>Net charges: Rs {{ number_format($student->net_charges, 2) }}
                    </td>
                    <td>
                        <strong>{{ $status === 'Struck off' ? 'Struck Off' : 'Pass Out' }}</strong>
                        @if($status === 'Struck off' && filled($student->struck_off_reason))
                            <br>{!! nl2br(e($student->struck_off_reason), false) !!}
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No students match this list.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-report-page>
