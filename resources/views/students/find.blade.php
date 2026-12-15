<x-app-layout title="Find Student">
    <x-slot name="header">
        <h1 class="portal-heading">Find Student</h1>
    </x-slot>

    <div class="max-w-4xl">
        <section class="portal-panel p-6" aria-label="Student search">
            <label for="live-search" class="font-semibold">Student name or identifier</label>
            <p id="search-help" class="mt-1 text-sm text-gray-400">Search by name, Std. ID, B-Form, or RFID card.</p>
            <div class="relative mt-4">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                    <x-dashboard.icon name="search" />
                </span>
                <input type="search" id="live-search" aria-describedby="search-help" placeholder="Enter at least two characters"
                    autocomplete="off" class="block w-full py-3 pl-10 pr-3">
            </div>
        </section>

        <p id="search-status" class="my-4 text-sm text-gray-400" role="status">Enter a name or identifier to search.</p>
        <ul id="search-results" class="space-y-3"></ul>
    </div>

    <template id="student-result">
        <li class="portal-panel portal-toolbar p-4">
            <div class="flex min-w-0 items-center gap-3">
                <span data-avatar class="portal-academy-mark" aria-hidden="true"></span>
                <div class="min-w-0 break-words">
                    <h2 data-name class="font-semibold"></h2>
                    <p data-details class="text-sm text-gray-400"></p>
                    <span data-status class="mt-1 inline-block rounded px-2 py-0.5 text-xs font-semibold"></span>
                </div>
            </div>
            <div class="portal-toolbar-actions">
                <a data-profile class="portal-action portal-action-primary px-3 py-1 text-sm">View Profile</a>
                <a data-edit class="portal-action portal-action-secondary px-3 py-1 text-sm">Edit Info</a>
            </div>
        </li>
    </template>

    <script>
        (() => {
            const input = document.getElementById('live-search');
            const results = document.getElementById('search-results');
            const status = document.getElementById('search-status');
            const template = document.getElementById('student-result');
            const searchUrl = @js(route('students.liveSearch'));
            const studentUrl = @js(url('students'));
            const photoUrl = @js(asset('storage'));
            let timer;
            let current;

            function renderStudent(student) {
                const item = template.content.cloneNode(true);
                const avatar = item.querySelector('[data-avatar]');
                const badge = item.querySelector('[data-status]');
                const id = encodeURIComponent(student.id);
                item.querySelector('[data-name]').textContent = student.name;
                item.querySelector('[data-details]').textContent = ['Std. ID ' + student.roll_number, student.academic_class?.name, student.father_name].filter(Boolean).join(' · ');
                item.querySelector('[data-profile]').href = studentUrl + '/' + id;
                item.querySelector('[data-edit]').href = studentUrl + '/' + id + '/edit';
                badge.textContent = student.status;
                badge.classList.add(...(student.status === 'Active' ? ['bg-green-100', 'text-green-800'] : ['bg-red-100', 'text-red-800']));
                avatar.textContent = student.name?.trim().charAt(0).toUpperCase() || '•';

                if (student.photo) {
                    const image = document.createElement('img');
                    image.alt = '';
                    image.addEventListener('load', () => avatar.replaceChildren(image), { once: true });
                    image.src = photoUrl + '/' + student.photo.split('/').map(encodeURIComponent).join('/');
                }

                return item;
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                current?.abort();
                results.replaceChildren();
                const value = input.value.trim();

                if (value.length < 2) {
                    status.textContent = 'Enter at least two characters to search.';
                    return;
                }

                status.textContent = 'Searching…';
                timer = setTimeout(async () => {
                    const request = new AbortController();
                    current = request;
                    const url = new URL(searchUrl);
                    url.searchParams.set('query', value);

                    try {
                        const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
                        if (!response.ok) throw new Error('Search failed');

                        const students = await response.json();
                        if (request.signal.aborted) return;

                        results.replaceChildren(...students.map(renderStudent));
                        status.textContent = students.length
                            ? students.length + (students.length === 1 ? ' student found.' : ' students found.')
                            : 'No students matched this search.';
                    } catch (error) {
                        if (!request.signal.aborted) status.textContent = 'Search could not be completed. Try again.';
                    }
                }, 300);
            });
        })();
    </script>
</x-app-layout>
