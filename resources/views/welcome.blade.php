@php
    $portalUrl = route(auth()->check() ? 'dashboard' : 'login');
    $portalLabel = auth()->check() ? 'Open dashboard' : 'Portal login';
@endphp

<x-portal-entry
    title="Academy management software"
    description="Manage admissions, attendance, monthly fees, exams and academy communication in one workspace."
>
    <x-slot:navigation>
        <nav class="entry-nav" aria-label="Main navigation">
            <a href="#workflow">Workflow</a>
            <a href="#modules">Modules</a>
            <a href="#team-access">Team access</a>
        </nav>
    </x-slot:navigation>

    <x-slot:action>
        <a href="{{ $portalUrl }}" class="entry-button entry-button-primary entry-header-action">{{ $portalLabel }} <x-dashboard.icon name="arrow" /></a>
    </x-slot:action>

    <section class="entry-hero" aria-labelledby="welcome-heading">
        <div>
            <p class="entry-eyebrow"><span aria-hidden="true"></span> Academy management software</p>
            <h1 id="welcome-heading">Run the academy.<br><em>Not the paperwork.</em></h1>
            <p class="entry-lede">Admissions, attendance, fees and exams work from the same student record. Give every team a clear place to do their part.</p>
            <div class="entry-actions">
                <a href="{{ $portalUrl }}" class="entry-button entry-button-primary">{{ $portalLabel }} <x-dashboard.icon name="arrow" /></a>
                <a href="#modules" class="entry-button entry-button-secondary">Explore modules</a>
            </div>
        </div>

        <section class="entry-preview" id="workflow" aria-labelledby="workflow-heading">
            <div class="entry-preview-top">
                <div>
                    <p class="entry-preview-label">The academy workspace</p>
                    <h2 id="workflow-heading">A day at the office</h2>
                </div>
                <span class="entry-preview-badge">Workflow preview</span>
            </div>
            <ol class="entry-timeline">
                @foreach([
                    ['01', 'inbox', 'Enroll a student', 'Turn an inquiry into an admission and assign a class and section.'],
                    ['02', 'check', 'Mark attendance', 'See who is present and review absences by section.'],
                    ['03', 'book', 'Collect a payment', 'Find the bill, record a full or partial payment and print the receipt.'],
                ] as [$step, $icon, $label, $detail])
                    <li>
                        <span class="entry-timeline-icon"><x-dashboard.icon :name="$icon" /></span>
                        <div><h3>{{ $label }}</h3><p>{{ $detail }}</p></div>
                        <span class="entry-step" aria-hidden="true">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
            <p class="entry-preview-note">One student record, from admission to result card.</p>
        </section>
    </section>

    <section class="entry-section" id="modules" aria-labelledby="modules-heading">
        <header class="entry-section-heading">
            <p class="entry-eyebrow"><span aria-hidden="true"></span> Modules</p>
            <h2 id="modules-heading">The work your academy does every day.</h2>
        </header>
        <div class="entry-module-grid">
            @foreach([
                ['inbox', 'Admissions & student records', 'Capture inquiries, assign placements, and keep admission and enrollment history.'],
                ['calendar', 'Attendance & leave', 'Mark attendance, review absences, and manage leave records.'],
                ['book', 'Fees & cash closing', 'Issue monthly bills, print section challans and reconcile collections at the end of the day.'],
                ['layers', 'Exams & results', 'Enter subject marks, publish results, and print result cards.'],
                ['users', 'Staff & classes', 'Set up staff roles, class sections and teaching assignments.'],
                ['message', 'Communication', 'Publish staff notices and prepare SMS campaigns when a gateway is connected.'],
            ] as [$icon, $label, $detail])
                <article class="entry-module">
                    <span class="entry-module-icon"><x-dashboard.icon :name="$icon" /></span>
                    <h3>{{ $label }}</h3>
                    <p>{{ $detail }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="team-access" class="entry-team" aria-labelledby="team-heading">
        <div>
            <p class="entry-eyebrow"><span aria-hidden="true"></span> Team access</p>
            <h2 id="team-heading">The right tools for each role.</h2>
            <p>Give staff access to their assigned work. Where supported, narrow access to a class or section.</p>
        </div>
        <dl>
            <div><dt>Leadership</dt><dd>Manage staff, academy settings and reports.</dd></div>
            <div><dt>Front office</dt><dd>Handle admissions, student lookup and payments with the right permissions.</dd></div>
            <div><dt>Teachers</dt><dd>Work with assigned classes for attendance, announcements and marks.</dd></div>
        </dl>
    </section>
</x-portal-entry>
