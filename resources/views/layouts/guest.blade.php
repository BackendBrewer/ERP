@props(['title' => 'Account access', 'description' => null])

<x-portal-entry :title="$title" centered>
    <x-slot:action>
        <a class="entry-text-link entry-header-action" href="{{ url('/') }}">Back to home <span aria-hidden="true">↗</span></a>
    </x-slot:action>

    <section class="entry-auth-card entry-auth-single" aria-labelledby="account-heading">
        <p class="entry-eyebrow"><span aria-hidden="true"></span> Academy portal</p>
        <h1 id="account-heading">{{ $title }}</h1>
        @if($description)<p class="entry-auth-intro">{{ $description }}</p>@endif
        {{ $slot }}
    </section>
</x-portal-entry>
