<x-app-layout title="Student ID Cards">
    @push('styles')
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        .student-id-page .id-sheets { min-width: 0; }
        .student-id-page .sheet {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 85.6mm), 85.6mm));
            justify-content: center; gap: 4mm; max-width: calc(171.2mm + 4mm); margin: 0 auto 4mm;
        }
        .student-id-page .sheet.single { grid-template-columns: min(100%, 85.6mm); }
        .student-id-page .card {
            width: 100%; height: 54mm; min-width: 0; display: grid; grid-template-columns: 26.5mm minmax(0, 1fr);
            overflow: hidden; border: .2mm solid #bfc6cc; border-radius: 2.4mm; background: #fffdf8; color: #15283c;
            box-shadow: 0 6px 18px #172e4424; font-family: system-ui, 'Segoe UI', sans-serif; line-height: 1.45;
            break-inside: avoid; page-break-inside: avoid;
        }
        .student-id-page .card-rail {
            position: relative; isolation: isolate; overflow: hidden; display: grid;
            grid-template-rows: auto auto auto; place-content: center; justify-items: center; gap: 1.15mm;
            background-color: #112a44; color: #fff; border-right: .65mm solid #d9ad60;
        }
        .student-id-page .card-rail::before {
            content: ''; position: absolute; z-index: -1; inset: 0; pointer-events: none;
            background: repeating-linear-gradient(137deg, transparent 0 3.6mm, #fff2 3.6mm 3.8mm, transparent 3.8mm 6mm);
            mask-image: linear-gradient(#000, transparent 48%, transparent 65%, #000);
        }
        .student-id-page .card-type {
            display: inline-flex; align-items: center; gap: 1mm; color: #ffe0a4;
            font-size: 6.5pt; font-weight: 800; letter-spacing: .105em; text-transform: uppercase; white-space: nowrap;
        }
        .student-id-page .card-type::before { content: ''; background: #efc575; width: 1.2mm; height: 1.2mm; transform: rotate(45deg); }
        .student-id-page .image-frame { position: relative; isolation: isolate; display: grid; place-items: center; flex: none; overflow: hidden; }
        .student-id-page .image-frame img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; background: #edf1f4; }
        .student-id-page .portrait {
            width: 17mm; height: 20mm; border: .45mm solid #e7bc71; border-radius: 1.35mm;
            color: #263f58; background: #e8eef4; font-size: 14pt; font-weight: 800;
        }
        .student-id-page .qr-link { display: grid; gap: .25mm; justify-items: center; color: #ffe0a4; text-decoration: none; }
        .student-id-page .qr-link img { display: block; width: 20.5mm; height: 20.5mm; background: white; }
        .student-id-page .qr-label { font-size: 5.3pt; line-height: 1.03; font-weight: 700; letter-spacing: .055em; text-transform: uppercase; white-space: nowrap; }
        .student-id-page .card-body { display: grid; grid-template-rows: 11mm minmax(0, 1fr) 15.75mm; padding: 3.4mm 3.8mm 2.8mm; min-width: 0; }
        .student-id-page .card-brand { display: flex; gap: 1.8mm; align-items: flex-start; min-width: 0; border-bottom: .25mm solid #e3d5ba; }
        .student-id-page .logo {
            width: 8.2mm; height: 8.2mm; border: .2mm solid #e1d7c3; border-radius: 50%;
            color: #142e46; background: #f2e9d7; font-size: 8pt; font-weight: 850;
        }
        .student-id-page .logo img { padding: .65mm; object-fit: contain; background: #fff; }
        .student-id-page .brand-text { align-self: start; min-width: 0; padding-top: .45mm; }
        .student-id-page .brand-name { font-size: 9pt; font-weight: 800; line-height: 1.12; overflow-wrap: anywhere; }
        .student-id-page .brand-name.long { font-size: 7.8pt; }
        .student-id-page .brand-name, .student-id-page .student-name, .student-id-page .card-info dd { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
        .student-id-page .card-main { align-self: center; min-width: 0; }
        .student-id-page .field-label, .student-id-page .card-info dt { color: #465b6f; font-size: 6pt; font-weight: 800; letter-spacing: .075em; text-transform: uppercase; }
        .student-id-page .student-name { margin-top: .45mm; font-size: 13pt; line-height: 1.05; font-weight: 850; letter-spacing: -.035em; overflow-wrap: anywhere; }
        .student-id-page .student-name.long { font-size: 10.2pt; letter-spacing: -.02em; }
        .student-id-page .card-info {
            align-self: end; min-width: 0; display: grid; grid-template-columns: minmax(12mm, .83fr) minmax(0, 1.3fr);
            padding-top: 1.05mm; border-top: .25mm solid #e3d5ba; gap: .75mm 1.5mm;
        }
        .student-id-page .card-info div { min-width: 0; }
        .student-id-page .card-info div:nth-child(even) { border-left: .2mm solid #e3d5ba; padding-left: 2mm; }
        .student-id-page .card-info dd { font-size: 7.2pt; font-weight: 750; line-height: 1.12; overflow-wrap: anywhere; }
        .student-id-page .roll-number { font-variant-numeric: tabular-nums; }
        @media screen and (max-width: 400px) {
            .student-id-page .card { grid-template-columns: 23mm minmax(0, 1fr); }
            .student-id-page .card-body { padding-inline: 2.65mm; }
        }
        @media print {
            body.erp-dashboard { margin: 0; padding: 0; min-height: 0; background: #fff; }
            .erp-dashboard :is(.dashboard-sidebar, .dashboard-top, .dashboard-dock, .dashboard-drawer, .dashboard-symbols, .dashboard-skip),
            .student-id-page .id-screen-only { display: none !important; }
            .erp-dashboard :is(.dashboard-page, .dashboard-content-wrap, .portal-content),
            .student-id-page .id-sheets {
                margin: 0; padding: 0; width: 100%; max-width: none; min-height: 0;
                background: none; border: 0; box-shadow: none; overflow: visible;
            }
            .student-id-page .sheet, .student-id-page .sheet.single {
                grid-template-columns: repeat(2, 85.6mm); justify-content: start;
                max-width: none; margin: 0; break-inside: avoid;
            }
            .student-id-page .sheet.single { grid-template-columns: 85.6mm; }
            .student-id-page .sheet:not(:last-child) { break-after: page; }
            .student-id-page .card { box-shadow: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
    @endpush

    <div class="student-id-page">
        <header class="portal-toolbar mb-5 id-screen-only">
            <div>
                <p class="portal-eyebrow">Student records</p>
                <h1 class="portal-heading">Student ID Cards</h1>
                <p class="mt-2 text-sm text-gray-600">{{ $student ? 'Preview an individual student ID card.' : 'Preview and print ID cards by class and section.' }}</p>
            </div>
            <div class="portal-toolbar-actions">
                <a class="portal-action portal-action-secondary px-4 py-2 text-sm"
                    href="{{ $student ? route('students.show', $student) : route('students.index') }}">
                    {{ $student ? 'Back to student profile' : 'Back to students' }}
                </a>
                @if($cards->isNotEmpty())
                    <button type="button" class="portal-action portal-action-primary px-4 py-2 text-sm" id="print-cards">
                        Print / Save PDF
                    </button>
                @endif
            </div>
        </header>

        @if($student === null || $cards->isNotEmpty())
            <div class="portal-panel id-screen-only mb-5 p-4">
                @if($student === null)
                    <form class="flex flex-wrap items-end gap-3" method="GET" action="{{ route('students.id-cards') }}">
                        <label class="block w-full min-w-0 text-sm font-medium sm:w-72">Class / section
                            <select name="section_id" class="mt-1 block w-full text-sm" required>
                                <option value="">Choose a section</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}" @selected((string) ($input['section_id'] ?? '') === (string) $section->id)>{{ $section->academicClass?->name }} / {{ $section->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="portal-action portal-action-secondary px-4 py-2 text-sm">Preview cards</button>
                    </form>
                    @error('section_id')<p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                @endif
                @if($cards->isNotEmpty())
                    <p @class(['text-sm text-gray-600', 'mt-3' => !$student])>
                        {{ $cards->count() }} {{ \Illuminate\Support\Str::plural('card', $cards->count()) }} &middot; 85.6 x 54 mm &middot; Print on A4 at 100% (Actual size), with browser headers and footers off.
                    </p>
                    @if(in_array(parse_url(config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1', '[::1]'], true))
                        <p class="mt-2 text-sm text-amber-700">QRs point to this computer only. Use an ERP address phones can reach before printing cards for distribution.</p>
                    @endif
                @endif
            </div>
        @endif

        @if($cards->isNotEmpty())
            <section class="portal-panel id-sheets py-4 px-2 sm:p-5" aria-label="Student ID card preview">
                @php
                    $initials = static fn (string $name) => collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))
                        ->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'ID';
                    $academyInitials = $initials($academy->name);
                @endphp
                @foreach($cards->chunk(8) as $sheet)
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
                @endforeach
            </section>
        @else
            <p class="portal-panel id-screen-only p-6 text-center text-sm text-gray-600">
                {{ isset($input['section_id']) ? 'No active students in this section.' : 'Choose a class and section to preview printable ID cards.' }}
            </p>
        @endif
    </div>
    <script>
        document.getElementById('print-cards')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const label = button.textContent.trim();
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
</x-app-layout>
