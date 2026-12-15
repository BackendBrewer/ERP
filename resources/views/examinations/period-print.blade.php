<x-report-page title="Result Card" :academy="$academy" :printable="$results->isNotEmpty()" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null">
    <x-slot name="details">
        <p>{{ \Carbon\CarbonImmutable::create((int) $filters['year'], (int) $filters['month'], 1)->format('F Y') }}
            @if($section) · {{ $section->class_name }} / {{ $section->name }} @endif
        </p>
    </x-slot>
        @forelse($results as $result)
            @if(($pdfMode ?? false) && !$loop->first)<pagebreak />@endif
            <section class="report-section result-card">
                <h2>{{ $result['student']->name }}</h2>
                <p>Std. ID {{ $result['student']->roll_number }} · Father name {{ $result['student']->father_name }}</p>
                <table>
                    <thead><tr><th>Test</th><th>Subject</th><th>Obtained marks</th><th>Total marks</th></tr></thead>
                    <tbody>
                        @foreach($result['entries'] as $entry)
                            <tr><td>{{ $entry->test }}</td><td>{{ $entry->subject_name }}</td>
                                <td>{{ $entry->absent ? 'Absent' : $entry->marks }}</td><td>{{ $entry->max_marks }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p>Total {{ $result['marks'] }} / {{ $result['maximum'] }} · {{ number_format($result['percentage'], 2) }}% · Position {{ $result['position'] }}</p>
            </section>
        @empty
            <p>No processed results match these filters.</p>
        @endforelse
</x-report-page>
