<x-app-layout title="Fee Invoice">
    @php
        $money = \App\Services\FeeLedger::class;
        $balance = (int) ($bill->amount_minor - $bill->paid_minor - $bill->credit_minor);
    @endphp
    <x-slot name="header"><h1 class="portal-heading">Fee invoice {{ $money::invoiceNumber($bill->id) }}</h1></x-slot>

    @if(session('success')) <p class="portal-panel mb-4 p-4" role="status">{{ session('success') }}</p> @endif
    @if($errors->any())
        <ul class="portal-panel mb-4 space-y-1 p-4 text-red-300" role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <article class="portal-panel mb-4 p-5">
        <div class="mb-3 flex flex-wrap items-center gap-4">
            <a class="underline" href="{{ route('fees.index') }}">Back to fees</a>
            <a class="portal-action portal-action-secondary px-3 py-2" href="{{ route('fees.print', $bill->id) }}">Print bill</a>
        </div>
        <h2 class="text-lg font-semibold">{{ $bill->student_name }} ({{ $bill->roll_number }})</h2>
        <p>{{ $bill->class_name }}{{ $bill->section_name ? ' / '.$bill->section_name : '' }} · {{ $bill->session_name }}</p>
        <p>{{ substr($bill->period, 0, 7) }} · Due {{ $bill->due_on }}</p>
        <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="portal-inset p-3"><dt>Billed</dt><dd>{{ $money::display((int) $bill->amount_minor) }}</dd></div>
            <div class="portal-inset p-3"><dt>Paid</dt><dd>{{ $money::display((int) $bill->paid_minor) }}</dd></div>
            <div class="portal-inset p-3"><dt>Credits</dt><dd>{{ $money::display((int) $bill->credit_minor) }}</dd></div>
            <div class="portal-inset p-3"><dt>This bill outstanding</dt><dd>{{ $money::display($balance) }}</dd></div>
            <div class="portal-inset p-3"><dt>Earlier months outstanding</dt><dd>{{ $money::display((int) $previous) }}</dd></div>
        </dl>
    </article>

    @if($lines->isNotEmpty())
        <section class="portal-panel mb-4 p-5">
            <h2 class="mb-2 text-lg font-semibold">Issued charges</h2>
            <ul>@foreach($lines as $line)<li>{{ $line->name }}: {{ $money::display((int) $line->amount_minor) }}</li>@endforeach</ul>
        </section>
    @endif

    @if($balance > 0)
        @can('collect fee')
            <section class="portal-panel mb-4 p-5">
                <h2 class="mb-3 text-lg font-semibold">Record payment</h2>
                <p class="mb-3 text-sm">The full amount for this bill is filled in. Change it to accept a partial payment.</p>
                <form action="{{ route('fees.pay', $bill->id) }}" method="POST" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                    <label>Amount (PKR) <input class="mt-1 block" name="amount" type="text" inputmode="decimal" maxlength="11" value="{{ old('request_id') ? old('amount') : number_format($balance / 100, 2, '.', '') }}" required></label>
                    <label>Method <select class="mt-1 block" name="method">
                        <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('method') === 'bank')>Bank transfer</option>
                        <option value="mobile" @selected(old('method') === 'mobile')>Mobile wallet</option>
                    </select></label>
                    <label>Reference (required for non-cash) <input class="mt-1 block" name="reference" maxlength="100" value="{{ old('reference') }}"></label>
                    <button type="submit" name="print_now" value="0" class="portal-action portal-action-secondary px-4 py-2">Save receipt</button>
                    <button type="submit" name="print_now" value="1" class="portal-action portal-action-primary px-4 py-2">Save &amp; Print</button>
                </form>
            </section>
        @endcan
    @endif

    <section class="portal-panel mb-4 p-5">
        <h2 class="mb-3 text-lg font-semibold">Receipts and reprints</h2>
        <ul class="space-y-2">
            @forelse($payments as $payment)
                <li><a class="underline" href="{{ route('fees.receipt', [$bill->id, $payment->id]) }}">{{ $money::receiptNumber($payment->id) }}</a> · {{ $payment->received_on }} · {{ ucfirst($payment->method) }} · {{ $money::display((int) $payment->amount_minor) }}</li>
            @empty
                <li>No payments yet.</li>
            @endforelse
        </ul>
    </section>

    @if($recent->isNotEmpty())
        <section class="portal-panel mb-4 p-5">
            <h2 class="mb-2 text-lg font-semibold">Other bills for this student</h2>
            <ul class="space-y-2">
                @foreach($recent as $other)
                    <li><a class="underline" href="{{ route('fees.show', $other->id) }}">{{ substr($other->period, 0, 7) }}</a>
                        <span>Outstanding: {{ $money::display((int) ($other->amount_minor - $other->paid_minor - $other->credit_minor)) }}</span></li>
                @endforeach
            </ul>
            <a class="mt-3 inline-block underline" href="{{ route('fees.index', ['student' => $bill->student_id]) }}#cashier">View all student bills</a>
        </section>
    @endif

    <section class="portal-panel p-5">
        <h2 class="mb-3 text-lg font-semibold">Credit adjustments</h2>
        @if($balance > 0)
            @can('manage fee discounts')
                <form method="POST" action="{{ route('fees.credits.store', $bill->id) }}" class="mb-5 flex flex-wrap items-end gap-3">
                    @csrf
                    <label>Credit amount (PKR) <input class="mt-1 block" name="amount" type="text" inputmode="decimal" maxlength="11" required></label>
                    <label>Reason <input class="mt-1 block" name="reason" maxlength="255" required></label>
                    <button class="portal-action portal-action-secondary px-3 py-2" type="submit">Request credit</button>
                </form>
            @endcan
        @endif
        <ul class="space-y-3">
            @forelse($credits as $credit)
                <li class="flex flex-wrap items-center gap-3">
                    <b>{{ $money::display((int) $credit->amount_minor) }}</b>
                    <span>{{ $credit->reason }}</span>
                    <span>{{ $credit->approved_at ? 'Approved' : 'Pending approval' }}</span>
                    @can('approve fee credits')
                        @if(!$credit->approved_at && $credit->requested_by !== null && (int) $credit->requested_by !== auth()->id())
                            <form method="POST" action="{{ route('fees.credits.approve', [$bill->id, $credit->id]) }}">
                                @csrf
                                <button class="portal-action portal-action-secondary px-3 py-2" type="submit">Approve credit</button>
                            </form>
                        @endif
                    @endcan
                </li>
            @empty
                <li>No credit adjustments.</li>
            @endforelse
        </ul>
    </section>
</x-app-layout>
