@php
    [$title, $description] = match ($status) {
        400 => ['Request could not be read', 'Open the page again and check the information you entered.'],
        401 => ['Sign in required', 'Sign in to continue to the academy portal.'],
        403 => ['Access restricted', 'Your account does not have permission to open this page.'],
        404 => ['Page not found', 'The page may have moved or the record may no longer be available.'],
        405 => ['Action unavailable', 'Open this feature from the portal to continue.'],
        409 => ['This action is unavailable', 'The record may already be processed or locked. Open the latest version from the portal.'],
        419 => ['Session expired', 'Open the page again before submitting your changes.'],
        422 => ['Check your information', 'Review the form and try again.'],
        429 => ['Too many requests', 'Wait a moment before trying again.'],
        503 => ['Portal temporarily unavailable', 'Please try again shortly.'],
        default => $status >= 500
            ? ['Something went wrong', 'The portal could not complete this request. Please try again shortly.']
            : ['Request could not be completed', 'Return to the portal and try again.'],
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('msz-mark.svg') }}">
    <title>{{ $title }} | MSZ ERP</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: 1.25rem; font: 1rem/1.55 'Segoe UI', sans-serif; color: #162525; background: #f6f7f4; }
        main { width: min(100%, 36rem); padding: clamp(1.5rem, 6vw, 3rem); border: 1px solid #dce6e1; border-radius: 1rem; border-top: .3rem solid #0f766e; background: #fff; }
        .status { color: #0f6c61; font-size: .9rem; font-weight: 700; letter-spacing: .08em; }
        h1 { margin: .6rem 0; font-size: clamp(1.85rem, 5vw, 3rem); line-height: 1.12; letter-spacing: -.035em; }
        p { margin: 0 0 1.5rem; color: #526663; }
        nav { display: flex; flex-wrap: wrap; align-items: center; gap: .8rem; }
        a { padding: .6rem .9rem; color: #0f6c61; border-radius: .65rem; }
        .primary { background: #0f6c61; color: #fff; font-weight: 700; text-decoration: none; }
        a:focus-visible { outline: 2px solid #0f6c61; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <span class="status">MSZ ERP / {{ $status }}</span>
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
        <nav aria-label="Continue in MSZ ERP">
            <a class="primary" href="{{ route('dashboard') }}">Go to dashboard</a>
            <a href="{{ url('/') }}">Home</a>
        </nav>
    </main>
</body>
</html>
