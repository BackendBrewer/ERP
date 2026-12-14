<x-app-layout title="Edit Academy">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Edit Academy</h1>
            <a class="portal-action portal-action-secondary px-4 py-2 text-sm" href="{{ route('superadmin.academies.show', $academy) }}">← Back to Academy</a>
        </div>
    </x-slot>

    <section class="portal-panel academy-form max-w-3xl p-6" aria-labelledby="academy-name">
        <div class="mb-5 flex items-center gap-3 border-b border-gray-200 pb-5">
            @include('superadmin.partials.academy-mark')
            <div class="min-w-0 space-y-1">
                <h2 id="academy-name" class="text-xl font-semibold">{{ $academy->name }}</h2>
                @include('superadmin.partials.academy-status')
            </div>
        </div>

        @if($errors->any())
            <ul role="alert" class="mb-4 list-disc rounded-lg border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-600">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('superadmin.academies.update', $academy) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')
            @include('superadmin.partials.academy-fields')

            <div class="flex flex-wrap justify-end gap-2 border-t border-gray-200 pt-4">
                <a class="portal-action portal-action-secondary px-4 py-2 text-sm" href="{{ route('superadmin.academies.show', $academy) }}">Cancel</a>
                <button class="portal-action portal-action-primary px-5 py-2 text-sm" type="submit">Save Academy</button>
            </div>
        </form>
    </section>
</x-app-layout>
