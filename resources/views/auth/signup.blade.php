<!doctype html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="/ais-logo.svg">
    <title>Create Agent Account | Agent Inventory System</title>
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
        <div><h1>Start your Agent workspace.</h1><p>Agent registration is open for new agents. Staff accounts use a separate Staff ID activation process controlled by Admin.</p><div class="feature"><i class="bi bi-bag-check"></i><div><strong>Browse & order</strong><span>View products, manage cart, place orders and track progress.</span></div></div><div class="feature"><i class="bi bi-wallet2"></i><div><strong>Payments & receipts</strong><span>Submit payment proof, use PayLater where available and view receipts.</span></div></div><div class="feature"><i class="bi bi-person-vcard"></i><div><strong>Agent profile</strong><span>Maintain your profile and assigned consultant details.</span></div></div></div>
        <div class="notice"><i class="bi bi-info-circle me-1"></i> Staff registration is not available here. Staff must use the Staff ID activation form.</div>
    </section>

    <section class="form-side">
        <h2>Create Agent account</h2>
        <p class="subtitle">Complete your details to access the Agent workspace.</p>
        @if($errors->any())<div class="alert"><i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first() }}</div>@endif

        <div class="agent-chip"><i class="bi bi-person"></i><span>Account Type: Agent</span></div>

        <form method="POST" action="{{ route('signup.submit') }}">
            @csrf
            <div class="grid">
                <div class="field"><label for="name">Full name</label><div class="input-wrap"><i class="bi bi-person"></i><input id="name" name="name" value="{{ old('name') }}" maxlength="255" placeholder="Your full name" autocomplete="name" required></div></div>
                <div class="field"><label for="phone">Phone</label><div class="input-wrap"><i class="bi bi-telephone"></i><input id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="0123456789" autocomplete="tel"></div></div>
                <div class="field full"><label for="email">Email address</label><div class="input-wrap"><i class="bi bi-envelope"></i><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email" required></div></div>
                <div class="field"><label for="password">Password</label><div class="input-wrap"><i class="bi bi-lock"></i><input id="password" type="password" name="password" minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password" required><button class="toggle-password" type="button" data-toggle-password="password"><i class="bi bi-eye"></i></button></div></div>
                <div class="field"><label for="password_confirmation">Confirm password</label><div class="input-wrap"><i class="bi bi-shield-lock"></i><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" placeholder="Repeat password" autocomplete="new-password" required><button class="toggle-password" type="button" data-toggle-password="password_confirmation"><i class="bi bi-eye"></i></button></div></div>
            </div>
            <button class="submit" type="submit">Create Agent Account <i class="bi bi-arrow-right ms-1"></i></button>
        </form>
        <div class="login">Already have an account? <a href="{{ route('login') }}">Sign in</a> · Staff? <a href="{{ route('staff.setup') }}">Activate with Staff ID</a></div>
    </section>
</div>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.togglePassword);const show=input.type==='password';input.type=show?'text':'password';button.innerHTML='<i class="bi bi-eye'+(show?'-slash':'')+'"></i>';}));
</script>
</body>
</html>
