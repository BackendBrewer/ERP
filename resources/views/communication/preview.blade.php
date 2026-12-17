<x-app-layout title="Preview communication">
    <x-slot name="header"><h1 class="portal-heading">Confirm {{ $draft['channel'] === 'sms' ? 'SMS campaign' : 'staff notice' }}</h1></x-slot>
    @include('communication.feedback')
    <section class="portal-panel p-5">
        <h2 class="text-lg font-semibold">{{ $draft['title'] }}</h2>
        <p class="my-3">{{ count($recipients) }} recipient(s) · {{ $skipped }} duplicate or invalid contact(s) excluded. Nothing has been sent or published.</p>
        <ul class="space-y-3">
            @foreach($recipients as $recipient)
                <li class="portal-inset break-words p-3">
                    <p class="font-semibold">{{ $recipient['name'] }} @if($recipient['contact'])(number ending {{ substr($recipient['contact'], -4) }})@endif</p>
                    <p class="whitespace-pre-wrap">{{ $recipient['message'] }}</p>
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('communication.confirm') }}" class="mt-4 flex flex-wrap items-center gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($draft['channel'] === 'sms' && !$gatewayReady)
                <p class="text-sm" role="status">SMS gateway is not configured. You can preview the campaign, but cannot send it yet.</p>
            @elseif($recipients !== [])
                <button type="submit" class="portal-action portal-action-primary px-4 py-2">{{ $draft['channel'] === 'sms' ? 'Confirm and queue SMS' : 'Confirm and publish notice' }}</button>
            @endif
            <a class="underline" href="{{ route('communication.index') }}#compose">Cancel / edit</a>
        </form>
    </section>
</x-app-layout>
