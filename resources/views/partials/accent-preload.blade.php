<script>
    (function () {
        const allowed = ['ais-blue', 'indigo', 'violet', 'teal', 'emerald', 'orange', 'rose'];
        const accountAccent = @json(auth()->check() ? auth()->user()->accent_color : null);
        let browserAccent = null;
        try { browserAccent = localStorage.getItem('aisAccentColor'); } catch (_) {}
        const accent = allowed.includes(accountAccent) ? accountAccent : (allowed.includes(browserAccent) ? browserAccent : 'ais-blue');
        document.documentElement.dataset.aisAccent = accent;
        try { localStorage.setItem('aisAccentColor', accent); } catch (_) {}
    })();
</script>
