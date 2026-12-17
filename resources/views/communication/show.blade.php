<x-app-layout :title="$entry->title">
    <x-slot name="header"><h1 class="portal-heading">{{ $entry->title }}</h1></x-slot>
    @include('communication.feedback')
    @php($labels = ['queued'=>'Queued', 'sending'=>'Sending', 'accepted'=>'Accepted by gateway', 'delivered'=>'Delivered', 'undelivered'=>'Undelivered', 'rejected'=>'Rejected', 'skipped'=>'Skipped', 'unknown'=>'Unknown outcome', 'published'=>'Published', 'read'=>'Read'])
    <section class="portal-panel mb-4 p-5">
        <a class="underline" href="{{ route('communication.history') }}">Back to history</a>
        <p class="my-3">Created by {{ $entry->creator ?? 'Former staff account' }} · {{ $entry->created_at }} · {{ ucfirst($entry->audience) }}</p>
        @if($entry->channel === 'sms')<p class="mb-3">Gateway acceptance is not handset delivery. Check any unknown or stuck send with the gateway before sending again.</p>@endif
        <ul class="mb-4 flex flex-wrap gap-3">
            <li><a class="underline" href="{{ route('communication.show', $entry->id) }}">All</a></li>
            @foreach($totals as $status => $total)
                <li><a class="underline" href="{{ route('communication.show', [$entry->id, 'status' => $status]) }}">{{ $labels[$status] }}: {{ $total }}</a></li>
            @endforeach
        </ul>
        <div class="space-y-3">
            @forelse($recipients as $recipient)
                <article class="portal-inset break-words p-3">
                    <p class="font-semibold">{{ ucfirst($recipient->source_kind) }} record #{{ $recipient->source_id }} @if($recipient->last_four)· Number ending {{ $recipient->last_four }}@endif</p>
                    <p>{{ $labels[$recipient->status] }} · {{ $recipient->attempts }} attempt(s)
                        @if($recipient->read_at) · Read {{ $recipient->read_at }} @endif
                    </p>
                    <div class="mt-2 flex flex-wrap gap-3">
                        <a class="underline" href="{{ route('communication.show', [$entry->id, 'audit' => $recipient->id, 'status' => request('status')]) }}#audit">View audit</a>
                        @can('send communication sms')
                            @if($entry->channel === 'sms' && in_array($recipient->status, ['queued','rejected'], true) && $recipient->attempts < 3)
                                <form method="POST" action="{{ route('communication.retry', [$entry->id, $recipient->id]) }}">@csrf
                                    <button class="underline" type="submit">{{ $recipient->status === 'queued' ? 'Queue again' : 'Retry rejected' }}</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </article>
            @empty
                <p>No recipients match this status.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $recipients->links() }}</div>
    </section>
    @if($audit)
        <section class="portal-panel p-5" id="audit"><h2 class="mb-3 text-lg font-semibold">Recipient audit</h2>
            <ol class="space-y-2">
                @foreach($audit as $event)
                    <li>{{ $event->created_at }} · {{ $labels[$event->status] }} @if($event->actor)· {{ $event->actor }}@endif @if($event->detail)· {{ $event->detail }}@endif</li>
                @endforeach
            </ol>
        </section>
    @endif
</x-app-layout>
