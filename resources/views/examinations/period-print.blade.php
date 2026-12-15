<x-report-page :title="$mode === 'cards' ? 'Result Card' : 'Class Result Sheet'" :academy="$academy">
    <x-slot name="controls"><div class="controls no-print"><button type="button" onclick="window.print()">Print</button></div></x-slot>
    <x-slot name="details">
        <p>{{ \Carbon\CarbonImmutable::create((int) $filters['year'], (int) $filters['month'], 1)->format('F Y') }}
            @if($section) · {{ $section->class_name }} / {{ $section->name }} @endif
        </p>
    </x-slot>
    @if($mode === 'cards')
        @forelse($results as $result)
            <section class="report-section" style="break-after: {{ $loop->last ? 'auto' : 'page' }}">
                <h2>{{ $result['student']->name }}</h2>
                <p>Father name {{ $result['student']->father_name }} · Student ID {{ $result['student']->id }} · Roll no. {{ $result['student']->roll_number }}</p>
                <table>
                    <thead><tr><th>Test</th><th>Test type</th><th>Subject</th><th>Obtained marks</th><th>Total marks</th></tr></thead>
                    <tbody>
                        @foreach($result['entries'] as $entry)
                            <tr><td>{{ $entry->test }}</td><td>{{ $entry->test_type }}</td><td>{{ $entry->subject_name }}</td>
                                <td>{{ $entry->absent ? 'Absent' : $entry->marks }}</td><td>{{ $entry->max_marks }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p>Total {{ $result['marks'] }} / {{ $result['maximum'] }} · {{ number_format($result['percentage'], 2) }}% · Position {{ $result['position'] }}</p>
            </section>
        @empty
            <p>No processed results match these filters.</p>
        @endforelse
    @else
        @php($papers = $results->flatMap(fn ($result) => $result['entries']->values())->unique('paper_id'))
        @foreach($papers->chunk(7) as $columns)
            <section class="report-section">
                <table>
                    <thead><tr><th>Student</th><th>Roll no.</th>
                        @foreach($columns as $paper)<th>{{ $paper->test }} / {{ $paper->subject_name }} ({{ $paper->max_marks }})</th>@endforeach
                        <th>Total</th><th>%</th><th>Position</th>
                    </tr></thead>
                    <tbody>
                        @foreach($results as $result)
                            <tr><td>{{ $result['student']->name }}</td><td>{{ $result['student']->roll_number }}</td>
                                @foreach($columns as $paper)
                                    @php($entry = $result['entries']->get($paper->paper_id))
                                    <td>{{ $entry?->absent ? 'Absent' : ($entry?->marks ?? '—') }}</td>
                                @endforeach
                                <td>{{ $result['marks'] }}/{{ $result['maximum'] }}</td><td>{{ number_format($result['percentage'], 2) }}</td><td>{{ $result['position'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endforeach
        @if($papers->isEmpty())<p>No processed results match these filters.</p>@endif
    @endif
</x-report-page>
