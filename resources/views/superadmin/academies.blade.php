<x-app-layout title="Manage Academies">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Manage Academies</h1>
            <a href="#register-academy" class="portal-action portal-action-primary px-4 py-2 text-sm">
                <x-dashboard.icon name="add-user" />
                New Academy
            </a>
        </div>
    </x-slot>

    @if(session('success'))
        <p role="status" class="mb-5 rounded-lg border border-green-200 bg-green-100 p-4 text-sm text-green-700">
            {{ session('success') }}
        </p>
    @endif

    <div class="portal-academies">
        <section class="portal-panel academy-directory p-6" aria-labelledby="registered-academies">
            <header class="portal-toolbar mb-5">
                <h2 id="registered-academies" class="text-xl font-semibold">Registered Academies</h2>
                <span class="academy-count">{{ number_format($academies->total()) }} total</span>
            </header>
            <ul class="academy-directory-list">
                @forelse($academies as $academy)
                    <li class="academy-card">
                        <div class="flex items-start gap-3">
                            @include('superadmin.partials.academy-mark')
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <h3 class="text-base font-semibold">
                                        <a class="hover:text-blue-300 hover:underline" href="{{ route('superadmin.academies.show', $academy) }}">{{ $academy->name }}</a>
                                    </h3>
                                    @include('superadmin.partials.academy-status')
                                </div>
                                @if($academy->contact)
                                    <p class="mt-1 text-sm text-gray-400">{{ $academy->contact }}</p>
                                @endif
                                @if($academy->address)
                                    <p class="mt-1 text-sm text-gray-400">{{ $academy->address }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="academy-card-footer">
                            @include('superadmin.partials.academy-actions', ['showViewLink' => true])
                        </div>
                    </li>
                @empty
                    <li class="portal-inset col-span-full flex flex-col items-center gap-3 border px-4 py-10 text-center">
                        <span class="portal-academy-mark" aria-hidden="true"><x-dashboard.icon name="building" /></span>
                        <p class="text-sm text-gray-400">No academies have been registered.</p>
                    </li>
                @endforelse
            </ul>
            <div class="portal-module-pagination">{{ $academies->links() }}</div>
        </section>

        <section id="register-academy" class="portal-panel academy-form p-6" tabindex="-1" aria-labelledby="register-academy-heading">
            <h2 id="register-academy-heading" class="mb-5 text-xl font-semibold">Register an Academy</h2>

            @if($errors->any())
                <ul role="alert" class="mb-4 list-disc rounded-lg border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-600">
                    @foreach($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <form action="{{ route('superadmin.academies.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @include('superadmin.partials.academy-fields', ['academy' => null])

                <fieldset class="border-t border-gray-200 pt-3">
                    <legend class="pr-2 text-sm font-semibold">Principal Account</legend>
                    <div class="academy-form-grid">
                        <label class="block text-sm text-gray-300">
                            Name
                            <input class="mt-1 w-full" type="text" name="principal_name" value="{{ old('principal_name') }}" required>
                        </label>
                        <label class="block text-sm text-gray-300">
                            Email
                            <input class="mt-1 w-full" type="email" name="principal_email" value="{{ old('principal_email') }}" autocomplete="off" required>
                        </label>
                        <label class="col-span-full block text-sm text-gray-300">
                            Password
                            <input class="mt-1 w-full" type="password" name="principal_password" autocomplete="new-password" minlength="12" required>
                        </label>
                    </div>
                </fieldset>

                <button class="portal-action portal-action-primary w-full px-5 py-2 text-sm" type="submit">Register Academy</button>
            </form>
        </section>
    </div>
</x-app-layout>
