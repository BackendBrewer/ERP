@props(['user', 'target', 'brand'])

<a {{ $attributes->class(['dashboard-brand']) }} href="{{ route($target) }}" aria-label="{{ $user->academy?->name ?? $brand }} dashboard">
    @if($user->academy?->logo)
        <img src="{{ asset('storage/'.$user->academy->logo) }}" alt="">
    @else
        <x-dashboard.icon name="graduation" />
    @endif
</a>
