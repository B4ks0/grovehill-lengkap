<style>
.gh-library-header{position:relative;grid-template-columns:116px minmax(0,1fr) 116px!important}
.gh-library-search-toggle{display:flex;width:36px;height:40px;flex:none;align-items:center;justify-content:center;border-radius:999px;color:var(--gh-muted);border:0;background:transparent}
.gh-library-search-toggle:hover{background:var(--gh-cream)}
.gh-library-header [data-library-language] summary{width:36px!important}
.gh-library-header [aria-label="Panduan penggunaan"]{width:36px!important}
.gh-search-close-icon{display:none}.gh-library-header.is-search-open .gh-search-open-icon{display:none}.gh-library-header.is-search-open .gh-search-close-icon{display:block}
.gh-library-header.is-search-open>img,.gh-library-header.is-search-open>h1{visibility:hidden}
.gh-library-header.is-search-open [data-library-language],.gh-library-header.is-search-open [aria-label="Panduan penggunaan"]{display:none!important}
.gh-library-search-form{position:absolute;left:16px;right:60px;top:50%;transform:translateY(-50%);display:flex;align-items:center;gap:2px;height:40px;background:var(--gh-cream);border:1px solid var(--gh-line);border-radius:12px}
.gh-library-search-form[hidden]{display:none}
.gh-library-search-form input{width:100%;min-width:0;border:0;background:transparent;padding:9px 0 9px 11px;font-size:14px;color:var(--gh-ink);outline:none;box-shadow:none}
.gh-library-search-form:focus-within{border-color:var(--gh-green)}
.gh-library-search-form button{display:flex;align-items:center;justify-content:center;flex:none;width:32px;height:36px;border:0;background:transparent;color:var(--gh-green-dark);border-radius:10px}
.gh-library-search-toggle:focus-visible,.gh-library-search-form button:focus-visible{outline:2px solid var(--gh-green);outline-offset:2px}
@media(min-width:640px){.gh-library-search-form{left:24px;right:68px}}@media(min-width:1024px){.gh-library-search-form{left:32px;right:76px}}
</style>
<form id="gh-library-search-form" class="gh-library-search-form" role="search" method="GET"
      action="{{ route('portal.library') }}" @if(!filled(request('q'))) hidden @endif>
    <input type="search" name="q" maxlength="120" value="{{ is_string(request('q')) ? request('q') : '' }}"
           placeholder="Cari konten…" aria-label="Cari konten di Pustaka" autocomplete="off" enterkeyhint="search">
    <input type="hidden" name="bahasa" value="{{ grovehill_bahasa_pustaka() }}">
    <button type="submit" aria-label="Jalankan pencarian" title="Cari"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
</form>
<script>
(() => {
    function setupLibrarySearch() {
        const form = document.getElementById('gh-library-search-form');
        const toggle = document.querySelector('[data-library-search-toggle]');
        if (!form || !toggle) return;
        const nav = toggle.closest('.gh-library-header');
        const input = form.querySelector('input[name="q"]');
        function setOpen(open) {
            nav.classList.toggle('is-search-open', open);
            form.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Tutup pencarian Pustaka' : 'Cari konten Pustaka');
            toggle.title = open ? 'Tutup pencarian' : 'Cari konten Pustaka';
            if (open) {
                const language = nav.querySelector('[data-library-language]');
                if (language) language.open = false;
                input.focus({preventScroll:true});
            } else toggle.focus({preventScroll:true});
        }
        if (!form.hidden) {
            toggle.setAttribute('aria-label', 'Tutup pencarian Pustaka');
            toggle.title = 'Tutup pencarian';
        }
        toggle.addEventListener('click', () => setOpen(form.hidden));
        form.addEventListener('keydown', event => {
            if (event.key === 'Escape') {event.preventDefault();setOpen(false);}
        });
        form.addEventListener('submit', event => {
            input.value = input.value.trim();
            try {sessionStorage.removeItem(@js('ghPustakaRiwayat_'.(auth()->id() ?? 'guest')));} catch(e) {}
            if (!input.value) {
                event.preventDefault();window.location.assign(form.action);
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setupLibrarySearch, {once:true});
    else setupLibrarySearch();
})();
</script>
