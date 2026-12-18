<x-app-layout title="Face Attendance">
    <x-slot name="header">
        <div class="portal-toolbar">
            <div>
                <h1 class="portal-heading">Face Attendance Access</h1>
                <p>Choose which Class Coordinators can run the face scanner in their assigned sections.</p>
            </div>
            <a class="portal-action portal-action-secondary px-4 py-2 text-sm" href="{{ route('hr.index') }}">HR &amp; Staff</a>
        </div>
    </x-slot>

    @if (session('success'))
        <p role="status" class="portal-inset mb-4 p-4">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert" class="portal-inset mb-4 p-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <section class="portal-panel p-5" aria-labelledby="coordinator-access">
        <h2 id="coordinator-access" class="text-lg font-semibold">Class Coordinators</h2>
        <p class="my-2 text-sm">Access is off by default. Each coordinator also needs <strong>Mark Attendance</strong> enabled on their section in Advanced Rights.</p>
        @unless ($pilotEnabled)
            <p class="portal-inset my-4 p-3 text-sm" role="status">The face pilot is off. Changes to permissions are saved, but the scanner stays unavailable until the local pilot is enabled.</p>
        @endunless

        @forelse ($coordinators as $coordinator)
            <div class="portal-inset my-3 flex flex-wrap items-center justify-between gap-4 p-4">
                <div>
                    <h3 class="font-semibold">{{ $coordinator->name }}</h3>
                    <p class="text-sm">{{ $coordinator->face_grants_count > 0 ? 'Access granted' : 'Access not granted' }}@if ($coordinator->is_active === false) · Inactive account @endif</p>
                </div>
                <div class="portal-toolbar-actions">
                    <a class="portal-action portal-action-secondary px-3 py-2 text-sm" href="{{ route('hr.staff.rights', $coordinator->id) }}">Advanced Rights</a>
                    <form method="POST" action="{{ route('hr.face-attendance.update', ['id' => $coordinator->id, 'page' => $coordinators->currentPage()]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="face_attendance" value="{{ $coordinator->face_grants_count > 0 ? 0 : 1 }}">
                        <button type="submit" class="portal-action portal-action-primary px-3 py-2 text-sm">
                            {{ $coordinator->face_grants_count > 0 ? 'Remove Face Attendance Access' : 'Grant Face Attendance Access' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <p class="portal-inset my-4 p-4">No Class Coordinators found in this academy. Create a Class Coordinator in HR &amp; Staff first.</p>
        @endforelse

        {{ $coordinators->links() }}
    </section>
</x-app-layout>
