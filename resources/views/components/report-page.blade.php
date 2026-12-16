@props(['title', 'academy', 'printable' => true, 'portrait' => false, 'showHeader' => true, 'pdf' => false, 'pdfBrand' => null, 'preferLogo' => false])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Preview · {{ $title }} - {{ $academy->name }}</title>
    <style>
        @unless($pdf) @page { size: {{ $portrait ? 'A4 portrait' : 'A4 landscape' }}; margin: 12mm; } @endunless
        * { box-sizing: border-box; }
        body { font: 14px/1.5 Arial, sans-serif; color: #182523; margin: 0; }
        main { max-width: 1100px; margin: auto; padding: 24px; }
        h1, h2, p { margin: 0 0 8px; overflow-wrap: anywhere; }
        h1 { font-size: 24px; }
        h2 { font-size: 17px; }
        .report-header { text-align: center; border-bottom: 2px solid #264d46; padding-bottom: 14px; margin-bottom: 18px; }
        .report-academy { margin: 0 auto 3mm; }
        .report-academy td { border: 0; padding: 0 1.5mm; vertical-align: middle; }
        .report-academy-logo { width: 16mm; height: 16mm; flex: none; object-fit: {{ $preferLogo ? 'cover' : 'contain' }}; }
        @unless($pdf)
            .report-academy-logo { padding: .6mm; border: 1px solid #a4b5b2; border-radius: 50%; background: #fff; }
        @endunless
        .report-academy .report-academy-details { max-width: 135mm; text-align: center; font-size: 9pt; line-height: 1.25; }
        .report-academy-name { font-size: 13pt; font-weight: 700; line-height: 1.2; text-decoration: underline; }
        .letterhead { display: block; max-width: 100%; max-height: 20mm; margin: 0 auto 3mm; object-fit: contain; }
        .controls { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 22px; }
        .preview-toolbar { position: sticky; top: 0; z-index: 1; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; padding: 10px 12px; border-bottom: 1px solid #a4b5b2; background: #fff; }
        .preview-toolbar button { margin-inline-start: auto; border: 0; border-radius: 5px; background: #264d46; color: #fff; }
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
        @media screen {
            .result-card { content-visibility: auto; contain-intrinsic-size: auto 250px; }
        }
        @media print {
            body { font-size: 10pt; print-color-adjust: exact; }
            main { max-width: none; padding: 0; }
            .no-print { display: none !important; }
            .table-scroll { overflow: visible; }
            thead { display: table-header-group; }
            tr, .report-header { break-inside: avoid; }
            h2 { break-after: avoid; }
            .result-card { break-after: page; }
            .result-card:last-child { break-after: auto; }
        }
    </style>
    {{ $styles ?? '' }}
</head>
<body>
    <main>
        @unless($pdf)
        <div class="preview-toolbar no-print" aria-label="Print preview controls">
            <strong>Print Preview</strong>
            @if($printable)
                <button type="button" onclick="window.print()">Print / Save PDF</button>
            @endif
        </div>
        {{ $controls ?? '' }}
        @endunless
        @if($showHeader)
        <header class="report-header">
            <x-report-academy-brand :academy="$academy" :pdf="$pdf" :pdf-brand="$pdfBrand" :prefer-logo="$preferLogo" />
            <h1>{{ $title }}</h1>
            {{ $details ?? '' }}
        </header>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
