<x-app-layout title="Find Student">
    <x-slot name="header">
        <h1 class="portal-heading">Find Student</h1>
    </x-slot>

    <div class="max-w-4xl">
        <section class="portal-panel p-6" aria-label="Student search">
            <label for="live-search" class="font-semibold">Student name or identifier</label>
            <p id="search-help" class="mt-1 text-sm text-gray-400">Search active students by student or father name, Std. ID, or mobile number. Press Enter to look up a B-Form or RFID card number.</p>
            <div class="relative mt-4">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                    <x-dashboard.icon name="search" />
                </span>
                <input type="search" id="live-search" aria-describedby="search-help" placeholder="Search active students"
                    maxlength="100" autocomplete="off" class="block w-full py-3 pl-10 pr-3">
            </div>
        </section>

        <p id="search-status" class="my-4 text-sm text-gray-400" role="status"></p>
        <ul id="search-results" class="space-y-3"></ul>
        <div id="more-results" hidden>
            <button type="button" id="load-more-students" class="portal-action portal-action-secondary mt-4 px-4 py-2 text-sm">Load more students</button>
        </div>
    </div>

    <template id="student-result">
        <li class="portal-panel portal-toolbar p-4">
            <div class="flex min-w-0 items-center gap-3">
                <span data-avatar class="portal-academy-mark relative" aria-hidden="true"></span>
                <div class="min-w-0 break-words">
                    <h2 data-name class="font-semibold"></h2>
                    <p data-details class="text-sm text-gray-400"></p>
                </div>
            </div>
            <div class="portal-toolbar-actions">
                <a data-profile class="portal-action portal-action-primary px-3 py-1 text-sm">View Profile</a>
                @can('edit students')
                    <a data-edit class="portal-action portal-action-secondary px-3 py-1 text-sm">Edit Info</a>
                @endcan
            </div>
        </li>
    </template>

    <script>
        (() => {
            const input = document.getElementById('live-search');
            const results = document.getElementById('search-results');
            const status = document.getElementById('search-status');
            const template = document.getElementById('student-result');
            const moreResults = document.getElementById('more-results');
            const loadMore = document.getElementById('load-more-students');
            const searchUrl = @js(route('students.liveSearch'));
            const studentUrl = @js(url('students'));
            const normalize = value => String(value ?? '').toLocaleLowerCase();
            const roster = @js($roster);
            const indexed = roster.map(student => ({
                student,
                name: normalize(student.name),
                number: normalize(student.roll_number),
                previousNumber: normalize(student.legacy_roll_number),
                text: [student.name, student.father_name, student.roll_number, student.legacy_roll_number, student.mobile]
                    .map(normalize).join(' '),
            }));
            const pageSize = 30;
            let matches = [];
            let shown = 0;
            let lookup;

            function renderStudent(student) {
                const item = template.content.cloneNode(true);
                const avatar = item.querySelector('[data-avatar]');
                const id = encodeURIComponent(student.id);
                const placement = [student.academic_class?.name, student.section?.name].filter(Boolean).join(' / ');
                item.querySelector('[data-name]').textContent = student.name;
                item.querySelector('[data-details]').textContent = ['Std. ID ' + student.roll_number, placement, student.father_name].filter(Boolean).join(' · ');
                item.querySelector('[data-profile]').href = studentUrl + '/' + id;
                item.querySelector('[data-edit]')?.setAttribute('href', studentUrl + '/' + id + '/edit');
                avatar.textContent = student.name?.trim().charAt(0).toUpperCase() || '•';

                if (student.photo) {
                    const image = document.createElement('img');
                    image.alt = '';
                    image.loading = 'lazy';
                    image.className = 'absolute inset-0 h-full w-full rounded-full object-cover opacity-0';
                    image.addEventListener('load', () => image.classList.remove('opacity-0'), { once: true });
                    image.addEventListener('error', () => image.remove(), { once: true });
                    image.src = student.photo;
                    avatar.append(image);
                }

                return item;
            }

            function showMore() {
                const next = matches.slice(shown, shown + pageSize);
                results.append(...next.map(renderStudent));
                shown += next.length;
                moreResults.hidden = shown >= matches.length;
                status.textContent = matches.length
                    ? `${shown} of ${matches.length} active students shown.`
                    : 'No active students found.';
            }

            function showMatches(students) {
                matches = students;
                shown = 0;
                results.replaceChildren();
                showMore();
            }

            function search() {
                lookup?.abort();
                const query = normalize(input.value.trim());
                if (!query) {
                    showMatches(roster);
                    return;
                }

                const exact = [];
                const startsWith = [];
                const contains = [];
                for (const entry of indexed) {
                    if (entry.number === query || entry.previousNumber === query) {
                        exact.push(entry.student);
                    } else if (entry.name.startsWith(query)) {
                        startsWith.push(entry.student);
                    } else if (entry.text.includes(query)) {
                        contains.push(entry.student);
                    }
                }
                showMatches([...exact, ...startsWith, ...contains]);
            }

            input.addEventListener('focus', search, { once: true });
            input.addEventListener('input', search);
            loadMore.addEventListener('click', showMore);
            input.addEventListener('keydown', async event => {
                const query = input.value.trim();
                if (event.key !== 'Enter' || !query) return;
                event.preventDefault();
                lookup?.abort();
                const request = lookup = new AbortController();
                const url = new URL(searchUrl);
                url.searchParams.set('query', query);
                try {
                    const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Lookup failed');
                    const students = await response.json();
                    if (request.signal.aborted) return;
                    const additional = students.filter(student => !matches.some(match => match.id === student.id));
                    if (additional.length) showMatches([...matches, ...additional]);
                } catch {
                    if (!request.signal.aborted && !matches.length) status.textContent = 'Identifier lookup could not be completed.';
                }
            });
        })();
    </script>
</x-app-layout>
