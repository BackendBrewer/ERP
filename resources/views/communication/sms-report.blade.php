<x-app-layout :title="$mode === 'summary' ? 'Daily SMS summary' : 'Sent SMS details'">
    <x-slot name="header"><h1 class="portal-heading">{{ $mode === 'summary' ? 'Daily SMS summary' : 'Sent SMS details' }}</h1></x-slot>
    @include('communication.feedback')
    <section class="portal-panel p-5">
        <nav class="mb-4 flex flex-wrap gap-4" aria-label="SMS reports">
            <a class="underline" href="{{ route('communication.index') }}">Communication</a>
            <a class="underline" href="{{ route('communication.sms.report', ['mode' => $mode === 'summary' ? 'details' : 'summary', 'from' => $from, 'to' => $to, ...$filters]) }}">{{ $mode === 'summary' ? 'Sent SMS details' : 'Daily SMS summary' }}</a>
            <a class="underline" href="{{ route('communication.history') }}">All campaign statuses</a>
        </nav>
        <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label>From <input type="date" name="from" value="{{ $from }}" class="block w-full" required></label>
            <label>To <input type="date" name="to" value="{{ $to }}" class="block w-full" required></label>
            <label>Recipient type <select name="source" class="block w-full">
                <option value="">All</option>
                @foreach(['student', 'inquiry', 'staff'] as $source)<option value="{{ $source }}" @selected(($filters['source'] ?? null) === $source)>{{ ucfirst($source) }}</option>@endforeach
            </select></label>
            <label>Campaign, recipient or roll no. <input name="q" maxlength="80" value="{{ $filters['q'] ?? '' }}" class="block w-full"></label>
            <button class="portal-action portal-action-primary self-end px-4 py-2">Show report</button>
        </form>
        <p class="mb-4 text-sm">Dates follow {{ $tz }}. This report counts messages the gateway accepted, not billed segments. Delivery is shown separately. Older attendance, results or fee messages sent outside this module remain in their own histories.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                @if($mode === 'summary')
                    <thead><tr><th>Date</th><th>Accepted</th><th>Delivered</th><th>Undelivered</th></tr></thead>
                    <tbody>
                        @forelse($days as $day => $counts)
                            <tr><td><a class="underline" href="{{ route('communication.sms.report', [...$filters, 'mode' => 'details', 'from' => $day, 'to' => $day]) }}">{{ $day }}</a></td><td>{{ $counts['accepted'] }}</td><td>{{ $counts['delivered'] }}</td><td>{{ $counts['undelivered'] }}</td></tr>
                        @empty<tr><td colspan="4">No accepted messages in this date range.</td></tr>@endforelse
                    </tbody>
                    @if($days)<tfoot><tr><th>Total</th><td>{{ array_sum(array_column($days, 'accepted')) }}</td><td>{{ array_sum(array_column($days, 'delivered')) }}</td><td>{{ array_sum(array_column($days, 'undelivered')) }}</td></tr></tfoot>@endif
                @else
                    <thead><tr><th>Accepted at</th><th>Campaign</th><th>Recipient (current record)</th><th>Number ending</th><th>Status</th><th>Message</th></tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr class="align-top">
                                <td>{{ \Carbon\CarbonImmutable::parse($row->accepted_at, config('app.timezone'))->setTimezone($tz)->format('Y-m-d H:i') }}</td>
                                <td>{{ $row->title }}</td><td>{{ $row->recipient_name ?? ucfirst($row->source_kind).' record' }}<br>{{ collect([$row->roll_number, $row->class_name, $row->section_name])->filter()->implode(' / ') }}</td>
                                <td>{{ $row->last_four ?? 'N/A' }}</td><td>{{ ucfirst($row->status) }}</td>
                                <td><details><summary class="cursor-pointer underline">Show message</summary><p class="min-w-48 whitespace-pre-wrap break-words">{{ \Illuminate\Support\Facades\Crypt::decryptString($row->body_encrypted) }}</p></details></td>
                            </tr>
                        @empty<tr><td colspan="6">No accepted messages in this date range.</td></tr>@endforelse
                    </tbody>
                @endif
            </table>
        </div>
        @if($rows)<div class="mt-4">{{ $rows->links() }}</div>@endif
    </section>
</x-app-layout>
