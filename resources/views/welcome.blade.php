@php
    $portalUrl = route(auth()->check() ? 'dashboard' : 'login');
    $portalLabel = auth()->check() ? 'Go to Dashboard' : 'Portal Login';
@endphp

<x-portal-entry title="Academy ERP" photo-free>
    <x-slot:navigation>
        <nav class="portal-entry-nav" aria-label="Main navigation">
            <a href="#workflow">Workflow</a>
            <a href="#features">Modules</a>
            <a href="#access">Team Access</a>
        </nav>
    </x-slot:navigation>

    <x-slot:action>
        <a href="{{ $portalUrl }}" class="portal-action portal-action-primary px-4 py-2">{{ $portalLabel }} <x-dashboard.icon name="arrow" /></a>
    </x-slot:action>

    <section class="portal-entry-hero" aria-labelledby="welcome-heading">
        <div class="dashboard-hero">
            <h1 id="welcome-heading">ERP software for academies</h1>
            <p class="portal-entry-intro">Bring admissions, attendance, exams, and staff assignments into one workspace. Work from the same student record through enrollment, daily attendance, and published results.</p>
            <div class="portal-toolbar-actions">
                <a href="{{ $portalUrl }}" class="portal-action portal-action-primary px-5 py-3">{{ $portalLabel }} <x-dashboard.icon name="arrow" /></a>
                <a href="#features" class="portal-action portal-action-secondary px-5 py-3">Explore Modules</a>
            </div>
        </div>

        <section id="workflow" class="portal-panel portal-entry-overview" aria-labelledby="workflow-heading">
            <h2 id="workflow-heading">From inquiry to result card</h2>
            <ol class="portal-entry-rows">
                @foreach([
                    ['add-user', 'Enroll students', 'Convert inquiries into admissions, assign a class and section, and generate a student ID.'],
                    ['calendar', 'Track attendance', 'Record daily attendance, review absences, and manage student and staff leave.'],
                    ['book', 'Publish results', 'Enter marks in subject award lists, process results, and print individual or batch result cards.'],
                ] as [$icon, $heading, $description])
                    <li>
                        <span class="dashboard-icon-box"><x-dashboard.icon :name="$icon" /></span>
                        <div>
                            <h3>{{ $heading }}</h3>
                            <p>{{ $description }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </section>

    <section id="features" class="portal-entry-section" aria-labelledby="features-heading">
        <h2 id="features-heading">ERP Modules</h2>
        <div class="portal-entry-cards">
            @foreach([
                ['inbox', 'Admissions & Inquiries', 'Capture parent contact details and remarks, convert inquiries into admissions, and record fee adjustments on student profiles.'],
                ['students', 'Student Directory', 'Search active students as you type, manage class promotions, and handle Pass Out and Struck Off records in separate lists.'],
                ['check', 'Attendance & Leave', 'Record attendance manually or by RFID, review attendance registers, and manage leave records.'],
                ['layers', 'Classes & Subjects', 'Organize classes, sections, subjects, and subject groups, then assign staff to the classes they support.'],
                ['book', 'Examinations & Results', 'Manage award lists by subject, review marks before processing, and print result cards with attendance and previous results.'],
                ['building', 'Academy-Branded Reports', 'Print student lists, inquiry details, and class result sheets with the academy’s branding. Export active student contacts to CSV.'],
            ] as [$icon, $name, $description])
                <article class="portal-panel portal-entry-feature">
                    <span class="dashboard-icon-box"><x-dashboard.icon :name="$icon" /></span>
                    <h3>{{ $name }}</h3>
                    <p>{{ $description }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="access" class="portal-entry-section" aria-labelledby="access-heading">
        <h2 id="access-heading">Team Access</h2>
        <p class="portal-entry-section-intro">Assign access by role and, where applicable, by class or section. Each team member sees the tools they need for their work.</p>
        <div class="portal-entry-cards">
            @foreach([
                ['Leadership', 'Manage academy settings, staff rights, class assignments, and operational reports.'],
                ['Reception', 'Record inquiries, enroll students, and access the student and reporting tools assigned to your role.'],
                ['Teachers & Coordinators', 'Work with assigned classes or sections for attendance, announcements, and authorized student or result tasks.'],
            ] as [$heading, $description])
                <article class="portal-panel portal-entry-access">
                    <h3>{{ $heading }}</h3>
                    <p>{{ $description }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <x-slot:footer>
        <footer class="portal-panel portal-entry-footer" aria-labelledby="footer-heading">
            <div>
                <h2 id="footer-heading">Open your ERP workspace</h2>
                <p>Use your academy account to access your dashboard.</p>
            </div>
            <a href="{{ $portalUrl }}" class="portal-action portal-action-primary px-4 py-2">{{ $portalLabel }} <x-dashboard.icon name="arrow" /></a>
        </footer>
    </x-slot:footer>
</x-portal-entry>
