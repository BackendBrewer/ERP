<x-report-page title="Admission Inquiries" :academy="$academy" :printable="$inquiries->isNotEmpty()" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null" prefer-logo>
    <x-slot name="details"><p>{{ $inquiries->count() }} {{ \Illuminate\Support\Str::plural('inquiry', $inquiries->count()) }}</p></x-slot>
    <x-slot name="styles">
        <style>
            .inquiry-report th, .inquiry-report td { padding: 5px 7px; vertical-align: top; }
            .inquiry-report th:first-child { width: 12%; }
            .inquiry-report .inquiry-remarks { width: 30%; }
        </style>
    </x-slot>
    <table class="inquiry-report">
        <thead>
            <tr>
                <th scope="col">Inquiry Date</th><th scope="col">Student Name</th><th scope="col">Father Name</th>
                <th scope="col">Mobile Number</th><th scope="col">Interested Class</th><th scope="col">Status</th>
                <th scope="col" class="inquiry-remarks">Remarks / Details</th>
            </tr>
        </thead>
        <tbody>
            @forelse($inquiries as $inquiry)
                <tr>
                    <td>{{ $inquiry->created_at?->format('d M, Y') ?? '—' }}</td><td>{{ $inquiry->name }}</td>
                    <td>{{ filled($inquiry->father_name) ? $inquiry->father_name : '—' }}</td><td>{{ $inquiry->phone }}</td>
                    <td>{{ $inquiry->academicClass?->name ?? '—' }}</td><td>{{ $inquiry->status }}</td>
                    <td>{!! filled($inquiry->remarks) ? nl2br(e($inquiry->remarks), false) : '—' !!}</td>
                </tr>
            @empty
                <tr><td colspan="7">No selected inquiries were found.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-report-page>
