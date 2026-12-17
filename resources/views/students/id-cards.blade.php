<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Student ID cards | {{ $academy->name }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('msz-mark.svg') }}">
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #142a31; background: #f5f6f2; font: 15px/1.45 system-ui, 'Segoe UI', sans-serif; }
        h1, h2, p, dl, dd { margin: 0; }
        :focus-visible { outline: 3px solid #0f766e; outline-offset: 3px; }
        .wrap { width: min(100% - 2rem, 57rem); margin-inline: auto; }
        .toolbar { padding: 1.3rem 0 1rem; border-bottom: 1px solid #d8e4de; background: #fff; }
        .toolbar-top { display: flex; align-items: end; justify-content: space-between; flex-wrap: wrap; gap: .65rem 1.2rem; }
        .eyebrow { color: #0a6157; font-size: .74rem; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        h1 { font-size: clamp(1.7rem, 4vw, 2.45rem); letter-spacing: -.04em; }
        .back { color: #0a6157; font-weight: 650; }
        .actions { display: flex; gap: .7rem; flex-wrap: wrap; align-items: end; margin-top: .95rem; }
        .actions form { display: flex; gap: .6rem; align-items: end; flex-wrap: wrap; min-width: 0; }
        .actions label { display: grid; min-width: 0; gap: .28rem; color: #304946; font-size: .86rem; font-weight: 680; }
        .actions select, .actions button, .action-link { min-height: 2.7rem; padding: .45rem .7rem; font: inherit; border: 1px solid #a9beb6; border-radius: .5rem; }
        .actions select { max-width: min(36rem, calc(100vw - 2rem)); background: #fff; }
        .actions button { cursor: pointer; background: #fff; color: #193f39; font-weight: 650; }
        .actions button.primary { background: #0b665c; color: white; border-color: #0b665c; }
        .actions button:disabled { opacity: .65; cursor: wait; }
        .print-note { margin-top: .8rem; color: #415c56; font-size: .85rem; }
        .errors { margin-bottom: 0; color: #9b2340; }
        main { padding-block: 1.35rem 2.5rem; }
        .empty { padding: 2rem 1rem; border: 1px dashed #b4c6be; border-radius: .75rem; color: #415c56; text-align: center; }
        .sheet { display: grid; grid-template-columns: repeat(2, 85.6mm); justify-content: center; gap: 4mm; margin: 0 auto 4mm; }
        .sheet.single { grid-template-columns: 85.6mm; }
        .card {
            width: 85.6mm; height: 54mm; min-width: 0; display: grid; grid-template-columns: 26.5mm minmax(0, 1fr);
            overflow: hidden; border: .2mm solid #bfc6cc; border-radius: 2.4mm; background: #fffdf8; color: #15283c;
            box-shadow: 0 6px 18px #172e4424;
            break-inside: avoid; page-break-inside: avoid;
        }
        .card-rail {
            position: relative; isolation: isolate; overflow: hidden; display: grid;
            grid-template-rows: auto auto auto; place-content: center; justify-items: center; gap: 1.15mm;
            background-color: #112a44; color: #fff; border-right: .65mm solid #d9ad60;
        }
        .card-rail::before {
            content: ''; position: absolute; z-index: -1; inset: 0; pointer-events: none;
            background: repeating-linear-gradient(137deg, transparent 0 3.6mm, #fff2 3.6mm 3.8mm, transparent 3.8mm 6mm);
            mask-image: linear-gradient(#000, transparent 48%, transparent 65%, #000);
        }
        .card-type {
            display: inline-flex; align-items: center; gap: 1mm; color: #ffe0a4;
            font-size: 6.5pt; font-weight: 800; letter-spacing: .105em; text-transform: uppercase; white-space: nowrap;
        }
        .card-type::before { content: ''; background: #efc575; width: 1.2mm; height: 1.2mm; transform: rotate(45deg); }
        .image-frame { position: relative; isolation: isolate; display: grid; place-items: center; flex: none; overflow: hidden; }
        .image-frame img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; background: #edf1f4; }
        .portrait {
            width: 17mm; height: 20mm; border: .45mm solid #e7bc71; border-radius: 1.35mm;
            color: #263f58; background: #e8eef4; font-size: 14pt; font-weight: 800;
        }
         .qr-link { display: grid; gap: .25mm; justify-items: center; color: #ffe0a4; text-decoration: none; }
        .qr-link img { display: block; width: 20.5mm; height: 20.5mm; background: white; }
        .qr-label { font-size: 5.3pt; line-height: 1.03; font-weight: 700; letter-spacing: .055em; text-transform: uppercase; white-space: nowrap; }
        .card-body { display: grid; grid-template-rows: 11mm minmax(0, 1fr) 15.75mm; padding: 3.4mm 3.8mm 2.8mm; min-width: 0; }
        .card-brand { display: flex; gap: 1.8mm; align-items: flex-start; min-width: 0; border-bottom: .25mm solid #e3d5ba; }
        .logo {
            width: 8.2mm; height: 8.2mm; border: .2mm solid #e1d7c3; border-radius: 50%;
            color: #142e46; background: #f2e9d7; font-size: 8pt; font-weight: 850;
        }
        .logo img { padding: .65mm; object-fit: contain; background: #fff; }
        .brand-text { align-self: start; min-width: 0; padding-top: .45mm; }
        .brand-name { font-size: 9pt; font-weight: 800; line-height: 1.12; overflow-wrap: anywhere; }
        .brand-name.long { font-size: 7.8pt; }
        .brand-name, .student-name, .card-info dd { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
        .card-main { align-self: center; min-width: 0; }
        .field-label, .card-info dt { color: #465b6f; font-size: 6pt; font-weight: 800; letter-spacing: .075em; text-transform: uppercase; }
        .student-name { margin-top: .45mm; font-size: 13pt; line-height: 1.05; font-weight: 850; letter-spacing: -.035em; overflow-wrap: anywhere; }
        .student-name.long { font-size: 10.2pt; letter-spacing: -.02em; }
        .card-info {
            align-self: end; min-width: 0; display: grid; grid-template-columns: minmax(12mm, .83fr) minmax(0, 1.3fr);
            padding-top: 1.05mm; border-top: .25mm solid #e3d5ba; gap: .75mm 1.5mm;
        }
         .card-info div { min-width: 0; }
        .card-info div:nth-child(even) { border-left: .2mm solid #e3d5ba; padding-left: 2mm; }
        .card-info dd { font-size: 7.2pt; font-weight: 750; line-height: 1.12; overflow-wrap: anywhere; }
        .roll-number { font-variant-numeric: tabular-nums; }
        @media screen and (max-width: 730px) {
            .sheet, .sheet.single { grid-template-columns: min(100%, 85.6mm); }
            .card { width: 100%; }
        }
        @media screen and (max-width: 365px) {
            .card { grid-template-columns: 23mm minmax(0, 1fr); }
            .portrait { width: 17mm; }
            .card-body { padding-inline: 2.65mm; }
        }
        @media print {
            html, body { margin: 0; background: white; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar, .empty { display: none !important; }
            .wrap { width: 100%; padding: 0; }
            .sheet, .sheet.single { justify-content: start; margin: 0; break-inside: avoid; }
            .sheet:not(:last-child) { break-after: page; }
            .card { box-shadow: none; }
        }
    </style>
</head>
<body>
    <header class="toolbar">
        <div class="wrap">
            <div class="toolbar-top">
                <div><p class="eyebrow">Student records</p><h1>Student ID cards</h1></div>
                <a class="back" href="{{ $student === null ? route('students.index') : route('students.show', $student) }}">{{ $student === null ? 'Back to students' : 'Back to student profile' }}</a>
            </div>
            <div class="actions">
                @if($student === null)
                    <form method="GET" action="{{ route('students.id-cards') }}">
                        <label>Class / section
                            <select name="section_id" required>
                                <option value="">Choose a section</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}" @selected((string) ($input['section_id'] ?? '') === (string) $section->id)>{{ $section->academicClass?->name }} / {{ $section->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit">Preview cards</button>
                    </form>
                @endif
                @if($cards->isNotEmpty())
                    <button type="button" class="primary" id="print-cards">Print / Save PDF</button>
                @endif
            </div>
            @if($errors->any())<ul class="errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            @if($cards->isNotEmpty())
                <p class="print-note">{{ $cards->count() }} {{ \Illuminate\Support\Str::plural('card', $cards->count()) }} &middot; 85.6 × 54 mm. Print on A4 at 100% (Actual size), with browser headers and footers off.</p>
                @if(in_array(parse_url(config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1', '[::1]'], true))
                    <p class="print-note">QRs currently point to this computer only. Set APP_URL to an ERP address phones can reach before printing cards for distribution.</p>
                @endif
            @endif
        </div>
    </header>

    <main class="wrap" aria-label="Student ID card preview">
        @php
            $initials = static fn (string $name) => collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))
                ->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'ID';
            $academyInitials = $initials($academy->name);
        @endphp
        @forelse($cards->chunk(8) as $sheet)
            <div @class(['sheet', 'single' => $cards->count() === 1])>
                @foreach($sheet as $card)
                    <article class="card" aria-labelledby="card-name-{{ $card->id }}">
                        <div class="card-rail">
                            <p class="card-type">Student ID</p>
                            <span class="image-frame portrait" aria-hidden="true">
                                {{ $initials($card->name) }}
                                @if($card->photo)
                                    <img src="{{ route('photos.students', $card->id) }}" alt="" onerror="this.hidden=true">
                                @endif
                            </span>
                            <a class="qr-link" href="{{ $codes[$card->id]['url'] }}" aria-label="Verify the student ID for {{ $card->name }}" rel="noreferrer">
                                <img src="{{ $codes[$card->id]['image'] }}" alt="">
                                <span class="qr-label">Scan to verify</span>
                            </a>
                        </div>
                        <div class="card-body">
                            <header class="card-brand">
                                <span class="image-frame logo" aria-hidden="true">
                                    {{ $academyInitials }}
                                    @if($academy->logo)
                                        <img src="{{ asset('storage/'.$academy->logo) }}" alt="" onerror="this.hidden=true">
                                    @endif
                                </span>
                                <div class="brand-text">
                                    <p @class(['brand-name', 'long' => mb_strlen($academy->name) > 30]) title="{{ $academy->name }}">{{ $academy->name }}</p>
                                </div>
                            </header>
                            <div class="card-main">
                                <p class="field-label">Student name</p>
                                <h2 @class(['student-name', 'long' => mb_strlen($card->name) > 24]) id="card-name-{{ $card->id }}" title="{{ $card->name }}">{{ $card->name }}</h2>
                            </div>
                            <dl class="card-info">
                                <div><dt>Roll no.</dt><dd class="roll-number">{{ $card->roll_number }}</dd></div>
                                <div><dt>Class / section</dt><dd>{{ $card->academicClass?->name ?? 'Unassigned' }}{{ $card->section ? ' / '.$card->section->name : '' }}</dd></div>
                                <div><dt>Admitted</dt><dd>{{ $card->admission_date ?: 'Not on file' }}</dd></div>
                                <div><dt>Subject group</dt><dd>{{ $card->subjectGroup?->name ?? 'Unassigned' }}</dd></div>
                            </dl>
                        </div>
                    </article>
                @endforeach
            </div>
        @empty
            <p class="empty">{{ isset($input['section_id']) ? 'No active students in this section.' : 'Choose a class and section to preview printable ID cards.' }}</p>
        @endforelse
    </main>
    <script>
        document.getElementById('print-cards')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const label = button.textContent;
            button.disabled = true;
            button.textContent = 'Preparing cards…';
            const images = [...document.querySelectorAll('.card img')];
            let timer;
            try {
                await Promise.race([
                    Promise.allSettled(images.map((image) => image.decode())),
                    new Promise((resolve) => { timer = setTimeout(resolve, 5000); }),
                ]);
                images.filter((image) => !image.complete || !image.naturalWidth).forEach((image) => { image.hidden = true; });
                window.print();
            } finally {
                clearTimeout(timer);
                button.disabled = false;
                button.textContent = label;
            }
        });
    </script>
</body>
</html>
