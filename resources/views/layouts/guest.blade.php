<!doctype html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <link rel="icon" type="image/svg+xml" href="/ais-logo.svg">
    <title>{{ $title ?? 'Agent Inventory System' }}</title>
    @include('partials.accent-preload')
    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme') ?? @json(session('theme', 'light'));
            document.documentElement.classList.toggle('light', savedTheme !== 'dark');
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/ais-design-system.css') }}" rel="stylesheet">
    <link href="{{ asset('css/ais-auth.css') }}" rel="stylesheet">
    <link href="{{ asset('css/ais-liquid-glass.css') }}?v={{ filemtime(public_path('css/ais-liquid-glass.css')) }}" rel="stylesheet">
</head>
<body class="ais-auth-page ais-auth-login">
    <main class="shell">
        <aside class="visual" aria-label="AIS account recovery">
            <div class="ais-editorial-label">AIS <span>·</span> Account access</div>
            <div class="hero">
                <h1>Get back to work.</h1>
                <p>Securely restore access to your inventory and operations workspace.</p>
            </div>
            <div class="trust"><span>ONE SYSTEM · A CLEARER WAY TO WORK</span></div>
        </aside>
        <section class="form-side">
            <a class="ais-auth-brand" href="{{ route('login') }}" style="margin-bottom:26px"><x-ais-logo /></a>
            @if($errors->any())
                <div class="alert error" role="alert">{{ $errors->first() }}</div>
            @endif
            @yield('content')
        </section>
    </main>
</body>
</html>
