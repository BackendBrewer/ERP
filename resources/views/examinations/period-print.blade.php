<x-report-page title="Result Card" :academy="$academy" :printable="$results->isNotEmpty()" portrait :show-header="false" :pdf="$pdfMode ?? false">
    <x-slot name="styles">
        <style>
            .result-card { max-width: 190mm; margin: 0 auto 24px; font-size: 9pt; }
            .card-title { margin: 0 0 4mm; padding: 2mm; background: #1a2e2a; color: #fff; text-align: center; font-size: 13pt; }
            .card-meta { display: grid; grid-template-columns: 1fr 1fr auto; gap: 2mm 4mm; align-items: start; margin-bottom: 4mm; }
            .card-meta dl { margin: 0; display: grid; grid-template-columns: max-content 1fr; gap: 1mm 3mm; }
            .card-meta dt { font-weight: bold; }
            .card-meta dd { margin: 0; overflow-wrap: anywhere; }
            .student-photo { width: 18mm; height: 18mm; border-radius: 50%; object-fit: cover; }
            .student-photo-placeholder { display: grid; place-items: center; border: 1px solid #a4b5b2; font-size: 7pt; }
            .card-heading { font-size: 10pt; margin: 2mm 0 1mm; }
            .card-legend { font-size: 7pt; margin-bottom: 1mm; }
            .card-table { margin: 0 0 3mm; font-size: 7pt; }
            .card-table :is(th, td) { padding: 1mm; text-align: center; }
            .card-table :is(th, td):first-child { text-align: left; }
            .card-table .card-total { background: #e8efee; font-weight: bold; }
            .card-remarks { height: 16mm; border: 1px solid #a4b5b2; }
            .card-signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 5mm; margin-top: 14mm; text-align: center; font-size: 8pt; }
            .card-signatures span { border-top: 1px solid #879b96; padding-top: 1mm; }
            @media screen and (max-width: 620px) {
                .card-meta { grid-template-columns: 1fr 1fr; }
                .card-table { min-width: 520px; }
            }
            @media print {
                .result-card { margin: 0; }
                .card-meta, .card-signatures { break-inside: avoid; }
            }
        </style>
    </x-slot>
    @forelse($results as $result)
        @php
            $student = $result['student'];
            $card = $details->card($result);
        @endphp
        <section class="report-section result-card" aria-label="Assessment report for {{ $student->name }}">
            <x-report-academy-brand :academy="$academy" prefer-logo />
            <h1 class="card-title">Assessment Report &middot; {{ $details->month->format('F Y') }}</h1>
            <div class="card-meta">
                <dl>
                    <dt>Student name</dt><dd>{{ $student->name }}</dd>
                    <dt>Father name</dt><dd>{{ $student->father_name }}</dd>
                    <dt>Student ID / Roll No.</dt><dd>{{ $student->roll_number }}</dd>
                    <dt>Class / Section</dt><dd>{{ $section?->class_name }} / {{ $section?->name }}</dd>
                </dl>
                <dl>
                    <dt>Active days</dt><dd>{{ $card['activeDays'] }}</dd>
                    <dt>Attendance</dt><dd>{{ $card['attended'] }}</dd>
                    <dt>Position in section</dt><dd>{{ $result['position'] }}</dd>
                    <dt>Overall result</dt><dd>{{ $result['marks'] }} / {{ $result['maximum'] }} &middot; {{ number_format($result['percentage'], 2) }}% &middot; {{ $card['grade'] }}</dd>
                </dl>
                @if($card['photo'])
                    <img class="student-photo" src="data:image/jpeg;base64,{{ base64_encode($card['photo']) }}" alt="Photo of {{ $student->name }}">
                @else
                    <span class="student-photo student-photo-placeholder">No photo</span>
                @endif
            </div>
            @foreach([
                ['Assessment results', 'Total marks / Obtained marks / Percentage / Grade', $card['assessments']],
                ['Result summary of current session', 'Total marks / Obtained marks / Grade', $card['history']],
            ] as [$heading, $legend, $tables])
                <h2 class="card-heading">{{ $heading }}</h2>
                @if($tables->isEmpty())
                    <p>No processed results for this session.</p>
                @else
                    <p class="card-legend">{{ $legend }}</p>
                    @foreach($tables as $table)
                        <div class="table-scroll">
                            <table class="card-table" aria-label="{{ $heading }}">
                                <thead><tr>@foreach($table['headers'] as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead>
                                <tbody>
                                    @foreach($table['rows'] as $row)
                                        <tr @class(['card-total' => $row[0] === 'Total'])>
                                            @foreach($row as $value)<td>{{ $value }}</td>@endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                @endif
            @endforeach
            <h2 class="card-heading">Remarks</h2>
            <div class="card-remarks"></div>
            <div class="card-signatures">
                <span>Teacher's signature</span><span>Incharge's signature</span><span>Principal's signature</span>
            </div>
        </section>
    @empty
        <p>No processed results match these filters.</p>
    @endforelse
</x-report-page>
