@once
<style>
#gh-install-root{font-family:inherit;color:var(--gh-ink,#173b2c)}
#gh-install-notice[hidden],[data-gh-install-menu][hidden],[data-gh-install-native][hidden]{display:none!important}
#gh-install-notice{position:fixed;z-index:55;left:14px;right:14px;bottom:calc(82px + env(safe-area-inset-bottom,0px));max-width:430px;margin-inline:auto;display:flex;align-items:center;gap:12px;padding:15px 43px 15px 15px;border:1px solid #dbe8df;border-radius:18px;background:#fff;box-shadow:0 8px 32px #153b2526;animation:gh-install-in .22s ease-out}
#gh-install-root[data-login="1"] #gh-install-notice{bottom:calc(16px + env(safe-area-inset-bottom,0px))}
.gh-install-icon{flex:0 0 auto;width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:#eaf7ed;color:#215a3d}
.gh-install-icon svg{width:23px;height:23px;display:block}
.gh-install-copy{flex:1;min-width:0}
.gh-install-copy strong{display:block;font-size:14px;line-height:1.35;font-weight:800}
.gh-install-copy p{margin:3px 0 0;font-size:12px;line-height:1.45;color:#53665b}
.gh-install-action{flex:0 0 auto;border:0;border-radius:11px;padding:10px 13px;background:var(--gh-green-dark,#215a3d);color:#fff;font:inherit;font-size:13px;font-weight:800;cursor:pointer}
.gh-install-action:disabled{opacity:.6;cursor:wait}
.gh-install-dismiss{position:absolute;right:9px;top:10px;width:27px;height:27px;display:grid;place-items:center;border:0;border-radius:50%;background:transparent;color:#53665b;cursor:pointer}
.gh-install-dismiss svg{width:16px;height:16px}
#gh-install-help{width:calc(100% - 32px);max-width:390px;max-height:calc(100dvh - 40px);overflow-y:auto;padding:25px;border:1px solid #dbe8df;border-radius:22px;background:#fff;color:#173b2c;box-shadow:0 16px 60px #173b2c33;font-family:inherit}
#gh-install-help:not([open]){display:none}
#gh-install-help::backdrop{background:#14251d66}
#gh-install-help h2{font-size:20px;line-height:1.3;font-weight:900;margin:15px 0 9px}
#gh-install-help p{font-size:14px;line-height:1.7;margin:8px 0;color:#53665b}
.gh-install-help-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:20px}
.gh-install-later{border:1px solid #dbe8df;border-radius:11px;padding:10px 13px;background:#fff;color:#215a3d;font:inherit;font-size:13px;font-weight:800;cursor:pointer}
.gh-install-login{display:flex;align-items:center;justify-content:center;gap:7px;margin:14px auto 0;padding:8px 12px;border:0;border-radius:10px;background:transparent;color:#215a3d;font:inherit;font-size:13px;font-weight:800;cursor:pointer}
.gh-install-login svg{width:19px;height:19px}
.gh-install-action:focus-visible,.gh-install-dismiss:focus-visible,.gh-install-later:focus-visible,.gh-install-login:focus-visible{outline:3px solid #29a9df;outline-offset:3px}
@keyframes gh-install-in{from{opacity:0;transform:translateY(9px)}to{opacity:1;transform:translateY(0)}}
@media(prefers-reduced-motion:reduce){#gh-install-notice{animation:none}}
@media print{#gh-install-root,[data-gh-install-menu]{display:none!important}}
</style>
<div id="gh-install-root" data-auto="{{ request()->routeIs('login', 'portal', 'parent.dashboard') ? '1' : '0' }}" data-login="{{ request()->routeIs('login') ? '1' : '0' }}">
    <aside id="gh-install-notice" role="region" aria-label="Pasang aplikasi Grovehill LMS" hidden>
        <span class="gh-install-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M11 3h9m-4.5 0v9m-3-3 3 3 3-3M9 18h4"/></svg></span>
        <div class="gh-install-copy"><strong>Pasang Grovehill LMS</strong><p>Buka dari layar utama, dengan tampilan layar penuh.</p></div>
        <button type="button" class="gh-install-action" data-gh-install-trigger>Pasang</button>
        <button type="button" class="gh-install-dismiss" data-gh-install-dismiss aria-label="Nanti saja"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
    </aside>
    <dialog id="gh-install-help" aria-labelledby="gh-install-help-title">
        <span class="gh-install-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M10 5h4m-4 14h4M12 8v7m-3-3 3 3 3-3"/></svg></span>
        <h2 id="gh-install-help-title">Pasang Grovehill LMS</h2>
        <p>Tambahkan LMS ke layar utama untuk membukanya seperti aplikasi, dengan tampilan layar penuh.</p>
        <p id="gh-install-help-steps">Buka menu Chrome, lalu pilih Instal aplikasi atau Tambahkan ke layar utama.</p>
        <div class="gh-install-help-actions">
            <button type="button" class="gh-install-later" data-gh-install-close>Tutup</button>
            <button type="button" class="gh-install-action" data-gh-install-trigger data-gh-install-native hidden>Pasang sekarang</button>
        </div>
    </dialog>
</div>
@endonce
