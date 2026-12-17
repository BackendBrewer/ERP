<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Student ID verification</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f0f3f6; color: #142a40; font: 1rem/1.55 system-ui, sans-serif; }
        main { width: min(100% - 2rem, 28rem); margin: 10vh auto 2rem; border-top: 5px solid #c99848; border-radius: 1rem; padding: clamp(1.1rem, 5vw, 2rem); background: #fffdf8; box-shadow: 0 10px 44px #152c451c; overflow-wrap: anywhere; }
        h1 { font-size: 1.8rem; line-height: 1.16; margin: .65rem 0; letter-spacing: -.025em; }
        .badge { color: #175b42; background: #e4f1e7; padding: .35rem .7rem; border-radius: 2rem; font-weight: 700; font-size: .85rem; }
        .badge.invalid { color: #8b2e39; background: #faeced; }
        dl { display: grid; grid-template-columns: 1fr 1fr; gap: .85rem; border-block: 1px solid #e3d5ba; padding-block: 1rem; }
        dt { color: #485a6a; font-size: .8rem; font-weight: 700; }
        dd { margin: .2rem 0 0; font-weight: 800; }
        .note { color: #485a6a; font-size: .88rem; }
    </style>
</head>
<body>
<main>
    @if($academyName)
        <span class="badge">Active record</span>
        <h1>Student ID verified</h1>
        <p>{{ $academyName }}</p>
        <dl>
            <div><dt>Student initials</dt><dd>{{ $initials }}</dd></div>
            <div><dt>Roll number ends in</dt><dd>{{ $rollEnding }}</dd></div>
        </dl>
        <p class="note">Match these details against the printed card. This verifies the academy record, not the identity of whoever presents the card.</p>
    @else
        <span class="badge invalid">Not verified</span>
        <h1>Could not verify student ID</h1>
        <p>Scan the printed QR again or contact the issuing academy.</p>
    @endif
</main>
</body>
</html>
