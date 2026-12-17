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
            width: 85.6mm; height: 54mm; min-width: 0; display: grid; grid-template-rows: 12mm minmax(0, 1fr) 6mm;
            overflow: hidden; border: .25mm solid #6c9589; border-radius: 2.5mm; background: #fff;
            box-shadow: 0 3px 10px #143f3518;
            break-inside: avoid; page-break-inside: avoid;
        }
        .card-brand { display: flex; gap: 2.2mm; align-items: center; padding: 1.7mm 3mm; background: #163b39; color: #fff; }
        .brand-text { min-width: 0; }
        .brand-name { font-size: 8.2pt; font-weight: 750; line-height: 1.05; overflow-wrap: anywhere; }
        .brand-name, .student-name { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
        .card-type { margin-top: .55mm; color: #bbede0; font-size: 5.8pt; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .image-frame { position: relative; isolation: isolate; display: grid; place-items: center; flex: none; overflow: hidden; }
        .logo { width: 8mm; height: 8mm; border-radius: 1.3mm; color: #163b39; background: #e2f4eb; font-size: 8pt; font-weight: 800; }
        .image-frame img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; background: #ecf5ef; }
        .logo img { padding: .25mm; object-fit: contain; background: #fff; }
        .card-main { display: grid; grid-template-columns: 18mm minmax(0, 1fr); align-items: center; gap: 3mm; padding: 1.8mm 3.2mm; }
        .portrait { width: 18mm; height: 23mm; border: .2mm solid #b7d1c4; border-radius: 1.6mm; color: #21594c; background: #e8f4ed; font-size: 12pt; font-weight: 750; }
        .student-name { font-size: 11pt; line-height: 1.05; font-weight: 780; letter-spacing: -.02em; overflow-wrap: anywhere; }
        .student-name.long { font-size: 9.2pt; }
        .card-info { display: grid; grid-template-columns: minmax(14mm, .75fr) minmax(0, 1.3fr); gap: 1.6mm; padding-top: 1.25mm; border-top: .2mm solid #cbded6; margin-top: 1.3mm; }
        .card-info dt { color: #376157; font-size: 5.9pt; font-weight: 750; letter-spacing: .045em; text-transform: uppercase; }
        .card-info dd { font-size: 7.5pt; font-weight: 700; line-height: 1.1; overflow-wrap: anywhere; }
        .card-info dd span { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .card-footer { display: flex; justify-content: space-between; align-items: center; padding: .45mm 3mm; font-size: 6pt; font-weight: 650; letter-spacing: .06em; color: #164b40; border-top: .2mm solid #ccdfd6; background: #e8f4ed; }
        @media screen and (max-width: 730px) {
            .sheet, .sheet.single { grid-template-columns: min(100%, 85.6mm); }
            .card { width: 100%; }
        }
        @media screen and (max-width: 365px) {
            .card-main { gap: 2mm; padding-inline: 2.2mm; grid-template-columns: 16mm minmax(0, 1fr); }
            .portrait { width: 16mm; }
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
                        <header class="card-brand">
                            <span class="image-frame logo" aria-hidden="true">
                                {{ $academyInitials }}
                                @if($academy->logo)
                                    <img src="{{ asset('storage/'.$academy->logo) }}" alt="" onerror="this.hidden=true">
                                @endif
                            </span>
                            <div class="brand-text">
                                <p class="brand-name" title="{{ $academy->name }}">{{ $academy->name }}</p>
                                <p class="card-type">Student identification</p>
                            </div>
                        </header>
                        <div class="card-main">
                            <span class="image-frame portrait" aria-hidden="true">
                                {{ $initials($card->name) }}
                                @if($card->photo)
                                    <img src="{{ route('photos.students', $card->id) }}" alt="" onerror="this.hidden=true">
                                @endif
                            </span>
                            <div>
                                <h2 @class(['student-name', 'long' => mb_strlen($card->name) > 28]) id="card-name-{{ $card->id }}" title="{{ $card->name }}">{{ $card->name }}</h2>
                                <dl class="card-info">
                                    <div><dt>Roll no.</dt><dd>{{ $card->roll_number }}</dd></div>
                                    <div><dt>Class / section</dt><dd><span>{{ $card->academicClass?->name ?? 'Unassigned' }}{{ $card->section ? ' / '.$card->section->name : '' }}</span></dd></div>
                                </dl>
                            </div>
                        </div>
                        <footer class="card-footer"><span>ACADEMY ID</span><span>STUDENT</span></footer>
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
