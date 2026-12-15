<x-report-page :title="'Result Sheet of '.$section->class_name.' / '.$section->name" :academy="$academy" :printable="$results->isNotEmpty()" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null">
    <x-slot name="styles">
        <style>
            @unless($pdfMode ?? false) @page { size: legal landscape; margin: 8mm; } @endunless
            main { max-width: 1400px; }
            .report-header { color: #111; border: 0; padding-bottom: 0; margin-bottom: 5mm; }
            .report-header h1 { width: 86%; margin: 3mm auto 1mm; background: #111; color: #fff; padding: 1mm; font-size: 14pt; }
            .result-matrix { color: #111; font-size: 9pt; font-variant-numeric: tabular-nums; }
            .result-matrix col.student-id { width: 9%; }
            .result-matrix col.student-name { width: 15%; }
            .result-matrix col.summary { width: 5%; }
            .result-matrix col.total { width: 6%; }
            .result-matrix th, .result-matrix td { border: 1px solid #565656; text-align: center; padding: .7mm; line-height: 1.2; }
            .result-matrix th:first-child { width: auto; }
            .result-matrix .subject-headings th { background: #c5c5c5; }
            .subject-heading, .summary-heading { writing-mode: vertical-rl; display: inline-block; max-inline-size: 36mm; padding: 1mm 0; }
            .result-matrix .row-headings th { background: #eee; }
            .result-matrix .row-headings .summary-cell { background: #c5c5c5; }
            .result-matrix .student-name-cell { text-align: left; }
            .result-matrix .no-paper { background: #ddd; }
            .result-matrix .absent-mark { font-weight: bold; }
            .matrix-legend { margin-top: 3mm; font-size: 9pt; }
            @media screen {
                .result-matrix { min-width: 940px; }
            }
            @media print {
                .result-matrix { font-size: 8pt; }
                .result-matrix-panel + .result-matrix-panel { break-before: page; }
                .matrix-legend { break-inside: avoid; }
            }
        </style>
    </x-slot>
    <x-slot name="details">
        <p><strong>Result Month</strong> {{ \Carbon\CarbonImmutable::create((int) $filters['year'], (int) $filters['month'], 1)->format('F Y') }}</p>
    </x-slot>
    @forelse($panels as $groups)
        @php($papers = $groups->collapse())
        @if(($pdfMode ?? false) && !$loop->first)<pagebreak />@endif
        <section class="result-matrix-panel report-section">
            @if($panels->count() > 1)
                <h2>Subject columns {{ $loop->iteration }} of {{ $panels->count() }}</h2>
            @endif
            <div class="table-scroll">
                <table class="result-matrix" aria-label="Class-wise results by subject and test">
                    <colgroup>
                        <col class="student-id"><col class="student-name">
                        <col class="summary" span="4"><col class="total">
                    </colgroup>
                    @foreach($groups as $subjectPapers)<colgroup span="{{ $subjectPapers->count() }}"></colgroup>@endforeach
                    <thead>
                        <tr class="subject-headings">
                            <th colspan="7">Subjects</th>
                            @foreach($groups as $subjectPapers)
                                @php($subject = $subjectPapers->first())
                                <th scope="colgroup" colspan="{{ $subjectPapers->count() }}" @if($pdfMode ?? false) style="text-rotate: -90; height: 33mm; vertical-align: middle" @endif>
                                    @if($pdfMode ?? false)
                                        {{ $subject['subject_name'] }} ({{ number_format($subject['percentage'], 2) }}%)
                                    @else
                                        <span class="subject-heading">{{ $subject['subject_name'] }} ({{ number_format($subject['percentage'], 2) }}%)</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                        <tr class="row-headings">
                            <th scope="col" style="width: 9%">Std. ID</th><th scope="col" style="width: 15%">Student Name</th>
                            <th scope="col">%</th>
                            @foreach(['Position', 'Present', 'Absent', 'Total Marks'] as $heading)
                                <th class="summary-cell" scope="col" @if($pdfMode ?? false) style="text-rotate: -90; height: 13mm; vertical-align: middle" @endif>
                                    @if($pdfMode ?? false){{ $heading }}@else<span class="summary-heading">{{ $heading }}</span>@endif
                                </th>
                            @endforeach
                            @foreach($papers as $paper)
                                <th scope="col">{{ $paper['test'] }} ({{ $paper['maximum'] }})</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $result)
                            <tr>
                                <td>{{ $result['student']->roll_number }}</td>
                                <td class="student-name-cell">{{ $result['student']->name }}</td>
                                <td>{{ number_format($result['percentage'], 2) }}</td><td>{{ $result['position'] }}</td>
                                <td>{{ $result['entries']->count() - $result['absent'] }}</td><td>{{ $result['absent'] }}</td>
                                <td>{{ $result['marks'] }}/{{ $result['maximum'] }}</td>
                                @foreach($papers as $paper)
                                    @php($entry = $result['entries']->get($paper['id']))
                                    <td @class(['no-paper' => !$entry, 'absent-mark' => $entry?->absent])>{{ $entry?->absent ? 'A' : ($entry?->marks ?? '—') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="matrix-legend">A = Absent. &mdash; = No result for this paper.</p>
        </section>
    @empty
        <p>No processed results match these filters.</p>
    @endforelse
</x-report-page>
