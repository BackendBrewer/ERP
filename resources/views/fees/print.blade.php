@php($money = \App\Services\FeeLedger::class)
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $receipt ? 'Fee receipt' : 'Fee bill' }}</title>
    <style>
        body { color: #172021; font: 16px/1.55 system-ui, sans-serif; margin: 1.5rem; }
        article { border: 1px solid #adb7b7; max-width: 42rem; margin: 2rem auto; padding: 1.5rem; }
        dl { display: grid; grid-template-columns: auto 1fr; gap: .4rem 1.2rem; }
        dd { margin: 0; overflow-wrap: anywhere; }
        @media print { .browser-actions { display: none; } article { margin: 0; } }
    </style>
</head>
<body>
    @if(session('success'))<p class="browser-actions" role="status">{{ session('success') }}</p>@endif
    <article>
        <header><b>{{ $academy->name }}</b><h1>{{ $receipt ? 'Fee receipt' : 'Monthly fee bill' }}</h1></header>
        <dl>
            @if($receipt)<dt>Receipt</dt><dd>{{ $money::receiptNumber($receipt->id) }}</dd>@endif
            <dt>Bill</dt><dd>{{ $money::invoiceNumber($bill->id) }}</dd>
            <dt>Student</dt><dd>{{ $bill->student_name }} ({{ $bill->roll_number }})</dd>
            <dt>Class</dt><dd>{{ $bill->class_name }}{{ $bill->section_name ? ' / '.$bill->section_name : '' }}</dd>
            <dt>Billing month</dt><dd>{{ substr($bill->period, 0, 7) }}</dd>
            @if($receipt)
                <dt>Received on</dt><dd>{{ $receipt->received_on }}</dd>
                <dt>Amount received</dt><dd>{{ $money::display((int) $receipt->amount_minor) }}</dd>
                <dt>Method</dt><dd>{{ ucfirst($receipt->method) }}</dd>
                @if($receipt->reference)<dt>Reference</dt><dd>{{ $receipt->reference }}</dd>@endif
            @else
                <dt>Due on</dt><dd>{{ $bill->due_on }}</dd>
                @foreach($lines ?? [] as $line)<dt>{{ $line->name }}</dt><dd>{{ $money::display((int) $line->amount_minor) }}</dd>@endforeach
                <dt>Total billed</dt><dd>{{ $money::display((int) $bill->amount_minor) }}</dd>
                <dt>Current outstanding</dt><dd>{{ $money::display((int) ($bill->amount_minor - $bill->paid_minor - $bill->credit_minor)) }}</dd>
            @endif
        </dl>
        <div class="browser-actions">
            <button type="button" onclick="window.print()">Print</button>
            <a href="{{ route('fees.show', $bill->id) }}">Back to bill</a>
            <a href="{{ route('fees.index') }}#cashier">Next student</a>
        </div>
    </article>
    @if($receipt && session('print_now'))
        <script>window.addEventListener('load', () => window.print(), { once: true });</script>
    @endif
</body>
</html>
