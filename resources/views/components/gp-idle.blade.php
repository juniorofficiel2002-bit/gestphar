@if(auth($gpGuard)->check())
<script>
(() => {
 const endpoint = @json(route('gp.idle', ['guard' => $gpGuard]));
 const destination = @json(route($gpGuard === 'admin' ? 'filament.admin.auth.login' : 'home'));
 const token = @json(csrf_token());
 const french = @json(app()->getLocale() !== 'en');
 let dirty = false, busy = false, warned = false, stopped = false;
 const note = document.createElement('div');
 note.setAttribute('role','status');
 note.style.cssText = 'position:fixed;bottom:16px;right:16px;z-index:9999;padding:12px 16px;background:#78350f;color:white;border-radius:8px;max-width:90vw;display:none';
 document.body.appendChild(note);
 const activity = e => { if(e.isTrusted && document.visibilityState === 'visible') dirty = true; };
 ['pointerdown','keydown','touchstart','wheel','pointermove'].forEach(name => document.addEventListener(name, activity, {passive:true}));
 async function check() {
  if (busy || stopped) return;
  busy = true;
  const active = dirty; dirty = false;
  try {
   const res = await fetch(endpoint, {method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},body:JSON.stringify({activity:active})});
   if (res.status === 419 || res.status === 401) { stopped=true; location.replace(destination); return; }
   if (!res.ok) throw Error('idle');
   const data = await res.json();
   if (data.remaining <= 0) { stopped=true; location.replace(destination); return; }
   if (data.remaining <= 60) {
    note.textContent = french ? 'Votre session expire dans moins d’une minute.' : 'Your session expires in less than one minute.';
    note.style.display='block'; warned=true;
   } else if (warned) { note.style.display='none'; warned=false; }
  } catch (_) { dirty = dirty || active; } finally { busy=false; }
 }
 setInterval(check, 10000);
 document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
 check();
})();
</script>
@endif
