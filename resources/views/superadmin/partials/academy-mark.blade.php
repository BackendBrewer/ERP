<span class="portal-academy-mark portal-academy-logo" aria-hidden="true">
    @if($academy->logo)
        <img src="{{ asset('storage/'.$academy->logo) }}" alt="">
    @else
        <x-dashboard.icon name="building" />
    @endif
</span>
