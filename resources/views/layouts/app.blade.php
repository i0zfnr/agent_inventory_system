<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/ais-logo.svg">
    <title>{{ $title ?? 'Agent Inventory System' }}</title>

    @include('partials.accent-preload')

    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme') ?? @json(session('theme', 'light'));
            if (savedTheme !== 'dark') document.documentElement.classList.add('light');
            if (localStorage.getItem('sidebarCollapsed') === '1') document.documentElement.classList.add('sidebar-collapsed');
        })();
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --bg-main: var(--ais-bg, #0a0d11);
            --text-main: var(--ais-text, #e7ebf0);
            --text-muted: var(--ais-text-muted, #8792a0);
            --surface: var(--ais-surface, #101419);
            --surface-strong: var(--ais-surface-elevated, #1a2029);
            --surface-hover: color-mix(in srgb, var(--ais-text, #e7ebf0) 5%, transparent);
            --glass-border: var(--ais-border, #222932);
            --input-bg: var(--ais-surface-secondary, #151a21);
            --input-border: var(--ais-border-strong, #2f3843);
            --accent: var(--ais-accent, #2f6bea);
            --accent-2: var(--ais-accent-hover, #255ad0);
            --success: var(--ais-success, #4cc38a);
            --warning: var(--ais-warning, #d9a441);
            --danger: var(--ais-danger, #e0717c);
            --sidebar-width: 248px;
            --sidebar-collapsed-width: 76px;
            --sidebar-gap: 0px;
            --shadow: 0 1px 2px rgba(0,0,0,.28);
        }
        html { min-height: 100%; background: var(--ais-bg, #0a0d11); }
        *, *::before, *::after { scrollbar-width: thin; scrollbar-color: color-mix(in srgb, var(--ais-text-muted, #8792a0) 34%, transparent) transparent; box-sizing: border-box; }
        *::-webkit-scrollbar { width: 7px; height: 7px; }
        *::-webkit-scrollbar-track { background: transparent; }
        *::-webkit-scrollbar-thumb { background: color-mix(in srgb, var(--ais-text-muted, #8792a0) 28%, transparent); border-radius: 999px; }
        body { min-height: 100vh; margin: 0; color: var(--ais-text, #e7ebf0); background: var(--ais-bg, #0a0d11); font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; overflow-x: hidden; }
        a { text-underline-offset: 3px; }
        a[href], button:not(:disabled), summary, select:not(:disabled), label[for],
        input[type="checkbox"]:not(:disabled), input[type="radio"]:not(:disabled),
        [role="button"]:not([aria-disabled="true"]), [role="tab"], [role="switch"] { cursor: pointer; }
        :disabled, [aria-disabled="true"] { cursor: not-allowed; }
        h1,h2,h3,h4,h5,h6 { letter-spacing: -.02em; }
        .muted { color: var(--ais-text-muted, #8792a0) !important; }
        #themeToggle i { display: inline-block; transition: transform .2s ease; }
        #themeToggle:hover i { transform: rotate(-12deg); }

        /* Layout shell - visuals owned by ais-design-system.css */
        .glass { position: relative; background: var(--ais-surface, #101419); border: 1px solid var(--ais-border, #222932); border-radius: 10px; }
        .glass::before { display: none; }
        .sidebar { position: fixed; inset: 0 auto 0 0; width: var(--sidebar-width); display: flex; flex-direction: column; padding: 16px 12px 14px; z-index: 1040; overflow: hidden; background: var(--ais-surface, #101419); border-right: 1px solid var(--ais-border, #222932); transition: width .22s cubic-bezier(.22,1,.36,1), transform .22s ease; }
        .brand { display: flex; align-items: center; min-height: 56px; gap: 11px; padding: 3px 8px 13px; overflow: hidden; }
        .brand-toggle { width: 100%; color: inherit; text-align: left; background: transparent; border: 1px solid transparent; border-radius: 6px; cursor: pointer; }
        .brand-toggle:hover { background: var(--ais-surface-secondary, #151a21); }
        .brand-toggle:focus-visible { outline: 2px solid var(--ais-accent, #2f6bea); outline-offset: 2px; }
        .sidebar .brand-toggle .ais-logo-wordmark__copy { max-width: 180px; overflow: hidden; opacity: 1; transform: translateX(0); transition: max-width .22s cubic-bezier(.22,1,.36,1), opacity .17s ease, transform .22s cubic-bezier(.22,1,.36,1); }
        .sidebar-divider { height: 1px; margin: 3px 8px 9px; background: var(--ais-border, #222932); }
        .navs { flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden; padding: 0 2px 8px; scrollbar-width: none; }
        .navs::-webkit-scrollbar { display: none; }
        .nav-section { margin: 14px 9px 4px; color: var(--ais-text-muted, #8792a0); font-size: 10px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
        .sidebar .nav-link { display: grid; grid-template-columns: 22px minmax(0, 1fr); align-items: center; gap: 10px; min-height: 38px; margin: 1px 0; padding: 8px 10px; color: var(--ais-text-secondary, #a4aebb); border: 1px solid transparent; border-radius: 6px; font-size: 13px; font-weight: 520; line-height: 1.2; text-decoration: none; white-space: nowrap; transition: color .14s ease, background-color .14s ease, border-color .14s ease; }
        .nav-icon { width: 22px; height: 22px; display: inline-grid; place-items: center; color: var(--ais-text-muted, #8792a0); font-size: 14px; }
        .nav-icon i { width: auto !important; flex: none !important; color: inherit !important; font-size: 14px !important; line-height: 1; }
        .nav-icon-blue,.nav-icon-cyan,.nav-icon-green,.nav-icon-amber,.nav-icon-violet,.nav-icon-pink,.nav-icon-red,.nav-icon-indigo,.nav-icon-slate { color: var(--ais-text-muted, #8792a0); }
        .sidebar .nav-link .nav-label { min-width: 0; overflow: hidden; text-overflow: ellipsis; opacity: 1; transform: translateX(0); transition: opacity .15s ease, transform .22s cubic-bezier(.22,1,.36,1); }
        .sidebar .nav-link:hover { color: var(--ais-text, #e7ebf0); background: var(--ais-surface-secondary, #151a21); }
        .sidebar .nav-link.active { color: var(--ais-accent-text, #8fb4ff); background: var(--ais-primary-soft, rgba(47,107,234,.12)); box-shadow: inset 2px 0 0 var(--ais-accent, #2f6bea); }
        .sidebar .nav-link.active .nav-icon { color: var(--ais-accent, #2f6bea); }
        .notification-badge { margin-left: auto; min-width: 20px; height: 20px; padding: 0 6px; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px; color: var(--ais-accent-text, #8fb4ff); background: var(--ais-primary-soft, rgba(47,107,234,.12)); border: 1px solid var(--ais-accent-border, rgba(47,107,234,.4)); font-size: 10px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .sidebar-footer { flex: 0 0 auto; padding: 9px 2px 0; border-top: 1px solid var(--ais-border, #222932); }
        .logout-btn { width: 100%; min-height: 38px; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .logout-btn span { max-width: 70px; overflow: hidden; opacity: 1; transition: max-width .22s cubic-bezier(.22,1,.36,1), opacity .15s ease; white-space: nowrap; }

        .main { min-height: 100vh; margin-left: var(--sidebar-width); padding: 18px 26px 34px; transition: margin-left .22s cubic-bezier(.22,1,.36,1); }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--ais-border, #222932); }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .topbar-copy { min-width: 0; }
        .topbar-kicker { color: var(--ais-text-muted, #8792a0); font-size: 11px; margin-bottom: 2px; }
        .topbar-title { margin: 0; font-size: clamp(20px, 1.6vw, 26px); font-weight: 660; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .topbar-actions { display: flex; align-items: center; gap: 8px; }
        .icon-btn { width: 38px; height: 38px; display: inline-grid; place-items: center; padding: 0; border-radius: 6px; }
        .mobile-sidebar-toggle { display: none; }

        .page-card { padding: 20px; }
        .page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
        .page-title { margin: 0; font-size: 22px; font-weight: 660; }
        .page-subtitle { margin: 5px 0 0; color: var(--ais-text-muted, #8792a0); font-size: 12px; }
        .section-title { font-size: 15px; font-weight: 620; }
        .stat { min-height: 106px; padding: 16px; }
        .stat .muted { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 520; }
        .stat .muted i { color: var(--ais-text-muted, #8792a0); font-size: 16px; }
        .stat h2, .stat h3 { margin: 12px 0 0; font-size: 22px; font-weight: 640; }

        .table-responsive { border-radius: 0; }
        .table { margin-bottom: 0; }
        .table > :not(caption) > * > * { padding: .7rem .68rem; }
        .status-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 7px; border-radius: 4px; font-size: 10px; font-weight: 600; text-transform: capitalize; border: 1px solid transparent; font-variant-numeric: tabular-nums; }
        .badge-soft { border-radius: 4px; font-weight: 560; }
        .empty-state { padding: 34px 18px; text-align: center; color: var(--ais-text-muted, #8792a0); }
        .empty-state i { display: block; margin-bottom: 10px; font-size: 24px; color: var(--ais-text-muted, #8792a0); }

        .notification-top { position: relative; }
        .topbar-badge { position: absolute; top: -5px; right: -5px; min-width: 18px; height: 18px; padding: 0 5px; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px; color: #fff; background: var(--ais-danger, #e0717c); border: 2px solid var(--ais-surface, #101419); font-size: 9px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .topbar-badge.empty { opacity: 0; pointer-events: none; }
        .user-chip { min-width: 0; display: flex; align-items: center; gap: 9px; padding: 6px 10px 6px 6px; color: var(--ais-text, #e7ebf0); text-decoration: none; border: 1px solid var(--ais-border, #222932); border-radius: 6px; background: var(--ais-surface, #101419); }
        .user-chip:hover { color: var(--ais-text, #e7ebf0); border-color: var(--ais-border-strong, #2f3843); }
        .user-chip-avatar { position: relative; overflow: hidden; width: 30px; height: 30px; display: grid; place-items: center; flex: 0 0 30px; border-radius: 4px; color: #fff; background: var(--ais-accent, #2f6bea); font-size: 11px; font-weight: 700; }
        .user-chip-avatar img, .account-menu-avatar img, .profile-avatar img, .user-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; border-radius: inherit; }
        .user-chip-copy { min-width: 0; line-height: 1.1; }
        .user-chip-copy strong { display: block; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11px; }
        .user-chip-copy small { display: block; margin-top: 3px; color: var(--ais-text-muted, #8792a0); font-size: 9px; }
        .topbar-dropdown { position: relative; }
        .topbar-menu { width: min(380px, calc(100vw - 24px)); max-height: min(470px, calc(100vh - 90px)); overflow-y: auto; padding: 8px; color: var(--ais-text, #e7ebf0); background: var(--ais-surface-elevated, #1a2029); border: 1px solid var(--ais-border, #222932); border-radius: 6px; box-shadow: 0 14px 36px rgba(0,0,0,.22); }
        .notification-menu { max-height: min(470px, calc(100vh - 90px)); overflow-y: auto; }
        .topbar-menu .dropdown-header { color: var(--ais-text-muted, #8792a0); }
        .notification-entry { display: flex; gap: 10px; align-items: flex-start; padding: 10px; border-radius: 6px; color: var(--ais-text, #e7ebf0); text-decoration: none; white-space: normal; }
        .notification-entry:hover, .notification-entry:focus { color: var(--ais-text, #e7ebf0); background: var(--ais-surface-secondary, #151a21); }
        .notification-entry.is-unread { background: var(--ais-primary-soft, rgba(47,107,234,.12)); }
        .notification-entry .notification-dot { flex: 0 0 8px; width: 8px; height: 8px; margin-top: 6px; border-radius: 50%; background: var(--ais-accent, #2f6bea); }
        .notification-entry .notification-message { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; font-size: 12px; line-height: 1.4; }
        .notification-category { display: inline-block; margin-bottom: 4px; padding: 2px 6px; color: var(--ais-text-muted, #8792a0); background: var(--ais-surface-secondary, #151a21); border: 1px solid var(--ais-border, #222932); border-radius: 4px; font-size: 9px; font-weight: 600; }
        .notification-entry time { display: block; margin-top: 4px; color: var(--ais-text-muted, #8792a0); font-size: 10px; }
        .notification-row { display: flex; align-items: flex-start; gap: 8px; padding: 4px 0; }
        .notification-row .notification-entry { flex: 1; min-width: 0; }
        .notification-mark-read { flex: 0 0 auto; margin: 9px 7px 0 0; padding: 2px 0; color: var(--ais-accent-text, #8fb4ff); background: none; border: 0; font-size: 10px; white-space: nowrap; }
        .notification-mark-read:hover, .notification-mark-read:focus-visible { color: var(--ais-text, #e7ebf0); text-decoration: underline; }
        .notification-mark-read:focus-visible { outline: 2px solid var(--ais-accent, #2f6bea); outline-offset: 3px; border-radius: 3px; }
        .notification-entry.is-read { opacity: .82; }
        .notification-unread-label { white-space: nowrap; }
        .notification-menu-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 2px 8px 8px; }
        .notification-menu-heading { min-width: 0; }
        .notification-mark-all { padding: 2px 0; color: var(--ais-accent-text, #8fb4ff); background: none; border: 0; font-size: 10px; font-weight: 600; white-space: nowrap; }
        .notification-mark-all:hover, .notification-mark-all:focus-visible { color: var(--ais-text, #e7ebf0); text-decoration: underline; }
        .notification-mark-all:focus-visible { outline: 2px solid var(--ais-accent, #2f6bea); outline-offset: 3px; border-radius: 3px; }
        .account-menu-avatar { position: relative; width: 38px; height: 38px; display: grid; flex: 0 0 38px; place-items: center; overflow: hidden; border-radius: 6px; color: #fff; background: var(--ais-accent, #2f6bea); font-weight: 700; }
        .user-avatar { position: relative; overflow: hidden; }
        .account-menu { width: 220px; }
        .account-menu .dropdown-item { display: flex; align-items: center; gap: 9px; min-height: 38px; color: var(--ais-text-secondary, #a4aebb); border-radius: 6px; }
        .account-menu .dropdown-item:hover, .account-menu .dropdown-item:focus { color: var(--ais-text, #e7ebf0); background: var(--ais-surface-secondary, #151a21); }

        .sidebar-collapsed .sidebar { width: var(--sidebar-collapsed-width); }
        .sidebar-collapsed .main { margin-left: var(--sidebar-collapsed-width); }
        .sidebar-collapsed .brand { justify-content: center; gap: 0; padding-left: 0; padding-right: 0; }
        .sidebar-collapsed .sidebar .brand-toggle .ais-logo-wordmark__copy { max-width: 0; opacity: 0; transform: translateX(-7px); }
        .sidebar-collapsed .sidebar .nav-link { grid-template-columns: 22px 0; gap: 0; padding-left: 10px; padding-right: 10px; }
        .sidebar-collapsed .sidebar .nav-link .nav-label { opacity: 0; transform: translateX(-7px); pointer-events: none; }
        .sidebar-collapsed .sidebar .nav-section { height: 1px; overflow: hidden; margin-top: 13px; margin-bottom: 7px; color: transparent !important; background: var(--ais-border, #222932); }
        .sidebar-collapsed .sidebar .notification-badge { display: none; }
        .sidebar-collapsed .logout-btn { padding-left: 0; padding-right: 0; }
        .sidebar-collapsed .logout-btn span { max-width: 0; opacity: 0; }
        html.ais-compact-tables .table > :not(caption) > * > * { padding-top: .48rem; padding-bottom: .48rem; }

        .sidebar-backdrop { display: none; }
        @media (max-width: 1100px) {
            :root { --sidebar-width: 226px; }
            .main { padding-left: 20px; padding-right: 20px; }
        }
        @media (min-width: 901px) {
            .sidebar, .sidebar.mobile-open { transform: none !important; }
        }
        @media (max-width: 900px) {
            .sidebar, .sidebar-collapsed .sidebar { width: min(286px, calc(100vw - 48px)); transform: translateX(calc(-100% - 24px)); }
            .sidebar.mobile-open { transform: translateX(0); }
            .main, .sidebar-collapsed .main { margin-left: 0; padding: 16px 14px 28px; }
            .mobile-sidebar-toggle { display: inline-grid; }
            .sidebar-collapsed .brand { justify-content: flex-start; gap: 11px; padding-left: 8px; padding-right: 8px; }
            .sidebar-collapsed .sidebar .brand-toggle .ais-logo-wordmark__copy { max-width: 180px; opacity: 1; transform: none; }
            .sidebar-collapsed .sidebar .nav-link { grid-template-columns: 22px minmax(0, 1fr); gap: 10px; padding-left: 10px; padding-right: 10px; }
            .sidebar-collapsed .sidebar .nav-link .nav-label { opacity: 1; transform: none; pointer-events: auto; }
            .sidebar-collapsed .sidebar .nav-section { height: auto; overflow: visible; color: var(--ais-text-muted, #8792a0) !important; background: transparent; }
            .sidebar-collapsed .sidebar .notification-badge { display: inline-flex; }
            .sidebar-collapsed .logout-btn span { max-width: 70px; opacity: 1; }
            .sidebar-backdrop { position: fixed; inset: 0; z-index: 1035; background: rgba(10, 13, 17, .52); }
            .sidebar-backdrop.show { display: block; }
            .topbar { margin-bottom: 15px; }
            .page-header { flex-direction: column; align-items: stretch; }
        }
        @media (max-width: 575.98px) {
            .topbar-actions .btn-label { display: none; }
            .user-chip-copy { display: none; }
            .user-chip { padding-right: 6px; }
            .topbar-dropdown .notification-menu { position: absolute; right: -8px !important; left: auto !important; width: min(380px, calc(100vw - 24px)); }
            .page-card { padding: 15px; }
            .stat { min-height: 94px; padding: 13px; }
            .table > :not(caption) > * > * { padding: .6rem .5rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
    @stack('styles')
    <link href="{{ asset('css/ais-design-system.css') }}?v={{ filemtime(public_path('css/ais-design-system.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/ais-liquid-glass.css') }}?v={{ filemtime(public_path('css/ais-liquid-glass.css')) }}" rel="stylesheet">
    @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'staff'], true))
        <link href="{{ asset('css/ais-role-workspace.css') }}?v={{ filemtime(public_path('css/ais-role-workspace.css')) }}" rel="stylesheet">
    @endif
    @if(auth()->check() && auth()->user()->role === 'agent')
        <link href="{{ asset('css/ais-agent-workspace.css') }}?v={{ filemtime(public_path('css/ais-agent-workspace.css')) }}" rel="stylesheet">
    @endif
</head>
<body class="{{ auth()->check() ? match(auth()->user()->role) { 'agent' => 'agent-workspace-page', 'admin' => 'admin-workspace-page', 'staff' => 'staff-workspace-page', default => '' } : '' }}">
@php
    $currentRole = auth()->user()->role;
    $isAdmin = $currentRole === 'admin';
    $isStaff = $currentRole === 'staff';
    $isAgent = $currentRole === 'agent';
    $roleTitle = match ($currentRole) {
        'admin' => 'System Administrator',
        'staff' => 'Operations Staff',
        default => 'Agent Workspace',
    };
    $active = fn (...$patterns) => request()->routeIs(...$patterns) ? 'active' : '';
@endphp

<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

<aside class="sidebar glass" id="appSidebar" aria-label="Primary navigation">
    <button type="button" class="brand brand-toggle" id="sidebarBrandToggle" aria-label="Collapse sidebar" aria-expanded="true" aria-controls="appSidebar" style="--ais-logo-title:var(--text-main);--ais-logo-subtitle:var(--text-muted)">
        <x-ais-logo :compact="true" />
    </button>
    <div class="sidebar-divider"></div>

    <nav class="navs">
        <div class="nav-section">Main</div>

        @if ($isAdmin)
            <a class="nav-link {{ $active('admin.dashboard') }}" href="{{ route('admin.dashboard') }}" title="Dashboard"><span class="nav-icon"><i class="bi bi-grid-1x2"></i></span><span class="nav-label">Dashboard</span></a>
            <a class="nav-link {{ $active('products.*') }}" href="{{ route('products.index') }}" title="Products"><span class="nav-icon"><i class="bi bi-boxes"></i></span><span class="nav-label">Products</span></a>
            <a class="nav-link {{ $active('inventory*') }}" href="{{ route('inventory') }}" title="Inventory"><span class="nav-icon"><i class="bi bi-box-seam"></i></span><span class="nav-label">Inventory</span></a>
            <a class="nav-link {{ $active('staff.orders*', 'orders.assign') }}" href="{{ route('staff.orders') }}" title="Orders"><span class="nav-icon"><i class="bi bi-bag-check"></i></span><span class="nav-label">Orders</span></a>
            <a class="nav-link {{ $active('staff.payments*', 'payments.review', 'paylater.review', 'payments.proof') }}" href="{{ route('staff.payments') }}" title="Payments / PayLater"><span class="nav-icon"><i class="bi bi-wallet2"></i></span><span class="nav-label">Payments / PayLater</span></a>
            <a class="nav-link {{ $active('receipts*') }}" href="{{ route('receipts') }}" title="Receipts"><span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span><span class="nav-label">Receipts</span></a>
            <a class="nav-link {{ $active('reports', 'admin.activity') }}" href="{{ route('reports') }}" title="Reports"><span class="nav-icon"><i class="bi bi-bar-chart-line"></i></span><span class="nav-label">Reports</span></a>

            <div class="nav-section">Management</div>
            <a class="nav-link {{ $active('admin.agents*', 'profiles.show') }}" href="{{ route('admin.agents') }}" title="Agents"><span class="nav-icon"><i class="bi bi-people"></i></span><span class="nav-label">Agents</span></a>
            <a class="nav-link {{ $active('admin.categories*') }}" href="{{ route('admin.categories') }}" title="Agent Categories"><span class="nav-icon"><i class="bi bi-tags"></i></span><span class="nav-label">Agent Categories</span></a>
            <a class="nav-link {{ $active('admin.consultants*') }}" href="{{ route('admin.consultants') }}" title="Consultants"><span class="nav-icon"><i class="bi bi-headset"></i></span><span class="nav-label">Consultants</span></a>
            <a class="nav-link {{ $active('admin.staff*') }}" href="{{ route('admin.staff') }}" title="Staff"><span class="nav-icon"><i class="bi bi-person-badge"></i></span><span class="nav-label">Staff</span></a>
            <div class="nav-section">Account</div>
            <a class="nav-link {{ $active('profile') }}" href="{{ route('profile') }}" title="My Profile"><span class="nav-icon"><i class="bi bi-person-circle"></i></span><span class="nav-label">My Profile</span></a>
            <a class="nav-link {{ $active('settings*') }}" href="{{ route('settings') }}" title="Settings"><span class="nav-icon"><i class="bi bi-gear"></i></span><span class="nav-label">Settings</span></a>
        @elseif ($isStaff)
            <a class="nav-link {{ $active('staff.dashboard') }}" href="{{ route('staff.dashboard') }}" title="Dashboard"><span class="nav-icon"><i class="bi bi-grid-1x2"></i></span><span class="nav-label">Dashboard</span></a>
            <a class="nav-link {{ $active('products.*') }}" href="{{ route('products.index') }}" title="Products"><span class="nav-icon"><i class="bi bi-boxes"></i></span><span class="nav-label">Products</span></a>
            <a class="nav-link {{ $active('inventory*') }}" href="{{ route('inventory') }}" title="Inventory"><span class="nav-icon"><i class="bi bi-box-seam"></i></span><span class="nav-label">Inventory</span></a>
            <a class="nav-link {{ $active('staff.orders*', 'orders.assign') }}" href="{{ route('staff.orders') }}" title="Orders"><span class="nav-icon"><i class="bi bi-bag-check"></i></span><span class="nav-label">Orders</span></a>
            <a class="nav-link {{ $active('staff.payments*', 'payments.review', 'paylater.review', 'payments.proof') }}" href="{{ route('staff.payments') }}" title="Payments / PayLater"><span class="nav-icon"><i class="bi bi-wallet2"></i></span><span class="nav-label">Payments / PayLater</span></a>
            <a class="nav-link {{ $active('receipts*') }}" href="{{ route('receipts') }}" title="Receipts"><span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span><span class="nav-label">Receipts</span></a>
            <a class="nav-link {{ $active('reports') }}" href="{{ route('reports') }}" title="Reports"><span class="nav-icon"><i class="bi bi-bar-chart-line"></i></span><span class="nav-label">Reports</span></a>

            <div class="nav-section">Management</div>
            <a class="nav-link {{ $active('profiles*') }}" href="{{ route('profiles') }}" title="Agents"><span class="nav-icon"><i class="bi bi-people"></i></span><span class="nav-label">Agents</span></a>
            <div class="nav-section">Account</div>
            <a class="nav-link {{ $active('profile') }}" href="{{ route('profile') }}" title="My Profile"><span class="nav-icon"><i class="bi bi-person-circle"></i></span><span class="nav-label">My Profile</span></a>
            <a class="nav-link {{ $active('settings*') }}" href="{{ route('settings') }}" title="Settings"><span class="nav-icon"><i class="bi bi-gear"></i></span><span class="nav-label">Settings</span></a>
        @else
            <a class="nav-link {{ $active('agent.dashboard') }}" href="{{ route('agent.dashboard') }}" title="Dashboard"><span class="nav-icon"><i class="bi bi-grid-1x2"></i></span><span class="nav-label">Dashboard</span></a>
            <a class="nav-link {{ request()->routeIs('agent.catalogue') && !request()->boolean('favourites') ? 'active' : '' }}" href="{{ route('agent.catalogue') }}" title="Browse Products"><span class="nav-icon"><i class="bi bi-shop"></i></span><span class="nav-label">Browse Products</span></a>
            <a class="nav-link {{ $active('agent.orders*') }}" href="{{ route('agent.orders') }}" title="My Orders"><span class="nav-icon"><i class="bi bi-bag"></i></span><span class="nav-label">My Orders</span></a>
            <a class="nav-link {{ $active('receipts*') }}" href="{{ route('receipts') }}" title="Receipts"><span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span><span class="nav-label">Receipts</span></a>
            <div class="nav-section">Account</div>
            <a class="nav-link {{ $active('profile') }}" href="{{ route('profile') }}" title="My Profile"><span class="nav-icon"><i class="bi bi-person-circle"></i></span><span class="nav-label">My Profile</span></a>
            <a class="nav-link {{ $active('settings*') }}" href="{{ route('settings') }}" title="Settings"><span class="nav-icon"><i class="bi bi-gear"></i></span><span class="nav-label">Settings</span></a>
        @endif

    </nav>
    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-outline-light logout-btn" type="submit" title="Logout" aria-label="Logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Logout</span></button>
        </form>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="btn btn-outline-light icon-btn mobile-sidebar-toggle" id="mobileSidebarToggle" aria-label="Open navigation"><i class="bi bi-list"></i></button>
            <div class="topbar-copy">
                @hasSection('workspace-header')
                    @yield('workspace-header')
                @else
                <div class="topbar-kicker">Welcome back, {{ auth()->user()->name }}</div>
                <h1 class="topbar-title">{{ $roleTitle }}</h1>
                @endif
            </div>
        </div>
        <div class="topbar-actions">
            <div class="dropdown topbar-dropdown">
                <button class="btn btn-outline-light icon-btn notification-top" type="button" id="notificationMenuButton" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Open notifications">
                    <i class="bi bi-bell"></i>
                    @if(($unreadNotifications ?? 0) > 0)<span class="topbar-badge" id="notification-count" aria-live="polite">{{ $unreadNotifications }}</span>@else<span class="topbar-badge empty" id="notification-count" aria-live="polite">0</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end topbar-menu notification-menu" aria-labelledby="notificationMenuButton">
                    <div class="notification-menu-header">
                        <div class="notification-menu-heading"><strong>Notifications</strong><div class="muted small notification-unread-label" id="notification-unread-label" aria-live="polite">{{ $unreadNotifications > 0 ? $unreadNotifications.' unread' : 'You\'re all caught up.' }}</div></div>
                        <button class="notification-mark-all" id="notification-mark-all" type="button" @if(($unreadNotifications ?? 0) < 1) hidden @endif>Mark all as read</button>
                    </div>
                    <div id="notification-menu-list">
                        @forelse($recentNotifications as $notification)
                            <div class="notification-row" data-notification-row="{{ $notification->id }}">
                                <a class="notification-entry notification-content-link {{ $notification->read_at ? 'is-read' : 'is-unread' }}" href="{{ $notification->destination ?: '#' }}" data-notification-id="{{ $notification->id }}" data-read="{{ $notification->read_at ? '1' : '0' }}" data-destination="{{ $notification->destination }}" aria-label="{{ $notification->read_at ? '' : 'Unread notification. ' }}{{ $notification->category }}: {{ $notification->message }}">
                                    @if(!$notification->read_at)<span class="notification-dot" aria-hidden="true"></span>@endif<span class="flex-grow-1">@if(!$notification->read_at)<span class="visually-hidden">Unread notification. </span>@endif<span class="notification-category">{{ $notification->category }}</span><span class="notification-message">{{ $notification->message }}</span><time datetime="{{ $notification->created_at }}">{{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}</time></span>
                                </a>
                                @if(!$notification->read_at)<button class="notification-mark-read" type="button" data-notification-id="{{ $notification->id }}" aria-label="Mark notification as read">Mark as read</button>@endif
                            </div>
                        @empty
                            <div class="muted small text-center py-4">No notifications yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-light icon-btn" onclick="toggleTheme()" id="themeToggle" title="Toggle theme" aria-label="Toggle theme"><i class="bi bi-moon-stars" id="themeIcon"></i></button>
            @if($isAgent)
                <a class="btn btn-outline-light icon-btn agent-cart-top" id="agentCartButton" href="{{ route('agent.cart') }}" title="My Cart" aria-label="My Cart{{ ($agentCartQuantity ?? 0) > 0 ? ', '.number_format($agentCartQuantity).' '.($agentCartQuantity === 1 ? 'item' : 'items') : '' }}">
                    <i class="bi bi-cart3" aria-hidden="true"></i>
                    @if(($agentCartQuantity ?? 0) > 0)<span class="topbar-badge agent-cart-badge" id="agentCartCount" aria-label="{{ number_format($agentCartQuantity) }} {{ $agentCartQuantity === 1 ? 'item' : 'items' }} in cart">{{ number_format($agentCartQuantity) }}</span>@endif
                </a>
            @endif
        </div>
    </header>

    @if($maintenanceWarning)
        <div class="maintenance-warning glass" role="status" data-maintenance-countdown data-start-at="{{ \Carbon\Carbon::parse($maintenanceWarning->scheduled_start_at)->timezone(config('app.timezone'))->toIso8601String() }}">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <span>Scheduled maintenance in <strong data-countdown-label>--</strong>. Please complete any ongoing work.</span>
            <span class="maintenance-warning-time">Starts {{ \Carbon\Carbon::parse($maintenanceWarning->scheduled_start_at)->timezone(config('app.timezone'))->format('M j, g:i A') }} {{ strtoupper(\Carbon\Carbon::parse($maintenanceWarning->scheduled_start_at)->timezone(config('app.timezone'))->format('T')) }}</span>
        </div>
        <style>
            .maintenance-warning{display:flex;align-items:center;gap:11px;margin:0 0 18px;padding:12px 15px;border-color:color-mix(in srgb, var(--warning) 34%, var(--glass-border));background:color-mix(in srgb, var(--warning) 9%, var(--surface));color:var(--text-main);font-size:12px;border-radius:6px}
            .maintenance-warning>i{color:var(--warning)}.maintenance-warning strong{color:var(--warning)}.maintenance-warning-time{margin-left:auto;color:var(--text-muted);font-size:11px;white-space:nowrap}
            @media(max-width:700px){.maintenance-warning{align-items:flex-start;flex-wrap:wrap}.maintenance-warning-time{width:100%;margin-left:25px}}
        </style>
        <script>
            (function(){const banner=document.querySelector('[data-maintenance-countdown]');if(!banner)return;let target=Date.parse(banner.dataset.startAt);const label=banner.querySelector('[data-countdown-label]');function update(){const seconds=Math.max(0,Math.floor((target-Date.now())/1000));const hours=Math.floor(seconds/3600);const minutes=Math.floor((seconds%3600)/60);const remaining=seconds%60;label.textContent=hours?`${hours}h ${minutes}m`:minutes?`${minutes}m ${remaining}s`:`${remaining}s`;if(seconds===0)window.location.reload()}async function refresh(){try{const response=await fetch(@json(route('maintenance.status')),{headers:{'Accept':'application/json'}});if(!response.ok)return;const state=await response.json();if(state.active){window.location.reload();return}if(!state.scheduled){banner.remove();return}if(state.starts_at)target=Date.parse(state.starts_at)}catch(_){}}update();window.setInterval(update,1000);window.setInterval(refresh,15000)})();
        </script>
    @endif

    @if (session('success'))
        <div class="alert alert-success reveal" role="status"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger reveal" role="alert"><i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger reveal" role="alert"><i class="bi bi-exclamation-triangle me-2"></i>{{ $errors->first() }}</div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const root = document.documentElement;
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    function syncThemeIcon() {
        const icon = document.getElementById('themeIcon');
        if (icon) icon.className = root.classList.contains('light') ? 'bi bi-sun' : 'bi bi-moon-stars';
    }

    function toggleTheme() {
        const isLight = root.classList.toggle('light');
        const theme = isLight ? 'light' : 'dark';
        localStorage.setItem('theme', theme);
        const settingsTheme = document.getElementById('settingsTheme');
        if (settingsTheme) settingsTheme.value = theme;
        syncThemeIcon();
        document.dispatchEvent(new CustomEvent('ais:theme-changed', {detail: {theme}}));
    }

    function setMobileSidebar(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('mobile-open', open);
        backdrop.classList.toggle('show', open);
        backdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.style.overflow = open ? 'hidden' : '';
    }

    const sidebarBrandToggle = document.getElementById('sidebarBrandToggle');
    function syncSidebarToggle() {
        const isDesktop = window.innerWidth > 900;
        const isExpanded = !isDesktop || !root.classList.contains('sidebar-collapsed');
        if (!sidebarBrandToggle) return;
        sidebarBrandToggle.disabled = !isDesktop;
        sidebarBrandToggle.setAttribute('aria-disabled', isDesktop ? 'false' : 'true');
        sidebarBrandToggle.setAttribute('aria-expanded', isDesktop ? String(isExpanded) : 'true');
        sidebarBrandToggle.setAttribute('aria-label', isExpanded ? 'Collapse sidebar' : 'Expand sidebar');
    }
    sidebarBrandToggle?.addEventListener('click', function () {
        if (window.innerWidth <= 900) return;
        const collapsed = root.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0');
        syncSidebarToggle();
    });
    document.getElementById('mobileSidebarToggle')?.addEventListener('click', () => setMobileSidebar(true));
    backdrop?.addEventListener('click', () => setMobileSidebar(false));
    sidebar?.querySelectorAll('a.nav-link').forEach(link => link.addEventListener('click', () => {
        if (window.innerWidth <= 900) setMobileSidebar(false);
    }));
    window.addEventListener('resize', () => { syncSidebarToggle(); if (window.innerWidth > 900) setMobileSidebar(false); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') setMobileSidebar(false); });

    document.addEventListener('DOMContentLoaded', function () {
        syncSidebarToggle();
        syncThemeIcon();
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
        if (localStorage.getItem('aisCompactTables:' + @json(auth()->id()) ) === '1') root.classList.add('ais-compact-tables');
        async function refreshNotifications() {
            const count = document.getElementById('notification-count');
            const list = document.getElementById('notification-menu-list');
            if (!count || !list) return;
            try {
                const response = await fetch(@json(route('notifications.count')), {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                if (!response.ok) return;
                const data = await response.json();
                const unread = Number(data.unread || 0);
                count.textContent = unread; count.classList.toggle('empty', unread < 1);
                document.getElementById('notification-unread-label').textContent = unread > 0 ? unread + ' unread' : 'You\'re all caught up.';
                document.getElementById('notification-mark-all').hidden = unread < 1;
                list.replaceChildren();
                if (!data.notifications?.length) {
                    const empty = document.createElement('div'); empty.className = 'muted small text-center py-4'; empty.textContent = data.has_notifications ? "You're all caught up." : 'No notifications yet.'; list.append(empty); return;
                }
                data.notifications.forEach(item => {
                    const row = document.createElement('div'); row.className = 'notification-row'; row.dataset.notificationRow = item.id;
                    const link = document.createElement('a');
                    link.className = 'notification-entry notification-content-link ' + (item.read ? 'is-read' : 'is-unread');
                    link.dataset.notificationId = item.id; link.dataset.read = item.read ? '1' : '0';
                    link.href = item.destination || '#'; link.dataset.destination = item.destination || '';
                    link.setAttribute('aria-label', (item.read ? '' : 'Unread notification. ') + item.category + ': ' + item.message);
                    const dot = !item.read ? document.createElement('span') : null;
                    if (dot) { dot.className = 'notification-dot'; dot.setAttribute('aria-hidden', 'true'); }
                    const copy = document.createElement('span'); copy.className = 'flex-grow-1';
                    const categoryLabel = document.createElement('span'); categoryLabel.className = 'notification-category'; categoryLabel.textContent = item.category;
                    if (!item.read) { const unreadLabel = document.createElement('span'); unreadLabel.className = 'visually-hidden'; unreadLabel.textContent = 'Unread notification. '; copy.append(unreadLabel); }
                    const message = document.createElement('span'); message.className = 'notification-message'; message.textContent = item.message;
                    const time = document.createElement('time'); time.textContent = item.created_at;
                    copy.append(categoryLabel, message, time); if (dot) link.append(dot); link.append(copy); row.append(link);
                    if (!item.read) {
                        const markRead = document.createElement('button'); markRead.type = 'button'; markRead.className = 'notification-mark-read';
                        markRead.dataset.notificationId = item.id; markRead.setAttribute('aria-label', 'Mark notification as read'); markRead.textContent = 'Mark as read'; row.append(markRead);
                    }
                    list.append(row);
                });
            } catch (_) {}
        }
        async function markNotificationRead(id) {
            const response = await fetch(@json(route('notifications.update', ['id' => '__ID__'])).replace('__ID__', id), {
                method: 'PATCH', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
            });
            if (!response.ok) throw new Error('Unable to mark notification as read');
            await refreshNotifications();
        }
        document.getElementById('notification-mark-all')?.addEventListener('click', async function (event) {
            event.preventDefault(); event.stopPropagation();
            const button = event.currentTarget; button.disabled = true;
            try {
                const response = await fetch(@json(route('notifications.read-all')), {
                    method: 'PATCH', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                });
                if (!response.ok) throw new Error('Unable to mark notifications as read');
                await refreshNotifications();
            } catch (_) { button.disabled = false; }
        });
        document.getElementById('notification-menu-list')?.addEventListener('click', async function (event) {
            const markRead = event.target.closest('button.notification-mark-read');
            if (markRead) {
                event.preventDefault(); event.stopPropagation();
                markRead.disabled = true;
                try { await markNotificationRead(markRead.dataset.notificationId); }
                catch (_) { markRead.disabled = false; }
                return;
            }
            const link = event.target.closest('a.notification-content-link');
            if (!link) return;
            const target = link.dataset.destination;
            if (!target) {
                event.preventDefault();
                if (link.dataset.read !== '1') {
                    try { await markNotificationRead(link.dataset.notificationId); } catch (_) {}
                }
                return;
            }
            if (link.dataset.read === '1') return;
            event.preventDefault();
            try { await markNotificationRead(link.dataset.notificationId); }
            catch (_) { /* The destination remains available even if marking fails. */ }
            window.location.assign(target);
        });
        document.getElementById('notificationMenuButton')?.addEventListener('shown.bs.dropdown', refreshNotifications);
        refreshNotifications();
        window.aisRefreshNotifications = refreshNotifications;
    });

    setInterval(async () => {
        if (document.hidden) return;
        window.aisRefreshNotifications?.();
    }, 30000);
</script>
@stack('scripts')
</body>
</html>
