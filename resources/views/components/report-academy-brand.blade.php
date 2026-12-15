@props(['academy', 'pdf' => false, 'pdfBrand' => null, 'preferLogo' => false])

@if($pdf ? $pdfBrand === 'academy-letterhead' : (!$preferLogo && $academy->letterhead))
    <div style="text-align: center">
        <img class="letterhead" src="{{ $pdf ? 'var:academy-letterhead' : asset('storage/'.$academy->letterhead) }}" alt="{{ $academy->name }} letterhead">
    </div>
@else
    @php
        $logoPath = $academy->logo ?: ($preferLogo ? $academy->letterhead : null);
        $logo = $pdf ? ($pdfBrand === 'academy-logo' ? 'var:academy-logo' : null) : ($logoPath ? asset('storage/'.$logoPath) : null);
    @endphp
    <table class="report-academy" align="center" style="width: 110mm; max-width: 100%; margin: 0 auto 3mm">
        <tr>
            @if($logo)
                <td class="report-academy-logo-cell" style="width: 18mm">
                    <img class="report-academy-logo" src="{{ $logo }}" alt="{{ $academy->name }} logo">
                </td>
            @endif
            <td class="report-academy-details" style="width: {{ $logo ? '92mm' : '110mm' }}">
                <strong class="report-academy-name">{{ $academy->name }}</strong>
                @if(filled($academy->address))<br>{{ $academy->address }}@endif
                @if(filled($academy->contact))<br>{{ $academy->contact }}@endif
            </td>
        </tr>
    </table>
@endif
