<x-app-layout title="WhatsApp sandbox">
    <x-slot name="header"><h1 class="portal-heading">WhatsApp sandbox</h1></x-slot>
    <section class="portal-panel space-y-4 p-5">
        <p>Local simulator only. No WhatsApp login, real contact, or network request is used.</p>
        <div class="portal-inset space-y-2 p-3">
            <p><strong>Recipient:</strong> Demo guardian (no phone number)</p>
            <p>{{ $message }}</p>
        </div>
        <form method="POST" action="{{ route('communication.whatsapp.sandbox.run') }}" class="space-y-3">
            @csrf
            <label class="block">Test outcome
                <select name="scenario" class="mt-1 block">
                    <option value="accepted">Provider accepted</option>
                    <option value="rejected">Provider rejected</option>
                    <option value="unknown">Timeout / unknown</option>
                </select>
            </label>
            @error('scenario')<p role="alert">{{ $message }}</p>@enderror
            <button class="portal-action portal-action-primary px-4 py-2" type="submit">Simulate sending</button>
        </form>
        @if($result)
            <p class="portal-inset p-3" role="status">{{ $result }} No message was sent.</p>
        @endif
        <a class="inline-block underline" href="{{ route('communication.index') }}">Back to Communication</a>
    </section>
</x-app-layout>
