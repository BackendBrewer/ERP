<x-app-layout title="Communication history">
    <x-slot name="header"><h1 class="portal-heading">Communication history</h1></x-slot>
    @include('communication.feedback')
    <section class="portal-panel p-5">
        <a class="underline" href="{{ route('communication.index') }}">Back to Communication</a>
        <form method="GET" class="my-4 flex flex-wrap items-end gap-3">
            <label>Search titles <input class="mt-1 block" type="search" name="q" maxlength="100" value="{{ request('q') }}"></label>
            <label>Channel <select class="mt-1 block" name="channel">
                <option value="">All channels</option>
                <option value="sms" @selected(request('channel') === 'sms')>SMS</option>
                <option value="notice" @selected(request('channel') === 'notice')>Staff notices</option>
            </select></label>
            <label>From <input class="mt-1 block" type="date" name="from" value="{{ request('from') }}"></label>
            <label>To <input class="mt-1 block" type="date" name="to" value="{{ request('to') }}"></label>
            <button type="submit" class="portal-action portal-action-secondary px-4 py-2">Find campaigns</button>
        </form>
        @if(request('channel') !== 'notice')
            <h2 class="mb-2 font-semibold">SMS delivery summary</h2>
            <dl class="mb-4 grid grid-cols-2 gap-2 lg:grid-cols-4">
                @foreach(['delivered' => 'Delivered', 'accepted' => 'Accepted by gateway', 'pending' => 'Queued / sending', 'failed' => 'Rejected / undelivered', 'unknown' => 'Unknown', 'skipped' => 'Skipped'] as $key => $label)
                    <div class="portal-inset p-3"><dt>{{ $label }}</dt><dd class="font-semibold">{{ number_format(match($key) {
                        'pending' => ($totals['queued'] ?? 0) + ($totals['sending'] ?? 0),
                        'failed' => ($totals['rejected'] ?? 0) + ($totals['undelivered'] ?? 0),
                        default => $totals[$key] ?? 0,
                    }) }}</dd></div>
                @endforeach
            </dl>
        @endif
        <div class="space-y-3">
            @forelse($campaigns as $campaign)
                <article class="portal-inset break-words p-3">
                    <a class="font-semibold underline" href="{{ route('communication.show', $campaign->id) }}">{{ $campaign->title }}</a>
                    <p>{{ $campaign->channel === 'sms' ? 'SMS' : 'In-app' }} · {{ $campaign->recipient_count }} recipient(s) · {{ $campaign->created_at }}</p>
                    <p>Created by {{ $campaign->creator ?? 'Former staff account' }}</p>
                </article>
            @empty
                <p>No campaigns match these filters.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $campaigns->links() }}</div>
    </section>
</x-app-layout>
