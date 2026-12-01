@extends('layouts.app')

@push('styles')
<style>
    .settings-workspace{display:grid;grid-template-columns:220px minmax(0,1fr);gap:18px;align-items:start}
    .settings-nav,.settings-content{padding:16px}
    .settings-nav{position:sticky;top:18px}
    .settings-nav-title{padding:4px 10px 12px;color:var(--text-muted);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .settings-nav button{width:100%;display:flex;align-items:center;gap:10px;padding:10px;border:1px solid transparent;border-radius:10px;background:transparent;color:var(--text-muted);text-align:left;font-size:13px;font-weight:620}
    .settings-nav button:hover,.settings-nav button:focus-visible{color:var(--text-main);background:var(--surface-hover)}
    .settings-nav button[aria-selected="true"]{color:var(--ais-primary);background:var(--ais-primary-soft);border-color:var(--ais-accent-border)}
    .settings-nav button i{width:18px;color:var(--accent);text-align:center}
    .settings-section[hidden]{display:none!important}
    .settings-section-head{padding-bottom:15px;margin-bottom:16px;border-bottom:1px solid var(--glass-border)}
    .settings-row{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:14px 0;border-bottom:1px solid var(--glass-border)}
    .settings-row:last-child{border-bottom:0}
    .settings-row strong{display:block;font-size:13px}
    .settings-row small{display:block;margin-top:4px;color:var(--text-muted);font-size:11px;line-height:1.5}
    .settings-about-mark{width:44px;height:44px;display:grid;place-items:center;border-radius:13px;background:var(--ais-primary-soft);color:var(--ais-primary);font-size:21px}
    .ais-accent-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(132px,1fr));gap:9px;max-width:760px}
    .ais-accent-choice{display:flex;align-items:center;gap:9px;min-height:42px;padding:7px 10px;text-align:left;color:var(--ais-text);background:var(--ais-surface);border:1px solid var(--ais-border);border-radius:9px;transition:border-color .16s ease,background-color .16s ease,box-shadow .16s ease}
    .ais-accent-choice:hover{border-color:var(--ais-accent-border);background:var(--ais-surface-secondary)}
    .ais-accent-choice[aria-pressed="true"]{border-color:var(--ais-accent-strong);background:var(--ais-accent-soft);box-shadow:inset 0 0 0 1px var(--ais-accent-strong)}
    .ais-accent-swatch{width:18px;height:18px;flex:0 0 18px;border-radius:50%;background:var(--swatch-color);border:1px solid rgba(0,0,0,.14);box-shadow:inset 0 0 0 1px rgba(255,255,255,.18)}
    .ais-accent-choice-label{font-size:11px;font-weight:650}
    .ais-accent-check{margin-left:auto;color:var(--ais-accent-strong);opacity:0}
    .ais-accent-choice[aria-pressed="true"] .ais-accent-check{opacity:1}
    .ais-accent-status{min-height:18px;margin-top:9px;color:var(--text-muted);font-size:10px}
    .maintenance-card{padding:18px;border:1px solid var(--ais-border);border-radius:var(--ais-radius-md);background:var(--ais-surface-secondary);box-shadow:none}
    .maintenance-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:15px}
    .maintenance-card-head h4{margin:0;font-size:16px;font-weight:750}
    .maintenance-card-head p{margin:5px 0 0;color:var(--text-muted);font-size:11px;line-height:1.5}
    .maintenance-state{display:inline-flex;align-items:center;gap:7px;white-space:nowrap;padding:6px 10px;border:1px solid currentColor;border-radius:999px;font-size:10px;font-weight:750;letter-spacing:.02em}
    .maintenance-state::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor;box-shadow:0 0 12px currentColor}
    .maintenance-state--operational{color:#1d9b68;background:rgba(29,155,104,.09);border-color:rgba(29,155,104,.24)}
    .maintenance-state--scheduled{color:#bb811c;background:rgba(241,184,75,.12);border-color:rgba(241,184,75,.28)}
    .maintenance-state--active{color:#d64555;background:rgba(214,69,85,.12);border-color:rgba(214,69,85,.28)}
    .maintenance-facts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 14px}
    .maintenance-fact{min-width:0;padding:11px 12px;border:1px solid var(--glass-border);border-radius:12px;background:rgba(255,255,255,.025)}
    .maintenance-fact dt{margin:0 0 5px;color:var(--text-muted);font-size:9px;font-weight:750;letter-spacing:.09em;text-transform:uppercase}
    .maintenance-fact dd{margin:0;font-size:11px;font-weight:650;overflow-wrap:anywhere}
    .maintenance-message{margin:0 0 15px;padding:11px 12px;border-left:2px solid var(--ais-accent-strong,var(--accent));border-radius:0 10px 10px 0;background:var(--surface-hover);color:var(--text-muted);font-size:11px;line-height:1.55}
    .maintenance-actions{display:flex;flex-wrap:wrap;gap:8px}
    .maintenance-dialog{width:min(520px,calc(100vw - 28px));max-height:min(88vh,760px);padding:0;overflow:auto;color:var(--ais-text);background:var(--ais-surface-elevated);border:1px solid var(--ais-border);border-radius:var(--ais-radius-lg);box-shadow:0 18px 48px rgba(0,0,0,.28)}
    .maintenance-dialog::backdrop{background:rgba(10,13,17,.56)}
    .maintenance-dialog-inner{padding:21px}
    .maintenance-dialog h3{margin:0 0 6px;font-size:18px;font-weight:780}
    .maintenance-dialog p{margin:0 0 16px;color:var(--text-muted);font-size:11px;line-height:1.55}
    .maintenance-dialog .form-label{font-size:11px;font-weight:700}
    .maintenance-dialog textarea{min-height:92px;resize:vertical}
    .maintenance-dialog-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
    .light .maintenance-card{background:var(--ais-surface-secondary)}
    .light .maintenance-fact{background:rgba(255,255,255,.42)}
    .light .maintenance-message{background:rgba(89,132,196,.055)}
    .light .maintenance-dialog{color:var(--ais-text);background:var(--ais-surface-elevated);border-color:var(--ais-border)}
    .light .maintenance-dialog::backdrop{background:rgba(20,35,55,.38)}
    @media(max-width:767.98px){.maintenance-card-head{flex-direction:column}.maintenance-facts{grid-template-columns:1fr}.maintenance-dialog-inner{padding:17px}}
    @media(max-width:767.98px){.settings-workspace{grid-template-columns:1fr;gap:12px}.settings-nav{position:static;padding:9px;overflow-x:auto}.settings-nav-title{display:none}.settings-nav-list{display:flex;min-width:max-content;gap:5px}.settings-nav button{width:auto;min-height:42px;padding:9px 11px}.settings-content{padding:15px}.settings-row{align-items:flex-start}}
</style>
@endpush

@section('content')
<div class="reveal">
    <div class="page-header"><div><h2 class="page-title">Settings</h2><p class="page-subtitle">Manage your AIS appearance, account and support preferences.</p></div></div>
    <div class="settings-workspace">
        <nav class="glass settings-nav" aria-label="Settings sections">
            <div class="settings-nav-title">Workspace</div>
            <div class="settings-nav-list" role="tablist" aria-orientation="vertical">
                <button type="button" role="tab" id="settings-tab-appearance" aria-controls="settings-panel-appearance" aria-selected="true" tabindex="0" data-settings-target="appearance"><i class="bi bi-palette"></i>Appearance</button>
                <button type="button" role="tab" id="settings-tab-security" aria-controls="settings-panel-security" aria-selected="false" tabindex="-1" data-settings-target="security"><i class="bi bi-shield-lock"></i>Account &amp; Security</button>
                <button type="button" role="tab" id="settings-tab-preferences" aria-controls="settings-panel-preferences" aria-selected="false" tabindex="-1" data-settings-target="preferences"><i class="bi bi-sliders"></i>Preferences</button>
                <button type="button" role="tab" id="settings-tab-support" aria-controls="settings-panel-support" aria-selected="false" tabindex="-1" data-settings-target="support"><i class="bi bi-headset"></i>Support</button>
                <button type="button" role="tab" id="settings-tab-about" aria-controls="settings-panel-about" aria-selected="false" tabindex="-1" data-settings-target="about"><i class="bi bi-info-circle"></i>About AIS</button>
                @if(auth()->user()->role === 'admin')
                    <button type="button" role="tab" id="settings-tab-system-maintenance" aria-controls="settings-panel-system-maintenance" aria-selected="{{ request('section') === 'system-maintenance' ? 'true' : 'false' }}" tabindex="{{ request('section') === 'system-maintenance' ? '0' : '-1' }}" data-settings-target="system-maintenance"><i class="bi bi-tools"></i>System &amp; Maintenance</button>
                @endif
            </div>
        </nav>

        <div class="glass settings-content">
            <section class="settings-section" id="settings-panel-appearance" role="tabpanel" aria-labelledby="settings-tab-appearance" data-settings-panel="appearance">
                <div class="settings-section-head"><h3 class="section-title mb-1">Appearance</h3><p class="page-subtitle">Choose a theme for this device and an accent color for your AIS account.</p></div>
                <form method="POST" action="{{ route('settings.update') }}" id="settingsForm">@csrf
                    <label class="form-label" for="settingsTheme">Interface theme</label>
                    <select class="visually-hidden" name="theme" id="settingsTheme" aria-hidden="true" tabindex="-1"><option value="dark">Dark</option><option value="light">Light</option></select>
                    <div class="ais-theme-options" role="group" aria-label="Choose interface theme">
                        <button class="ais-theme-choice" type="button" data-theme-choice="light" aria-pressed="false"><span class="ais-theme-preview ais-theme-preview-light"><i class="bi bi-sun"></i></span><span><strong>Light</strong><small>Clean and calm</small></span><i class="bi bi-check-circle-fill ais-theme-check"></i></button>
                        <button class="ais-theme-choice" type="button" data-theme-choice="dark" aria-pressed="false"><span class="ais-theme-preview ais-theme-preview-dark"><i class="bi bi-moon-stars"></i></span><span><strong>Dark</strong><small>True black and graphite</small></span><i class="bi bi-check-circle-fill ais-theme-check"></i></button>
                    </div>
                    <div class="form-text mt-3"><i class="bi bi-check-circle me-1"></i>Theme changes save automatically.</div>
                    <div class="mt-4">
                        <label class="form-label mb-1">Accent Color</label>
                        <p class="muted small mb-2">Choose the highlight color used across AIS.</p>
                        @php
                            $accentPresets = ['ais-blue' => ['AIS Blue', '#2F6BEA'], 'indigo' => ['Indigo', '#5865F2'], 'violet' => ['Violet', '#7C5CFC'], 'teal' => ['Teal', '#159A9C'], 'emerald' => ['Emerald', '#16A36A'], 'orange' => ['Orange', '#E78624'], 'rose' => ['Rose', '#E25572']];
                        @endphp
                        <div class="ais-accent-options" role="group" aria-label="Choose accent color">
                            @foreach($accentPresets as $key => [$label, $color])
                                <button class="ais-accent-choice" type="button" data-accent-choice="{{ $key }}" aria-label="{{ $label }} accent color" aria-pressed="{{ $accentColor === $key ? 'true' : 'false' }}">
                                    <span class="ais-accent-swatch" style="--swatch-color:{{ $color }}" aria-hidden="true"></span>
                                    <span class="ais-accent-choice-label">{{ $label }}</span>
                                    <i class="bi bi-check-circle-fill ais-accent-check" aria-hidden="true"></i>
                                </button>
                            @endforeach
                        </div>
                        <div class="ais-accent-status" id="accentSaveStatus" aria-live="polite">Accent colors are applied across AIS. Changes save automatically.</div>
                    </div>
                </form>
            </section>

            <section class="settings-section" id="settings-panel-security" role="tabpanel" aria-labelledby="settings-tab-security" data-settings-panel="security" hidden>
                <div class="settings-section-head"><h3 class="section-title mb-1">Account &amp; Security</h3><p class="page-subtitle">Review your account details and update credentials from your profile.</p></div>
                <div class="settings-row"><div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }} · {{ ucfirst(auth()->user()->role) }} account</small></div><a class="btn btn-outline-light btn-sm flex-shrink-0" href="{{ route('profile') }}">Open profile</a></div>
                <div class="settings-row"><div><strong>Password</strong><small>Change your password using the current password verification on your profile page.</small></div><a class="btn btn-primary btn-sm flex-shrink-0" href="{{ route('profile') }}#password">Change password</a></div>
            </section>

            <section class="settings-section" id="settings-panel-preferences" role="tabpanel" aria-labelledby="settings-tab-preferences" data-settings-panel="preferences" hidden>
                <div class="settings-section-head"><h3 class="section-title mb-1">Preferences</h3><p class="page-subtitle">Small interface preferences stored in this browser.</p></div>
                <div class="settings-row"><div><strong>Compact tables</strong><small>Reduce table row spacing to show more records at once. This preference is saved in this browser for your account.</small></div><div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" id="compactTablesToggle" aria-label="Use compact tables"></div></div>
            </section>

            <section class="settings-section" id="settings-panel-support" role="tabpanel" aria-labelledby="settings-tab-support" data-settings-panel="support" hidden>
                <div class="settings-section-head"><h3 class="section-title mb-1">Consultant / Support</h3><p class="page-subtitle">Contact details configured by your organization.</p></div>
                @if($consultantWhatsapp)
                    <div class="settings-row"><div><strong>{{ $consultantName ?: 'Support Consultant' }}</strong><small>WhatsApp · +{{ ltrim($consultantWhatsapp, '+') }}</small></div><a class="btn btn-outline-light flex-shrink-0" target="_blank" rel="noopener noreferrer" href="https://wa.me/{{ preg_replace('/\D+/', '', $consultantWhatsapp) }}"><i class="bi bi-whatsapp me-1"></i>Open WhatsApp</a></div>
                @else
                    <div class="alert alert-danger mb-0"><i class="bi bi-info-circle me-2"></i>No consultant contact is configured yet. Set <code>CONSULTANT_NAME</code> and <code>CONSULTANT_WHATSAPP</code> in the production environment.</div>
                @endif
            </section>

            <section class="settings-section" id="settings-panel-about" role="tabpanel" aria-labelledby="settings-tab-about" data-settings-panel="about" hidden>
                <div class="settings-section-head"><h3 class="section-title mb-1">About AIS</h3><p class="page-subtitle">System information.</p></div>
                <div class="d-flex align-items-center gap-3 py-2"><div class="settings-about-mark"><i class="bi bi-boxes"></i></div><div><strong>Agent Inventory System</strong><div class="muted small mt-1">Inventory, orders and agent operations in one workspace.</div></div></div>
            </section>

            @if(auth()->user()->role === 'admin' && $maintenanceSetting)
                @php
                    $maintenanceStatus = $maintenanceSetting->status === 'active' ? 'active' : ($maintenanceSetting->status === 'scheduled' ? 'scheduled' : 'operational');
                    $maintenanceStatusLabel = ['active' => 'Maintenance Active', 'scheduled' => 'Scheduled', 'operational' => 'Operational'][$maintenanceStatus];
                    $maintenanceTimezone = strtoupper(config('app.timezone'));
                @endphp
                <section class="settings-section" id="settings-panel-system-maintenance" role="tabpanel" aria-labelledby="settings-tab-system-maintenance" data-settings-panel="system-maintenance" @if(request('section') !== 'system-maintenance') hidden @endif>
                    <div class="settings-section-head"><h3 class="section-title mb-1">System &amp; Maintenance</h3><p class="page-subtitle">Control AIS availability for Staff and Agents. Admin access remains available at all times.</p></div>
                    <article class="maintenance-card glass">
                        <div class="maintenance-card-head">
                            <div><h4>Maintenance Mode</h4><p>Schedule maintenance with a one-hour notification, or enable it immediately.</p></div>
                            <span class="maintenance-state maintenance-state--{{ $maintenanceStatus }}">{{ $maintenanceStatusLabel }}</span>
                        </div>
                        <dl class="maintenance-facts">
                            <div class="maintenance-fact"><dt>Scheduled start · {{ $maintenanceTimezone }}</dt><dd>{{ in_array($maintenanceSetting->status, ['scheduled', 'active'], true) ? $maintenanceSetting->scheduled_start_at?->timezone(config('app.timezone'))->format('M j, Y · g:i A') : 'Not scheduled' }}</dd></div>
                            <div class="maintenance-fact"><dt>Expected completion</dt><dd>{{ in_array($maintenanceSetting->status, ['scheduled', 'active'], true) ? ($maintenanceSetting->expected_end_at?->timezone(config('app.timezone'))->format('M j, Y · g:i A') ?? 'Not provided') : 'Not provided' }}</dd></div>
                            <div class="maintenance-fact"><dt>Reminder time</dt><dd>{{ $maintenanceSetting->status === 'scheduled' ? $maintenanceSetting->reminder_at?->timezone(config('app.timezone'))->format('M j, Y · g:i A') : '1 hour before start' }}</dd></div>
                        </dl>
                        <p class="maintenance-message">{{ $maintenanceSetting->message ?: 'No maintenance message has been set.' }}</p>
                        <div class="maintenance-actions">
                            @if($maintenanceSetting->is_active)
                                <button type="button" class="btn btn-danger btn-sm" data-maintenance-open="disableMaintenanceDialog"><i class="bi bi-power me-1"></i>Disable Maintenance</button>
                            @elseif($maintenanceSetting->status === 'scheduled')
                                <button type="button" class="btn btn-outline-light btn-sm" data-maintenance-open="disableMaintenanceDialog"><i class="bi bi-x-circle me-1"></i>Cancel Scheduled Maintenance</button>
                            @else
                                <button type="button" class="btn btn-danger btn-sm" data-maintenance-open="enableMaintenanceDialog"><i class="bi bi-exclamation-octagon me-1"></i>Enable Maintenance Now</button>
                                <button type="button" class="btn btn-primary btn-sm" data-maintenance-open="scheduleMaintenanceDialog"><i class="bi bi-calendar2-week me-1"></i>Schedule Maintenance</button>
                            @endif
                        </div>
                    </article>
                </section>

                <dialog class="maintenance-dialog" id="enableMaintenanceDialog">
                    <form method="POST" action="{{ route('admin.maintenance.enable') }}" class="maintenance-dialog-inner">@csrf
                        <h3>Enable Maintenance Now</h3><p>Staff and Agents will be redirected to the AIS maintenance page. Admin access will remain available.</p>
                        <label class="form-label" for="maintenanceImmediateMessage">Maintenance message</label><textarea class="form-control" id="maintenanceImmediateMessage" name="message" maxlength="2000" required>AIS is currently undergoing scheduled maintenance. Please try again later.</textarea>
                        <label class="form-label mt-3" for="maintenanceImmediateEnd">Optional expected completion · {{ $maintenanceTimezone }}</label><input class="form-control" type="datetime-local" id="maintenanceImmediateEnd" name="expected_end_at">
                        <div class="maintenance-dialog-actions"><button type="button" class="btn btn-outline-light btn-sm" data-maintenance-close>Cancel</button><button type="submit" class="btn btn-danger btn-sm">Enable Maintenance</button></div>
                    </form>
                </dialog>

                <dialog class="maintenance-dialog" id="scheduleMaintenanceDialog">
                    <form method="POST" action="{{ route('admin.maintenance.schedule') }}" class="maintenance-dialog-inner">@csrf
                        <h3>Schedule Maintenance</h3><p>AIS will notify active Staff and Agents exactly one hour before the scheduled start time. All times use {{ $maintenanceTimezone }}.</p>
                        <label class="form-label" for="maintenanceStart">Maintenance starts</label><input class="form-control" type="datetime-local" id="maintenanceStart" name="scheduled_start_at" required>
                        <label class="form-label mt-3" for="maintenanceExpectedEnd">Optional expected completion</label><input class="form-control" type="datetime-local" id="maintenanceExpectedEnd" name="expected_end_at">
                        <div class="form-text mt-2"><i class="bi bi-bell me-1"></i>Pre-maintenance reminder: exactly one hour before the scheduled start.</div>
                        <label class="form-label mt-3" for="maintenanceScheduleMessage">Maintenance message</label><textarea class="form-control" id="maintenanceScheduleMessage" name="message" maxlength="2000" required>AIS is currently undergoing scheduled maintenance. Please try again later.</textarea>
                        <div class="maintenance-dialog-actions"><button type="button" class="btn btn-outline-light btn-sm" data-maintenance-close>Cancel</button><button type="submit" class="btn btn-primary btn-sm">Schedule Maintenance</button></div>
                    </form>
                </dialog>

                <dialog class="maintenance-dialog" id="disableMaintenanceDialog">
                    <form method="POST" action="{{ $maintenanceSetting->is_active ? route('admin.maintenance.disable') : route('admin.maintenance.cancel') }}" class="maintenance-dialog-inner">@csrf
                        <h3>{{ $maintenanceSetting->is_active ? 'Disable Maintenance?' : 'Cancel Scheduled Maintenance?' }}</h3>
                        <p>{{ $maintenanceSetting->is_active ? 'Staff and Agents will regain access to AIS immediately.' : 'The scheduled maintenance will not activate.' }}</p>
                        <div class="maintenance-dialog-actions"><button type="button" class="btn btn-outline-light btn-sm" data-maintenance-close>Keep as is</button><button type="submit" class="btn btn-danger btn-sm">{{ $maintenanceSetting->is_active ? 'Disable Maintenance' : 'Cancel Schedule' }}</button></div>
                    </form>
                </dialog>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('settingsForm');
    const select = document.getElementById('settingsTheme');
    if (form && select) {
        select.value = document.documentElement.classList.contains('light') ? 'light' : 'dark';
        const choices = [...document.querySelectorAll('[data-theme-choice]')];
        function selectTheme(theme) {
            select.value = theme;
            document.documentElement.classList.toggle('light', theme === 'light');
            localStorage.setItem('theme', theme);
            document.dispatchEvent(new CustomEvent('ais:theme-changed', {detail: {theme}}));
            choices.forEach(choice => { const selected = choice.dataset.themeChoice === theme; choice.classList.toggle('is-selected', selected); choice.setAttribute('aria-pressed', selected ? 'true' : 'false'); });
        }
        selectTheme(select.value);
        choices.forEach(choice => choice.addEventListener('click', function () { if (select.value === choice.dataset.themeChoice) return; selectTheme(choice.dataset.themeChoice); form.requestSubmit(); }));
    }
    const accentChoices = [...document.querySelectorAll('[data-accent-choice]')];
    const accentStatus = document.getElementById('accentSaveStatus');
    let savedAccent = @json($accentColor);
    function setAccent(accent) {
        document.documentElement.dataset.aisAccent = accent;
        try { localStorage.setItem('aisAccentColor', accent); } catch (_) {}
        accentChoices.forEach(choice => choice.setAttribute('aria-pressed', choice.dataset.accentChoice === accent ? 'true' : 'false'));
        document.dispatchEvent(new CustomEvent('ais:accent-changed', {detail: {accent}}));
    }
    accentChoices.forEach(choice => choice.addEventListener('click', async function () {
        const accent = this.dataset.accentChoice;
        if (accent === savedAccent) return;
        const previousAccent = savedAccent;
        savedAccent = accent;
        setAccent(accent);
        accentChoices.forEach(button => button.disabled = true);
        if (accentStatus) accentStatus.textContent = 'Saving accent color…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({accent_color: accent}),
            });
            if (!response.ok) throw new Error('Unable to save accent color');
            if (accentStatus) accentStatus.textContent = 'Accent colors are applied across AIS. Changes save automatically.';
        } catch (_) {
            savedAccent = previousAccent;
            setAccent(previousAccent);
            if (accentStatus) accentStatus.textContent = 'Accent color could not be saved. Please try again.';
        } finally {
            accentChoices.forEach(button => button.disabled = false);
        }
    }));
    const tabs = [...document.querySelectorAll('[data-settings-target]')];
    const panels = [...document.querySelectorAll('[data-settings-panel]')];
        function activateTab(tab, moveFocus = false) {
        const target = tab.dataset.settingsTarget;
        tabs.forEach(item => { const selected = item === tab; item.setAttribute('aria-selected', selected ? 'true' : 'false'); item.tabIndex = selected ? 0 : -1; });
        panels.forEach(panel => panel.hidden = panel.dataset.settingsPanel !== target);
        if (moveFocus) tab.focus();
        }
        const requestedSection = new URLSearchParams(window.location.search).get('section');
        const requestedTab = tabs.find(tab => tab.dataset.settingsTarget === requestedSection);
        if (requestedTab) activateTab(requestedTab);
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tab));
            tab.addEventListener('keydown', event => {
                let next = null;
                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = tabs[(index + 1) % tabs.length];
                if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') next = tabs[(index - 1 + tabs.length) % tabs.length];
                if (event.key === 'Home') next = tabs[0];
                if (event.key === 'End') next = tabs[tabs.length - 1];
                if (next) { event.preventDefault(); activateTab(next, true); }
            });
        });
    document.querySelectorAll('[data-maintenance-open]').forEach(button => button.addEventListener('click', () => document.getElementById(button.dataset.maintenanceOpen)?.showModal()));
    document.querySelectorAll('[data-maintenance-close]').forEach(button => button.addEventListener('click', () => button.closest('dialog')?.close()));
    const compact = document.getElementById('compactTablesToggle');
    if (compact) {
        const key = 'aisCompactTables:' + @json(auth()->id());
        compact.checked = localStorage.getItem(key) === '1';
        document.documentElement.classList.toggle('ais-compact-tables', compact.checked);
        compact.addEventListener('change', function () { localStorage.setItem(key, this.checked ? '1' : '0'); document.documentElement.classList.toggle('ais-compact-tables', this.checked); });
    }
});
</script>
@endpush
