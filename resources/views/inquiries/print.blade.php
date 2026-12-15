<x-report-page title="Admission Inquiries" :academy="$academy" :printable="$inquiries->isNotEmpty()" :pdf="$pdfMode ?? false" :pdf-brand="$pdfBrand ?? null">
    <x-slot name="details"><p>{{ $inquiries->count() }} inquiries</p></x-slot>
    <table>
        <thead><tr><th>Date</th><th>Student name</th><th>Father name</th><th>Contact</th><th>Class</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($inquiries as $inquiry)
                <tr>
                    <td>{{ $inquiry->created_at?->format('d M, Y') }}</td><td>{{ $inquiry->name }}</td>
                    <td>{{ $inquiry->father_name }}</td><td>{{ $inquiry->phone }}</td>
                    <td>{{ $inquiry->academicClass?->name }}</td><td>{{ $inquiry->status }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No selected inquiries were found.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-report-page>
