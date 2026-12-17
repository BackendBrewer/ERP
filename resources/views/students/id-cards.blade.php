<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Student ID cards</title>
    <style>
        body{color:#16232d;font:15px/1.45 system-ui,sans-serif;margin:1.25rem}
        form{display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;margin:1rem 0}
        label select{display:block}
        .card{display:inline-block;vertical-align:top;box-sizing:border-box;width:85.6mm;height:54mm;break-inside:avoid;overflow:hidden;border:1px solid #627782;margin:0 2mm 2mm 0;padding:4mm;border-radius:2mm}
        .card p{margin:3px 0;overflow-wrap:anywhere}.card h2{font-size:16px;margin:5px 0;overflow-wrap:anywhere;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden}
        @media print{.controls{display:none}body{margin:0}}
    </style>
</head>
<body>
    <header class="controls">
        <h1>Student ID cards</h1>
        <a href="{{ route('students.index') }}">Back to students</a>
        @if($student === null)
            <form method="GET" action="{{ route('students.id-cards') }}">
                <label>Section <select name="section_id" required>
                    <option value="">Choose a section</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->id }}" @selected((string) ($input['section_id'] ?? '') === (string) $section->id)>{{ $section->academicClass?->name }} / {{ $section->name }}</option>
                    @endforeach
                </select></label>
                <button type="submit">Preview cards</button>
            </form>
        @endif
        @if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        @if($cards->isNotEmpty())
            <p>{{ $cards->count() }} card(s). Print at 100% scale. Cards do not contain phone numbers or identity documents.</p>
            <button type="button" onclick="window.print()">Print cards</button>
        @elseif(isset($input['section_id']))
            <p>No active students in this section.</p>
        @endif
    </header>
    <main>
        @foreach($cards as $card)
            <article class="card">
                <b>{{ $academy->name }}</b>
                <h2>{{ $card->name }}</h2>
                <p>Student ID: <strong>{{ $card->roll_number }}</strong></p>
                <p>{{ $card->academicClass?->name ?? 'Unassigned' }}{{ $card->section ? ' / '.$card->section->name : '' }}</p>
            </article>
        @endforeach
    </main>
</body>
</html>
