<x-app-layout title="Academy Details">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Academy Details</h1>
            <a class="portal-action portal-action-secondary px-4 py-2 text-sm" href="{{ route('superadmin.academies.index') }}">← Back to Academies</a>
        </div>
    </x-slot>

    @if(session('success'))
        <p role="status" class="mb-5 rounded-lg border border-green-200 bg-green-100 p-4 text-sm text-green-700">{{ session('success') }}</p>
    @endif

    <div class="space-y-5">
        <section class="portal-panel portal-toolbar p-6" aria-labelledby="academy-name">
            <div class="flex min-w-0 items-center gap-3">
                @include('superadmin.partials.academy-mark')
                <div class="min-w-0 space-y-1">
                    <h2 id="academy-name" class="text-2xl font-semibold">{{ $academy->name }}</h2>
                    @include('superadmin.partials.academy-status')
                </div>
            </div>
            @include('superadmin.partials.academy-actions', ['showViewLink' => false])
        </section>

        <div class="academy-detail-grid">
            <div class="min-w-0 space-y-5">
                <section class="portal-panel p-6" aria-labelledby="contact-heading">
                    <h3 id="contact-heading" class="mb-4 text-lg font-semibold">Contact Details</h3>
                    <dl class="space-y-3 break-words text-sm">
                        <div class="portal-inset border p-3">
                            <dt class="text-xs font-semibold text-gray-400">Contact</dt>
                            <dd class="mt-1">{{ $academy->contact ?? 'Not set' }}</dd>
                        </div>
                        <div class="portal-inset border p-3">
                            <dt class="text-xs font-semibold text-gray-400">Address</dt>
                            <dd class="mt-1">{{ $academy->address ?? 'Not set' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="portal-panel p-6" aria-labelledby="principals-heading">
                    <h3 id="principals-heading" class="mb-3 text-lg font-semibold">Principal Accounts</h3>
                    <ul class="divide-y divide-gray-200 text-sm">
                        @forelse($academy->principals as $principal)
                            <li class="flex items-start gap-3 break-words py-3">
                                <span class="portal-academy-mark" aria-hidden="true"><x-dashboard.icon name="users" /></span>
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $principal->name }}</p>
                                    <p class="mt-0.5 text-gray-400">{{ $principal->email }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="text-gray-400">No principal account linked.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            <section class="portal-panel p-6" aria-labelledby="letterhead-heading">
                <h3 id="letterhead-heading" class="mb-4 text-lg font-semibold">Academy Letterhead</h3>
                @if($academy->letterhead)
                    <div class="grid min-h-40 place-items-center rounded-xl bg-white p-4">
                        <img class="max-h-80 max-w-full object-contain" src="{{ asset('storage/'.$academy->letterhead) }}" alt="Letterhead for {{ $academy->name }}">
                    </div>
                @else
                    <div class="portal-inset grid min-h-40 place-content-center gap-2 border p-4 text-center">
                        <span class="portal-academy-mark mx-auto" aria-hidden="true"><x-dashboard.icon name="inbox" /></span>
                        <p class="text-sm text-gray-400">No letterhead uploaded.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
