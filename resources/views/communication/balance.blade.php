<x-app-layout title="SMS balance">
    <x-slot name="header"><h1 class="portal-heading">SMS balance</h1></x-slot>
    <section class="portal-panel space-y-4 p-5">
        @if($credits !== null)
            <p><strong>{{ number_format($credits) }}</strong> SMS credits available according to the provider.</p>
        @elseif(!$configured)
            <p>Provider balance is not configured for this academy. Campaign counts do not represent available credits.</p>
        @else
            <p>The SMS provider did not return a balance. Try again later; no estimate is shown.</p>
        @endif
        <a class="underline" href="{{ route('communication.index') }}">Back to Communication</a>
    </section>
</x-app-layout>
