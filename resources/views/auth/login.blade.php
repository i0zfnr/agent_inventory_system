<!doctype html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="/ais-logo.svg">
    <title>Sign In | Agent Inventory System</title>
    @include('partials.accent-preload')
    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme') ?? @json(session('theme', 'light'));
            document.documentElement.classList.toggle('light', savedTheme !== 'dark');
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *{box-sizing:border-box}html,body{min-height:100%}body{margin:0;min-height:100vh;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#1a1e23;background:#f4f3ef;padding:24px;display:grid;place-items:center}
        .shell{width:min(1120px,100%);min-height:660px;display:grid;grid-template-columns:1.05fr .95fr;overflow:hidden;border:1px solid #dfddd4;border-radius:10px;background:#fffefa}
        .visual{padding:42px;display:flex;flex-direction:column;justify-content:space-between;background:#efeee8;border-right:1px solid #dfddd4}
        .form-side{padding:46px 52px;display:flex;flex-direction:column;justify-content:center}
        @media(max-width:850px){body{padding:14px}.shell{grid-template-columns:1fr;max-width:560px;min-height:auto}.visual{display:none}.form-side{padding:36px 26px}}
    </style>
    <link href="{{ asset('css/ais-design-system.css') }}?v={{ filemtime(public_path('css/ais-design-system.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/ais-auth.css') }}?v={{ filemtime(public_path('css/ais-auth.css')) }}" rel="stylesheet">
</head>
<body class="ais-auth-page ais-auth-login">
@php($initialRole = old('role', request('role') === 'staff' ? 'staff' : 'agent'))
<div class="shell">
    <section class="visual" aria-hidden="true">
        <div class="ais-editorial-label">Agent Inventory System</div>
        <div class="hero">
            <span class="eyebrow"><i class="bi bi-box-seam"></i> Inventory operations</span>
            <h1>Manage products, orders and agents with clarity.</h1>
            <p>A single workspace for inventory, order processing, payment verification, receipts, agent management and reports.</p>
        </div>
        <div class="trust"><span><i class="bi bi-shield-check"></i> Role-based access</span><span><i class="bi bi-lock"></i> Secure sessions</span></div>
    </section>

    <section class="form-side">
        <x-ais-logo style="margin-bottom:26px" />
        <h2>Welcome back</h2>
        <p class="subtitle">Choose your workspace, then sign in securely.</p>

        @if(session('success'))<div class="alert success"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert error"><i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert error"><i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('login.submit') }}" id="loginForm">
            @csrf
            <input type="hidden" id="loginRole" name="role" value="{{ $initialRole }}">

            <div class="role-picker" id="rolePicker">
                <label class="role-option"><input type="radio" data-role-option value="agent" {{ $initialRole === 'agent' ? 'checked' : '' }}><span class="role-card"><i class="bi bi-person"></i><span><strong>Agent</strong><span>Orders, products & payments</span></span></span></label>
                <label class="role-option"><input type="radio" data-role-option value="staff" {{ $initialRole === 'staff' ? 'checked' : '' }}><span class="role-card"><i class="bi bi-person-badge"></i><span><strong>Staff</strong><span>Operations & inventory</span></span></span></label>
            </div>

            <div class="admin-link" id="adminLink"><button type="button" id="adminModeBtn"><i class="bi bi-shield-lock me-1"></i>Administrator sign in</button></div>
            <div class="admin-mode {{ $initialRole === 'admin' ? 'show' : '' }}" id="adminMode"><span><i class="bi bi-shield-check me-1"></i>Administrator access</span><button type="button" id="leaveAdminBtn">Back to Agent / Staff</button></div>
            <div class="field"><label for="email">Email address</label><div class="input-wrap"><i class="bi bi-envelope"></i><input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email" required autofocus></div></div>
            <div class="field"><label for="password">Password</label><div class="input-wrap"><i class="bi bi-lock"></i><input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button class="toggle-password" type="button" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye"></i></button></div></div>
            <div class="row-meta"><label class="remember"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Remember me</label><a href="{{ route('password.request') }}">Forgot password?</a></div>
            <button class="submit" type="submit">Sign In <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

        <div class="account-link" id="agentSignup">New Agent? <a href="{{ route('signup') }}">Create Agent account</a></div>
        <div class="account-link" id="staffSetup" style="display:none">First time Staff? <a href="{{ route('staff.setup') }}">Activate account with Staff ID</a></div>
        <div class="security"><i class="bi bi-lock-fill"></i> Administrator accounts are managed internally.</div>
    </section>
</div>
<script>
const roleInput=document.getElementById('loginRole');
const rolePicker=document.getElementById('rolePicker'), adminLink=document.getElementById('adminLink'), adminMode=document.getElementById('adminMode');
const agentSignup=document.getElementById('agentSignup'), staffSetup=document.getElementById('staffSetup');

function setRole(role){
    roleInput.value=role;
    document.querySelectorAll('[data-role-option]').forEach(el=>el.checked=el.value===role);
    const isAdmin=role==='admin';
    rolePicker.style.display=isAdmin?'none':'grid';
    adminLink.style.display=isAdmin?'none':'flex';
    adminMode.classList.toggle('show',isAdmin);
    agentSignup.style.display=role==='agent'?'block':'none';
    staffSetup.style.display=role==='staff'?'block':'none';
}
document.querySelectorAll('[data-role-option]').forEach(el=>el.addEventListener('change',()=>setRole(el.value)));
document.getElementById('adminModeBtn').addEventListener('click',()=>setRole('admin'));
document.getElementById('leaveAdminBtn').addEventListener('click',()=>setRole('agent'));
setRole(roleInput.value || 'agent');

document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.togglePassword);
    const show = input.type === 'password'; input.type = show ? 'text' : 'password';
    button.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '"></i>';
}));
</script>
</body>
</html>
