@props(['content'])

<x-dashboard.card>
    <h2>{{ $content[0] }}</h2>
    @if($content[1])
        <ul class="dashboard-rows">
            @foreach($content[1] as [$primary, $secondary])
                <li><span>{{ $primary }}</span>@if(filled($secondary)) <small>{{ $secondary }}</small>@endif</li>
            @endforeach
        </ul>
    @else
        <p>{{ $content[2] }}</p>
    @endif
</x-dashboard.card>
