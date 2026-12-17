<x-app-layout title="Fee reminder history">
    <x-slot name="header"><h1 class="portal-heading">Fee reminder history</h1></x-slot>
    @if(session('success')) <p class="portal-panel mb-4 p-4" role="status">{{ session('success') }}</p> @endif
    @if($errors->any())
        <ul class="portal-panel mb-4 space-y-1 p-4 text-red-300" role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <section class="portal-panel p-5">
        <a class="underline" href="{{ route('fees.index', ['overdue' => 1]) }}#cashier">Back to overdue bills</a>
        <p class="my-3">Accepted means the SMS gateway accepted the request, not that a handset received it. Check uncertain or stuck sends with the gateway before contacting the parent again.</p>
        <div class="portal-table-scroll overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th scope="col">Date</th><th scope="col">Student</th><th scope="col">Bill month</th><th scope="col">Status</th><th scope="col">Attempts</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->reminder_on }}</td>
                            <td>{{ $row->student_name }} ({{ $row->roll_number }})</td>
                            <td>{{ substr($row->period, 0, 7) }}</td>
                            <td>{{ match($row->status) {'accepted' => 'Accepted by gateway', 'unknown' => 'Outcome uncertain', 'skipped' => 'Skipped: bill or contact changed', default => ucfirst($row->status)} }}</td>
                            <td>{{ $row->attempts }}</td>
                            <td>
                                @if(in_array($row->status, ['failed', 'queued'], true) && $row->attempts < 3 && $row->reminder_on === now(config('app.report_timezone'))->toDateString())
                                    <form method="POST" action="{{ route('fees.reminders.retry', $row->id) }}">@csrf
                                        <button type="submit" class="underline">{{ $row->status === 'queued' ? 'Queue again' : 'Retry' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No fee reminders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    </section>
</x-app-layout>
