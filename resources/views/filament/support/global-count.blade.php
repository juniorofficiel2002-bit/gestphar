@if(auth('admin')->check() && auth('admin')->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')))
<a href="{{ route('filament.admin.resources.support-conversations.index') }}" id="gp-admin-support-count" data-url="{{ route('gp.admin.support.count') }}" class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm gp-flex-safe" aria-label="{{ app()->getLocale() === 'en' ? 'Unread support messages' : 'Messages non lus' }}">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v12H9l-5 4z"/></svg>
    <span data-count aria-live="polite">—</span>
</a>
<script>
(() => {
    if (window.gpAdminSupportTimer) clearInterval(window.gpAdminSupportTimer);
    let busy = false;
    const refresh = async () => {
        const el = document.getElementById('gp-admin-support-count');
        if (!el || document.hidden || busy) return;
        busy = true;
        try {
            const res = await fetch(el.dataset.url, {headers: {'Accept':'application/json'}, credentials:'same-origin', cache:'no-store', redirect:'error'});
            if ([401,403,419].includes(res.status)) { clearInterval(window.gpAdminSupportTimer); el.querySelector('[data-count]').textContent = '—'; return; }
            if (!res.ok) return;
            const data = await res.json();
            if (Number.isInteger(data.count) && data.count >= 0) el.querySelector('[data-count]').textContent = String(data.count);
        } catch (_) {} finally { busy = false; }
    };
    window.gpAdminSupportTimer = setInterval(refresh, 15000);
    refresh();
})();
</script>
@endif
