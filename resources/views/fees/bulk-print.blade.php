@php($money = \App\Services\FeeLedger::class)
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Section challans</title>
    <style>
        body{margin:1.2rem;color:#1c292e;font:14px/1.45 system-ui,sans-serif}
        article{max-width:36rem;margin:1rem auto;border:1px solid #7b9195;padding:1rem;break-inside:avoid}
        article h1{margin:.25rem 0} dl{display:grid;grid-template-columns:auto 1fr;gap:.2rem 1rem;margin-bottom:0}
        dd{margin:0}
        @media print{
            body{margin:0}.actions{display:none}article{margin:0 auto;break-after:page} article:last-child{break-after:auto}
        }
    </style>
</head>
<body>
    <header class="actions">
        <a href="{{ route('fees.index') }}#bulk-challans">Back to billing</a>
        @if($bills->isNotEmpty())<button type="button" onclick="window.print()">Print {{ $bills->count() }} challans</button>@endif
    </header>
    @forelse($bills as $bill)
        <article>
            <header><b>{{ $academy->name }}</b><h1>Monthly fee challan</h1></header>
            <dl>
                <dt>Bill</dt><dd>{{ $money::invoiceNumber($bill->id) }}</dd>
                <dt>Student</dt><dd>{{ $bill->student_name }} ({{ $bill->roll_number }})</dd>
                <dt>Class</dt><dd>{{ $bill->class_name }} / {{ $bill->section_name }}</dd>
                <dt>Billing month</dt><dd>{{ substr($bill->period, 0, 7) }}</dd>
                <dt>Due on</dt><dd>{{ $bill->due_on }}</dd>
                @foreach($lines->get($bill->id, []) as $line)
                    <dt>{{ $line->name }}</dt><dd>{{ $money::display((int) $line->amount_minor) }}</dd>
                @endforeach
                <dt>Total billed</dt><dd>{{ $money::display((int) $bill->amount_minor) }}</dd>
                <dt>Paid and credited</dt><dd>{{ $money::display((int) ($bill->paid_minor + $bill->credit_minor)) }}</dd>
                <dt>Outstanding</dt><dd><strong>{{ $money::display((int) ($bill->amount_minor - $bill->paid_minor - $bill->credit_minor)) }}</strong></dd>
            </dl>
        </article>
    @empty
        <p>No issued bills for the selected month and section. Printing never generates new bills.</p>
    @endforelse
</body>
</html>
