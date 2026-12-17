<x-app-layout title="Fees & Cash Closing">
    <x-slot name="header"><h1 class="portal-heading">Fees &amp; Cash Closing</h1></x-slot>
    @php($money = \App\Services\FeeLedger::class)

    @if(session('success')) <p class="portal-panel mb-4 p-4" role="status">{{ session('success') }}</p> @endif
    @if($errors->any())
        <ul class="portal-panel mb-4 space-y-1 p-4 text-red-300" role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <nav class="portal-tools mb-4 flex flex-wrap" aria-label="Fee tools">
        <a class="underline" href="#cashier">Search bills</a>
        <a class="underline" href="#bulk-challans">Print section challans</a>
        <a class="underline" href="{{ route('fees.index', ['overdue' => 1]) }}#cashier">Overdue bills</a>
        @can('send sms') <a class="underline" href="{{ route('fees.reminders.history') }}">Fee reminder history</a> @endcan
    </nav>

    @can('generate fee bills')
        <section class="portal-panel mb-4 p-5">
            <h2 class="text-lg font-semibold">Issue monthly bills</h2>
            @if($session)
                <p class="mb-3 mt-2 text-sm">Active session: {{ $session->name }}. Bills use current tuition plus the additional charges selected below. Already-issued bills are not changed.</p>
                <form method="POST" action="{{ route('fees.issue') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <label>Class
                        <select name="academic_class_id" class="mt-1 block w-full" required>
                            <option value="">Select class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) old('academic_class_id') === (string) $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Section
                        <select name="section_id" class="mt-1 block w-full">
                            <option value="">All sections in selected class</option>
                            @foreach($classes as $class)
                                @if($sections->has($class->id))
                                    <optgroup label="{{ $class->name }}">
                                        @foreach($sections[$class->id] as $section)
                                            <option value="{{ $section->id }}" @selected((string) old('section_id') === (string) $section->id)>{{ $section->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </label>
                    <label>Billing month <input class="mt-1 block w-full" name="month" type="month" value="{{ old('month', now(config('app.report_timezone'))->format('Y-m')) }}" required></label>
                    <label>Due date <input class="mt-1 block w-full" name="due_on" type="date" value="{{ old('due_on') }}" required></label>
                    @if($heads->where('enabled', true)->isNotEmpty())
                        <fieldset class="sm:col-span-2 lg:col-span-4">
                            <legend class="font-semibold">Optional additional charges for every selected student</legend>
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach($heads->where('enabled', true) as $head)
                                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="fee_heads[]" value="{{ $head->id }}" @checked(in_array((string) $head->id, array_map('strval', (array) old('fee_heads', [])), true))> {{ $head->name }} ({{ $money::display((int) $head->amount_minor) }})</label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                    <button class="portal-action portal-action-primary justify-self-start px-4 py-2" type="submit">Issue bills</button>
                </form>
            @else
                <p class="mt-2">An academic session must be open before you can issue bills.
                    @can('manage settings') <a class="underline" href="{{ route('academic-sessions.index') }}">Open a session</a>. @endcan
                </p>
            @endif
        </section>
    @endcan

    <section id="cashier" class="portal-panel mb-4 p-5">
        <h2 class="mb-3 text-lg font-semibold">Cashier: find student bills</h2>
        <form method="GET" action="{{ route('fees.index') }}#cashier" class="mb-4 flex flex-wrap items-end gap-3">
            <label>Month <input class="mt-1 block" name="month" type="month" value="{{ request('month') }}"></label>
            <label>Student name or ID <input class="mt-1 block" name="q" type="search" value="{{ request('q') }}" maxlength="100"></label>
            <label class="inline-flex items-center gap-2 py-2"><input name="dues" type="checkbox" value="1" @checked(request()->boolean('dues'))> Outstanding only</label>
            <label>Section <select class="mt-1 block" name="section_id">
                @include('fees.section-options', ['selected' => request('section_id')])
            </select></label>
            <label class="inline-flex items-center gap-2 py-2"><input name="overdue" type="checkbox" value="1" @checked(request()->boolean('overdue'))> Past due only</label>
            @if(request()->filled('student'))<input type="hidden" name="student" value="{{ request('student') }}">@endif
            <input type="hidden" name="closing_on" value="{{ $closingOn }}">
            <button class="portal-action portal-action-secondary px-3 py-2" type="submit">Find bills</button>
            <a class="underline" href="{{ route('fees.index') }}#cashier">Clear filters</a>
        </form>
        <dl class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="portal-inset p-3"><dt>Billed</dt><dd>{{ $money::display((int) $summary->billed) }}</dd></div>
            <div class="portal-inset p-3"><dt>Collected</dt><dd>{{ $money::display((int) $summary->paid) }}</dd></div>
            <div class="portal-inset p-3"><dt>Credits</dt><dd>{{ $money::display((int) $summary->credits) }}</dd></div>
            <div class="portal-inset p-3"><dt>Outstanding</dt><dd>{{ $money::display((int) ($summary->billed - $summary->paid - $summary->credits)) }}</dd></div>
        </dl>
        @can('send sms')
            @if(request()->boolean('overdue') && $invoices->isNotEmpty())
                <form id="fee-reminder-selection" method="POST" action="{{ route('fees.reminders.preview') }}" class="mb-4">
                    @csrf
                    <button type="submit" class="portal-action portal-action-secondary px-3 py-2">Preview SMS reminders</button>
                    <button type="submit" formaction="{{ route('fees.reminders.whatsapp.preview') }}" class="portal-action portal-action-secondary px-3 py-2">Preview WhatsApp drafts</button>
                </form>
            @endif
        @endcan
        <div class="portal-table-scroll overflow-x-auto" tabindex="0" role="region" aria-label="Fee invoices">
            <table class="w-full text-left text-sm">
                <thead><tr>@can('send sms') @if(request()->boolean('overdue'))<th scope="col">Reminder</th>@endif @endcan<th scope="col">Bill</th><th scope="col">Student</th><th scope="col">Period</th><th scope="col">Due date</th><th scope="col">Outstanding</th></tr></thead>
                <tbody>
                    @forelse($invoices as $invoice)
                        <tr>
                            @can('send sms')
                                @if(request()->boolean('overdue'))
                                    <td><input type="checkbox" form="fee-reminder-selection" name="invoice_ids[]" value="{{ $invoice->id }}" aria-label="Select {{ $money::invoiceNumber($invoice->id) }} for reminder"></td>
                                @endif
                            @endcan
                            <td><a class="underline" href="{{ route('fees.show', $invoice->id) }}">{{ $money::invoiceNumber($invoice->id) }}</a></td>
                            <td>{{ $invoice->student_name }} ({{ $invoice->roll_number }})</td>
                            <td>{{ substr($invoice->period, 0, 7) }}</td>
                            <td>{{ $invoice->due_on }}</td>
                            <td>{{ $money::display((int) ($invoice->amount_minor - $invoice->paid_minor - $invoice->credit_minor)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No bills match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </section>

    <section id="bulk-challans" class="portal-panel mb-4 p-5">
        <h2 class="mb-3 text-lg font-semibold">Print existing section challans</h2>
        <p class="mb-3">Printing does not create or change any bills.</p>
        <form method="GET" action="{{ route('fees.bulk-print') }}" class="flex flex-wrap items-end gap-3">
            <label>Month <input name="month" type="month" class="mt-1 block" value="{{ request('month', now(config('app.report_timezone'))->format('Y-m')) }}" required></label>
            <label>Class <select class="mt-1 block" name="academic_class_id" required>
                <option value="">Choose class</option>
                @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
            </select></label>
            <label>Section <select class="mt-1 block" name="section_id" required>
                @include('fees.section-options', ['selected' => request('section_id'), 'placeholder' => 'Choose section'])
            </select></label>
            <button type="submit" class="portal-action portal-action-secondary px-3 py-2">Open print preview</button>
        </form>
    </section>

    @can('generate fee bills')
        @include('fees.heads')
    @endcan

    <section class="portal-panel p-5" id="daily-closing">
        <h2 class="mb-3 text-lg font-semibold">Daily closing</h2>
        <form method="GET" class="mb-3 flex flex-wrap items-end gap-3">
            <label>Closing date <input class="mt-1 block" name="closing_on" type="date" value="{{ $closingOn }}" required></label>
            <input type="hidden" name="month" value="{{ request('month') }}">
            <input type="hidden" name="q" value="{{ request('q') }}">
            @foreach(['overdue', 'dues', 'section_id', 'student'] as $filter)
                @if(request()->filled($filter))<input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">@endif
            @endforeach
            <button class="portal-action portal-action-secondary px-3 py-2" type="submit">Show closing</button>
        </form>
        <ul class="space-y-2">
            @forelse($closing as $line)
                <li>{{ ucfirst($line->method) }}: {{ $money::display((int) $line->total) }} ({{ $line->payments }} receipts)</li>
            @empty
                <li>No payments recorded on this date.</li>
            @endforelse
        </ul>
        <p class="mt-3 font-semibold">Total received: {{ $money::display((int) $closing->sum('total')) }}</p>
    </section>
</x-app-layout>
