<x-app-layout title="Preview fee reminders">
    <x-slot name="header"><h1 class="portal-heading">Preview fee reminders</h1></x-slot>
    @if($errors->any())
        <ul class="portal-panel mb-4 space-y-1 p-4 text-red-300" role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <section class="portal-panel p-5">
        <p class="mb-3">No SMS has been sent. This approval preview expires after 15 minutes. Only overdue balances with a valid number can be queued.</p>
        <ul class="space-y-3">
            @foreach($rows as $row)
                <li class="portal-inset p-3">
                    <b>{{ $row['student'] }} ({{ $row['number'] }})</b>
                    @if($row['eligible'])
                        <p>Number ending in {{ substr($row['recipient'], -4) }}: {{ $row['message'] }}</p>
                    @else
                        <p>Will not send: {{ $row['reason'] }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <form class="mt-4 flex flex-wrap items-center gap-4" method="POST" action="{{ route('fees.reminders.send') }}">
            @csrf
            <input type="hidden" name="preview" value="{{ $token }}">
            @if($rows->contains('eligible', true))
                <button type="submit" class="portal-action portal-action-primary px-3 py-2">Confirm and queue {{ $rows->where('eligible', true)->count() }} reminder(s)</button>
            @endif
            <a class="underline" href="{{ route('fees.index', ['overdue' => 1]) }}#cashier">Back to overdue bills</a>
        </form>
    </section>
</x-app-layout>
