@props(['title', 'academy'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ $academy->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font: 14px/1.5 Arial, sans-serif; color: #182523; margin: 0; }
        main { max-width: 1100px; margin: auto; padding: 24px; }
        h1, h2, p { margin: 0 0 8px; overflow-wrap: anywhere; }
        h1 { font-size: 24px; }
        h2 { font-size: 17px; }
        .report-header { text-align: center; border-bottom: 2px solid #264d46; padding-bottom: 14px; margin-bottom: 18px; }
        .letterhead { display: block; max-width: 100%; max-height: 32mm; margin: 0 auto 12px; object-fit: contain; }
        .logo { height: 48px; max-width: 90px; object-fit: contain; }
        .controls { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 22px; }
        select, input, button { font: inherit; padding: 6px 9px; }
        button { cursor: pointer; }
        .meta { color: #395350; }
        .report-section { margin-bottom: 20px; }
        .table-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #a4b5b2; padding: 7px 9px; text-align: left; overflow-wrap: anywhere; }
        th { background: #e8efee; }
        th:first-child { width: 15%; }
        .numeric { text-align: right; font-variant-numeric: tabular-nums; }
        @media print {
            body { font-size: 10pt; print-color-adjust: exact; }
            main { max-width: none; padding: 0; }
            .no-print { display: none !important; }
            .table-scroll { overflow: visible; }
            thead { display: table-header-group; }
            tr, .report-header { break-inside: avoid; }
            h2 { break-after: avoid; }
        }
    </style>
</head>
<body>
    <main>
        {{ $controls ?? '' }}
        <header class="report-header">
            @if($academy->letterhead)
                <img class="letterhead" src="{{ asset('storage/'.$academy->letterhead) }}" alt="{{ $academy->name }} letterhead">
            @else
                @if($academy->logo)
                    <img class="logo" src="{{ asset('storage/'.$academy->logo) }}" alt="">
                @endif
                <p><strong>{{ $academy->name }}</strong></p>
                @if($academy->address || $academy->contact)
                    <p class="meta">{{ implode(' | ', array_filter([$academy->address, $academy->contact])) }}</p>
                @endif
            @endif
            <h1>{{ $title }}</h1>
            {{ $details ?? '' }}
        </header>
        {{ $slot }}
    </main>
</body>
</html>
