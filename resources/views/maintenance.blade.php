<!doctype html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <link rel="icon" type="image/svg+xml" href="/ais-logo.svg">
    <title>System Maintenance · AIS</title>
    @include('partials.accent-preload')
    <script>(function(){const theme=localStorage.getItem('theme')??'light';document.documentElement.classList.toggle('light',theme!=='dark')})();</script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/ais-design-system.css') }}" rel="stylesheet">
    <link href="{{ asset('css/ais-liquid-glass.css') }}?v={{ filemtime(public_path('css/ais-liquid-glass.css')) }}" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html,body{min-height:100%;margin:0}
        body{min-height:100vh;display:grid;place-items:center;padding:26px;color:var(--ais-text);background:var(--ais-bg);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .maintenance-shell{width:min(100%,560px);padding:clamp(26px,6vw,48px);border:1px solid var(--ais-border);border-radius:var(--ais-radius-lg);background:var(--ais-surface)}
        .maintenance-brand{display:flex;justify-content:center;margin-bottom:26px;text-decoration:none}
        .maintenance-icon{width:56px;height:56px;display:grid;place-items:center;margin:0 auto 20px;border:1px solid color-mix(in srgb,var(--ais-warning) 34%,var(--ais-border));border-radius:var(--ais-radius-md);background:color-mix(in srgb,var(--ais-warning) 12%,var(--ais-surface));color:var(--ais-warning);font-size:24px}
        .maintenance-kicker{margin:0 0 10px;color:var(--ais-text-muted);font-size:10px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;text-align:center}
        .maintenance-shell h1{margin:0;font-size:clamp(24px,4vw,32px);font-weight:660;letter-spacing:-.03em;text-align:center}
        .maintenance-intro{max-width:420px;margin:13px auto 0;color:var(--ais-text-muted);font-size:13px;line-height:1.7;text-align:center}
        .maintenance-message{margin:20px 0 0;padding:13px 15px;border:1px solid var(--ais-border);border-radius:var(--ais-radius-md);background:var(--ais-surface-secondary);font-size:12px;line-height:1.65;text-align:left}
        .maintenance-expected{margin:20px 0 0;color:var(--ais-text-muted);font-size:11px;text-align:center}
        .maintenance-expected strong{display:block;margin-top:5px;color:var(--ais-text);font-size:14px;font-variant-numeric:tabular-nums}
        .maintenance-actions{display:flex;justify-content:center;gap:10px;margin-top:24px}
        .maintenance-button{display:inline-flex;align-items:center;gap:8px;min-height:38px;padding:9px 15px;color:var(--ais-text);border:1px solid var(--ais-border-strong);border-radius:var(--ais-radius-md);background:var(--ais-surface);font-size:12px;font-weight:560;cursor:pointer}
        .maintenance-button:hover{border-color:var(--ais-text-muted);background:var(--ais-surface-secondary)}
        .maintenance-button:focus-visible{outline:2px solid var(--ais-accent);outline-offset:2px}
        @media(max-width:520px){body{padding:15px}.maintenance-shell{padding:26px 20px}}
    </style>
</head>
<body>
    <main class="maintenance-shell" aria-labelledby="maintenanceTitle">
        <a class="maintenance-brand" href="{{ route('login') }}" aria-label="AIS home"><x-ais-logo style="--ais-logo-title:var(--ais-maintenance-text);--ais-logo-subtitle:var(--ais-maintenance-muted)" /></a>
        <div class="maintenance-icon" aria-hidden="true"><i class="bi bi-tools"></i></div>
        <p class="maintenance-kicker">System Maintenance</p>
        <h1 id="maintenanceTitle">AIS is temporarily unavailable</h1>
        <p class="maintenance-intro">We're currently performing scheduled maintenance to improve the system.</p>
        @if($maintenanceSetting->message)<p class="maintenance-message">{{ $maintenanceSetting->message }}</p>@endif
        @if($maintenanceSetting->expected_end_at)
            <p class="maintenance-expected">Expected to be available again<strong>{{ $maintenanceSetting->expected_end_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }} {{ strtoupper(config('app.timezone')) }}</strong></p>
        @endif
        <div class="maintenance-actions"><button type="button" class="maintenance-button" onclick="window.location.reload()"><i class="bi bi-arrow-clockwise"></i>Refresh Status</button></div>
    </main>
</body>
</html>
