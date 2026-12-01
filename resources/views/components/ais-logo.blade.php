@props(['compact' => false])

<div {{ $attributes->class(['ais-logo-wordmark', 'ais-logo-wordmark--compact' => $compact]) }} aria-label="AIS - Agent Inventory System">
    <svg class="ais-logo-wordmark__mark" viewBox="0 0 48 48" role="img" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="aisLogoLeft" x1="8" y1="40" x2="28" y2="6" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#1268ff"/>
                <stop offset="1" stop-color="#38a0ff"/>
            </linearGradient>
            <linearGradient id="aisLogoRight" x1="25" y1="10" x2="43" y2="40" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#2f9cff"/>
                <stop offset="1" stop-color="#1262ef"/>
            </linearGradient>
            <linearGradient id="aisLogoBar" x1="17" y1="30" x2="38" y2="30" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#2697ff"/>
                <stop offset="1" stop-color="#1669f4"/>
            </linearGradient>
        </defs>
        <path d="M8.3 39.2L22.3 8.9" fill="none" stroke="url(#aisLogoLeft)" stroke-width="8.6" stroke-linecap="round"/>
        <path d="M27.2 12.7L40.5 39.2" fill="none" stroke="url(#aisLogoRight)" stroke-width="8.2" stroke-linecap="round"/>
        <path d="M18.2 29.7H34.8" fill="none" stroke="url(#aisLogoBar)" stroke-width="7.4" stroke-linecap="round"/>
    </svg>
    <span class="ais-logo-wordmark__copy">
        <span class="ais-logo-wordmark__title">AIS</span>
        <span class="ais-logo-wordmark__subtitle">Agent Inventory System</span>
    </span>
</div>

@once
<style>
    .ais-logo-wordmark{display:inline-flex;align-items:center;gap:10px;min-width:0;text-decoration:none;color:inherit}
    .ais-logo-wordmark__mark{width:42px;height:42px;flex:0 0 42px;display:block;filter:drop-shadow(0 7px 14px rgba(38,117,244,.14))}
    .ais-logo-wordmark__copy{display:flex;flex-direction:column;min-width:0;line-height:1}
    .ais-logo-wordmark__title{color:var(--ais-logo-title,var(--text-main,#172337));font-size:18px;font-weight:850;letter-spacing:-.035em;line-height:1.02}
    .ais-logo-wordmark__subtitle{margin-top:4px;color:var(--ais-logo-subtitle,var(--text-muted,#697a8f));font-size:9.5px;font-weight:560;letter-spacing:-.01em;line-height:1.05;white-space:nowrap}
    .ais-logo-wordmark--compact{gap:8px}
    .ais-logo-wordmark--compact .ais-logo-wordmark__mark{width:36px;height:36px;flex-basis:36px}
    .ais-logo-wordmark--compact .ais-logo-wordmark__title{font-size:16px}
    .ais-logo-wordmark--compact .ais-logo-wordmark__subtitle{margin-top:3px;font-size:8.7px}
</style>
@endonce
