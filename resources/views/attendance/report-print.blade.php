<x-report-page :title="$absentOnly ? 'Absent Students' : 'Attendance List'" :academy="auth()->user()->academy" :printable="$section !== null" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null">
    <x-slot name="controls">
        <div class="controls no-print">
            <a href="{{ route('attendance.report', ['section' => $section?->id, 'date' => $date, 'filter' => $absentOnly ? 'absent' : 'all']) }}">Back to Attendance Reports</a>
        </div>
    </x-slot>
    <x-slot name="details">
        @if($section)
            <p>{{ $section->class_name }} | {{ $section->name }} | {{ $date }} | {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('student', $rows->count()) }}</p>
        @endif
    </x-slot>

    @if($section)
        <div class="table-scroll">
            @include('attendance.report-table', ['screen' => false])
        </div>
    @else
        <p>No sections available.</p>
    @endif
</x-report-page>
