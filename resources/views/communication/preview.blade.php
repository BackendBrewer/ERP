<x-app-layout title="Preview communication">
    <x-slot name="header"><h1 class="portal-heading">Review {{ $draft['channel'] === 'sms' ? 'SMS' : 'staff notice' }}</h1></x-slot>
    @include('communication.feedback')
    <section class="portal-panel p-5">
        <p class="text-sm">{{ $draft['title'] }}</p>
        <p class="my-3">{{ count($recipients) }} recipient(s) · {{ $skipped }} duplicate or invalid contact(s) excluded. Nothing has been sent or published.</p>
        @if($segments !== null)<p class="mb-3">Estimated SMS parts: {{ $segments }}.</p>@endif
        @if($missing > 0)<p class="my-3">{{ $missing }} sheet ID(s) did not match eligible active students in this academy.</p>@endif
        <ul class="space-y-3">
            @foreach(array_slice($recipients, 0, count($recipients) > 3 ? 1 : 3) as $recipient)
                <li class="portal-inset break-words p-3">
                    <p class="font-semibold">{{ $recipient['name'] }} @if($recipient['contact'])(number ending {{ substr($recipient['contact'], -4) }})@endif</p>
                    <p class="whitespace-pre-wrap">{{ $recipient['message'] }}</p>
                </li>
            @endforeach
        </ul>
        @if(count($recipients) > 3)
            <details class="mt-3">
                <summary class="cursor-pointer underline">See the other {{ count($recipients) - 1 }} recipients</summary>
                <ul class="mt-2 space-y-2">
                    @foreach(array_slice($recipients, 1) as $recipient)
                        <li class="portal-inset break-words p-3">
                            <p class="font-semibold">{{ $recipient['name'] }} @if($recipient['contact'])(number ending {{ substr($recipient['contact'], -4) }})@endif</p>
                            <p class="whitespace-pre-wrap">{{ $recipient['message'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
        <form method="POST" action="{{ route('communication.confirm') }}" class="mt-4 flex flex-wrap items-center gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($draft['channel'] === 'sms' && !$gatewayReady)
                <p class="text-sm" role="status">SMS gateway is not configured. Sending is not available yet.</p>
            @elseif($recipients !== [])
                <button type="submit" class="portal-action portal-action-primary px-4 py-2">{{ $draft['channel'] === 'sms' ? 'Send SMS' : 'Confirm and publish notice' }}</button>
            @endif
            <a class="underline" href="{{ route('communication.index', ['edit' => 1]) }}#compose">Back to edit</a>
        </form>
    </section>
</x-app-layout>
