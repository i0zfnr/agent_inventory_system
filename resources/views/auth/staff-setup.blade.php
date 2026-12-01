<!doctype html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="/ais-logo.svg">
    <title>Staff Account Setup | Agent Inventory System</title>
    @include('partials.accent-preload')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *{box-sizing:border-box}html,body{min-height:100%}body{margin:0;min-height:100vh;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#1a1e23;background:#f4f3ef;padding:24px;display:grid;place-items:center}
        .shell{width:min(1160px,100%);display:grid;grid-template-columns:.92fr 1.08fr;overflow:hidden;border:1px solid #dfddd4;border-radius:10px;background:#fffefa}
        .visual{padding:42px;display:flex;flex-direction:column;justify-content:space-between;background:#efeee8;border-right:1px solid #dfddd4}
        .form-side{padding:44px 48px}
        @media(max-width:860px){body{padding:14px}.shell{grid-template-columns:1fr;max-width:600px}.visual{display:none}.form-side{padding:34px 22px}}
    </style>
    <link href="{{ asset('css/ais-design-system.css') }}?v=20261006" rel="stylesheet">
    <link href="{{ asset('css/ais-auth.css') }}?v=20261006" rel="stylesheet">
</head>
<body class="ais-auth-page">
<div class="shell">
    <section class="visual" aria-hidden="true">
        <x-ais-logo />
        <div><h1>Activate your Staff workspace.</h1><p>Staff accounts cannot be registered from the normal Sign Up page. Use the one-time Staff ID issued by your administrator.</p><div class="step"><b>1</b><div><strong>Enter Staff ID</strong><span>Use the Staff ID supplied by Admin.</span></div></div><div class="step"><b>2</b><div><strong>Complete your details</strong><span>Set your name, email, phone number and secure password in one form.</span></div></div><div class="step"><b>3</b><div><strong>Start working</strong><span>The Staff ID is locked to your new account after activation.</span></div></div></div>
        <div class="notice"><i class="bi bi-shield-check me-1"></i> Each Staff ID can only activate one Staff account and is validated by the server.</div>
    </section>

    <section class="form-side">
        <h2>Staff account setup</h2>
        <p class="subtitle">Enter your Staff ID together with your login and profile details.</p>
        @if($errors->any())<div class="alert"><i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first() }}</div>@endif
        <div class="staff-chip"><i class="bi bi-person-badge"></i><span>Account Type: Staff</span></div>

        <form method="POST" action="{{ route('staff.setup.submit') }}">
            @csrf
            <div class="grid">
                <div class="field full"><label for="staff_id">Staff ID</label><div class="input-wrap"><i class="bi bi-key"></i><input id="staff_id" name="staff_id" value="{{ old('staff_id') }}" maxlength="64" placeholder="Enter Staff ID issued by Admin" autocomplete="off" required autofocus></div></div>
                <div class="field"><label for="name">Full name</label><div class="input-wrap"><i class="bi bi-person"></i><input id="name" name="name" value="{{ old('name') }}" maxlength="255" placeholder="Your full name" autocomplete="name" required></div></div>
                <div class="field"><label for="phone">Phone</label><div class="input-wrap"><i class="bi bi-telephone"></i><input id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="0123456789" autocomplete="tel"></div></div>
                <div class="field full"><label for="email">Staff email</label><div class="input-wrap"><i class="bi bi-envelope"></i><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="staff@example.com" autocomplete="email" required></div></div>
                <div class="field"><label for="password">Password</label><div class="input-wrap"><i class="bi bi-lock"></i><input id="password" type="password" name="password" minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password" required><button class="toggle-password" type="button" data-toggle-password="password"><i class="bi bi-eye"></i></button></div></div>
                <div class="field"><label for="password_confirmation">Confirm password</label><div class="input-wrap"><i class="bi bi-shield-lock"></i><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" placeholder="Repeat password" autocomplete="new-password" required><button class="toggle-password" type="button" data-toggle-password="password_confirmation"><i class="bi bi-eye"></i></button></div></div>
            </div>
            <button class="submit" type="submit">Activate Staff Account <i class="bi bi-arrow-right ms-1"></i></button>
        </form>
        <div class="login">Already activated? <a href="{{ route('login', ['role' => 'staff']) }}">Sign in as Staff</a> · Not Staff? <a href="{{ route('signup') }}">Agent Sign Up</a></div>
    </section>
</div>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.togglePassword);const show=input.type==='password';input.type=show?'text':'password';button.innerHTML='<i class="bi bi-eye'+(show?'-slash':'')+'"></i>';}));
</script>
</body>
</html>
