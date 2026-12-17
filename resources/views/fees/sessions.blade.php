<x-app-layout title="Academic Sessions">
    <x-slot name="header"><h1 class="portal-heading">Academic Sessions</h1></x-slot>

    @if(session('success')) <p class="portal-panel mb-4 p-4" role="status">{{ session('success') }}</p> @endif
    @if($errors->any())
        <ul class="portal-panel mb-4 space-y-1 p-4 text-red-300" role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <section class="portal-panel mb-5 p-5">
        <h2 class="text-lg font-semibold">Open a session</h2>
        <p class="mb-4 mt-2 text-sm">Open when the new session is ready to start. This closes the previous session's roster, enrolls active students in their current classes and preserves their historical placements and bills.</p>
        <form method="POST" action="{{ route('academic-sessions.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <label>Session name <input class="mt-1 block w-full" name="name" value="{{ old('name') }}" maxlength="80" placeholder="2027–28" required></label>
            <label>Starts on <input class="mt-1 block w-full" type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
            <label>Ends on <input class="mt-1 block w-full" type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
            <button class="portal-action portal-action-primary justify-self-start px-4 py-2" type="submit">Open session</button>
        </form>
    </section>
    <section class="portal-panel p-5">
        <h2 class="mb-3 text-lg font-semibold">Session history</h2>
        <ul class="divide-y divide-white/10">
            @forelse($sessions as $session)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <b>{{ $session->name }}</b><span>{{ $session->starts_on }} to {{ $session->ends_on }}</span>
                    <span>{{ $session->active_slot ? 'Active' : 'Closed' }}</span>
                </li>
            @empty
                <li class="py-3">No academic session has been opened.</li>
            @endforelse
        </ul>
        {{ $sessions->links() }}
    </section>
</x-app-layout>
