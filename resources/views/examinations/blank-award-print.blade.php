<x-report-page title="Award List + Attendance Sheet" :academy="$academy" :printable="$paper->students->isNotEmpty()" portrait :show-header="false" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null">
    <x-slot name="styles">
        <style>
            main { max-width: 210mm; }
            .award-sheet { color: #111; font-size: 10pt; line-height: 1.25; }
            .award-sheet + .award-sheet { margin-top: 2rem; }
            .award-brand .report-academy-logo { padding: 0; object-fit: cover; }
            .award-title { margin: 2mm 0; padding: 1mm; background: #111; color: #fff; font-size: 12pt; text-align: center; }
            .award-fields { margin: 2mm 0; font-size: 8.5pt; }
            .award-fields td { width: 25%; border: 0; padding: .5mm; }
            .award-field-label { font-weight: bold; }
            .award-columns { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 3mm; }
            .award-layout .award-column { border: 0; padding: 0 1mm; }
            .award-roster { font-size: 8pt; }
            .award-roster th, .award-roster td { border-color: #222; padding: 1mm; }
            .award-roster th { background: #111; color: #fff; white-space: nowrap; }
            .award-roster td { height: 6.1mm; }
            .award-page-number { margin-top: 2mm; text-align: right; font-size: 8pt; }
            @media screen {
                .award-sheet { content-visibility: auto; contain-intrinsic-size: auto 940px; overflow-x: auto; }
                .award-sheet-content { min-width: 620px; }
            }
            @media print {
                .award-sheet + .award-sheet { break-before: page; margin-top: 0; }
                .award-brand, .award-fields { break-inside: avoid; }
            }
        </style>
    </x-slot>
    @php($sheets = $paper->students->chunk(56))
    @forelse($sheets as $students)
        @php($page = $loop->iteration)
        @if(($pdfMode ?? false) && !$loop->first)<pagebreak />@endif
        <section class="award-sheet">
            <div class="award-sheet-content">
                <header>
                    <div class="award-brand">
                        <x-report-academy-brand :academy="$academy" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null" prefer-logo />
                    </div>
                    <h1 class="award-title">Award List + Attendance Sheet &middot; {{ $exam->class_name }} / {{ $exam->section_name }}</h1>
                    @include('examinations.award-sheet-fields', ['fields' => [
                        'Subject' => $paper->subject_name, 'Total Marks' => $paper->max_marks,
                        'Pass Marks' => null, 'Test Date' => $testDate, 'Examiner' => null, 'Invigilator' => null,
                        'Test Name' => $exam->name, 'Period' => \Carbon\CarbonImmutable::parse($exam->exam_date)->format('M Y'),
                    ]])
                </header>
                @if($pdfMode ?? false)<table class="award-layout"><tr>@else<div class="award-columns">@endif
                    @foreach($students->chunk(28) as $column)
                        @if($pdfMode ?? false)<td class="award-column" style="width: 50%; vertical-align: top">@endif
                        <table class="award-roster" aria-label="Student signatures and marks, column {{ $loop->iteration }}">
                            <thead><tr><th style="width: 10%">Sr. #</th><th style="width: 16%">Std. ID</th><th>Name</th><th style="width: 24%">Signature</th><th style="width: 14%">Marks</th></tr></thead>
                            <tbody>
                                @foreach($column as $index => $student)
                                    <tr><td>{{ $index + 1 }}</td><td>{{ $student->roll_number }}</td><td>{{ $student->name }}</td><td></td><td></td></tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if($pdfMode ?? false)</td>@endif
                    @endforeach
                @if($pdfMode ?? false)
                    @if($students->count() <= 28)<td class="award-column" style="width: 50%"></td>@endif
                    </tr></table>
                @else
                    </div>
                @endif
                <footer>
                    @include('examinations.award-sheet-fields', ['fields' => [
                        'Total Students' => $paper->students->count(), 'Present' => null, 'Absent' => null,
                        'Pass Students' => null, 'Pass Percentage' => null, 'Received Date' => null, 'Return Date' => null,
                    ]])
                    @if($sheets->count() > 1)<p class="award-page-number">Page {{ $page }} of {{ $sheets->count() }}</p>@endif
                </footer>
            </div>
        </section>
    @empty
        <h1>Award List + Attendance Sheet</h1>
        <p>No eligible students were found for this award list.</p>
    @endforelse
</x-report-page>
