(() => {
'use strict';
if (window.GestpharTransition) return;
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
let timer, splashTimer;
const root = document.documentElement;
const overlay = () => document.getElementById('gestphar-transition');
function hide() { clearTimeout(timer); root.classList.remove('gp-loading'); }
function show() { if (reduced.matches) return false; root.classList.add('gp-loading'); clearTimeout(timer); timer=setTimeout(hide,12000); return true; }
function ready() {
 hide(); const el=overlay();
 if(el && el.dataset.loginSuccess==='1' && !reduced.matches) {
  el.dataset.loginSuccess='0'; el.classList.add('is-active');
  splashTimer=setTimeout(()=>el.classList.remove('is-active'),650);
 } else if (!reduced.matches) { root.classList.add('gp-page-arrival'); setTimeout(()=>root.classList.remove('gp-page-arrival'),250); }
}
document.addEventListener('click', e=>{
 if(e.defaultPrevented || e.button!==0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !(e.target instanceof Element)) return;
 const a=e.target.closest('a[href]'); if(!a || a.closest('[data-gp-no-transition]') || a.hasAttribute('download') || (a.target && a.target!=='_self') || a.hasAttribute('onclick') || a.hasAttribute('wire:click')) return;
 const u=new URL(a.href,location.href); if(u.origin!==location.origin || u.pathname===location.pathname && u.search===location.search || /(?:^|\/)(download|storage|api|checkout|export|imports?)(?:\/|$)/i.test(u.pathname) || /\.(exe|zip|pdf|msi|csv)$/i.test(u.pathname)) return;
 show();
});
document.addEventListener('livewire:navigating',show); document.addEventListener('livewire:navigated',ready);
window.addEventListener('pageshow',e=>{hide(); if(e.persisted){clearTimeout(splashTimer); overlay()?.classList.remove('is-active');}});
if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',ready,{once:true}); else ready();
window.GestpharTransition={show,hide,navigate(url){const u=new URL(url,location.href); if(u.origin===location.origin){show();location.assign(u.href);}}};
})();
