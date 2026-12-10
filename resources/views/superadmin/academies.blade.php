<x-app-layout title="Manage Academies">
    <x-slot name="header">
        <h1 class="portal-heading">Manage Academies</h1>
    </x-slot>

    @if(session('success'))
        <p role="status" class="mb-5 rounded-lg border border-green-200 bg-green-100 p-4 text-sm text-green-700">
            {{ session('success') }}
        </p>
    @endif

    <div class="portal-academies">
        <section class="portal-panel p-6" aria-labelledby="registered-academies">
            <header class="portal-toolbar mb-4">
                <h2 id="registered-academies" class="text-lg font-bold">Registered Academies</h2>
                <span class="text-sm text-gray-400">{{ number_format($academies->total()) }} total</span>
            </header>
            <ul>
                @forelse($academies as $academy)
                    <li class="portal-academy-row">
                        <span class="portal-academy-mark" aria-hidden="true">
                            @if($academy->logo)
                                <img src="{{ asset('storage/'.$academy->logo) }}" alt="">
                            @else
                                <x-dashboard.icon name="building" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $academy->name }}</p>
                            @if($academy->contact || $academy->address)
                                <p class="text-sm text-gray-400">{{ implode(' · ', array_filter([$academy->contact, $academy->address])) }}</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-400">No academies have been registered.</li>
                @endforelse
            </ul>
            <div class="portal-module-pagination">{{ $academies->links() }}</div>
        </section>

        <section class="portal-panel p-6" aria-labelledby="register-academy">
            <h2 id="register-academy" class="mb-4 text-lg font-bold">Register an Academy</h2>

            @if($errors->any())
                <ul role="alert" class="mb-4 list-disc rounded-lg border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-600">
                    @foreach($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <form action="{{ route('superadmin.academies.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="block text-sm text-gray-300">
                        Academy name
                        <input class="mt-1 w-full" type="text" name="academy_name" value="{{ old('academy_name') }}" required>
                    </label>
                    <label class="block text-sm text-gray-300">
                        Contact
                        <input class="mt-1 w-full" type="text" name="contact" value="{{ old('contact') }}">
                    </label>
                    <label class="block text-sm text-gray-300 sm:col-span-2">
                        Address
                        <input class="mt-1 w-full" type="text" name="address" value="{{ old('address') }}">
                    </label>
                    <label class="block min-w-0 text-sm text-gray-300 sm:col-span-2">
                        Academy logo
                        <input class="mt-1 w-full" type="file" name="logo" accept="image/*">
                    </label>
                </div>

                <fieldset class="border-t border-gray-200 pt-3">
                    <legend class="pr-2 font-semibold">Principal Account</legend>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="block text-sm text-gray-300">
                            Name
                            <input class="mt-1 w-full" type="text" name="principal_name" value="{{ old('principal_name') }}" required>
                        </label>
                        <label class="block text-sm text-gray-300">
                            Email
                            <input class="mt-1 w-full" type="email" name="principal_email" value="{{ old('principal_email') }}" autocomplete="off" required>
                        </label>
                        <label class="block text-sm text-gray-300 sm:col-span-2">
                            Password
                            <input class="mt-1 w-full" type="password" name="principal_password" autocomplete="new-password" minlength="8" required>
                        </label>
                    </div>
                </fieldset>

                <button class="portal-action portal-action-primary px-5 py-2" type="submit">Register Academy</button>
            </form>
        </section>
    </div>
</x-app-layout>
