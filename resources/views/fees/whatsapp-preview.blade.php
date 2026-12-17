<x-app-layout title="WhatsApp fee drafts">
    <x-slot name="header"><h1 class="portal-heading">WhatsApp fee drafts</h1></x-slot>
    <section class="portal-panel p-5">
        <p class="mb-4">Nothing has been sent. Open each draft in your own WhatsApp, verify the recipient, then press Send yourself. The ERP does not track delivery, and these links expire in 15 minutes.</p>
        <ul class="space-y-3">
            @foreach($rows as $row)
                <li class="portal-inset space-y-2 break-words p-3">
                    <h2 class="font-semibold">{{ $row['student'] }} ({{ $row['number'] }})</h2>
                    @if($row['open_url'])
                        <p>Number ending in {{ substr($row['recipient'], -4) }}</p>
                        <p>{{ $row['draft'] }}</p>
                        <a class="portal-action portal-action-secondary inline-flex px-3 py-2" href="{{ $row['open_url'] }}" target="_blank" rel="noopener noreferrer">Open in WhatsApp</a>
                    @else
                        <p>No draft link: {{ $row['reason'] }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <a class="mt-4 inline-block underline" href="{{ route('fees.index', ['overdue' => 1]) }}#cashier">Back to overdue bills</a>
    </section>
</x-app-layout>
