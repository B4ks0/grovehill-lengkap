<style>
.gh-blog-mobile-header>nav{position:relative}
.gh-blog-mobile-header>nav>a,.gh-blog-mobile-header>nav>div{animation:none!important;transform:none!important}
.gh-blog-search-toggle{display:flex;flex:none;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid var(--gh-line);border-radius:12px;background:#fff;color:var(--gh-ink)}
.gh-blog-header-search[hidden]{display:none}
.gh-blog-header-search{position:absolute;inset:0 16px;display:flex;align-items:center;gap:8px;background:#fff;z-index:60}
.gh-blog-header-search input{flex:1;min-width:0;height:42px;border:1px solid var(--gh-line);border-radius:12px;padding:0 12px;font-size:16px}
.gh-blog-header-search button{flex:none;width:42px;height:42px;display:flex;align-items:center;justify-content:center;border-radius:12px;color:var(--gh-green-dark)}
.gh-blog-mobile-header.is-search-open>nav> :not(.gh-blog-header-actions){visibility:hidden}
.gh-blog-mobile-header.is-search-open .gh-blog-header-actions>:not(.gh-blog-header-search){visibility:hidden}
.gh-blog-search-toggle:focus-visible,.gh-blog-header-search button:focus-visible{outline:2px solid var(--gh-green);outline-offset:3px}
@media(min-width:640px){.gh-blog-header-search{inset-inline:24px}}
.gh-home-public-header .gh-blog-search-toggle,.gh-home-public-header .gh-blog-mobile-menu summary{background:transparent;border-color:rgba(255,255,255,.35);color:#fff}
.gh-home-public-header.is-search-open{background:#fff!important}
</style>
<button type="button" class="gh-blog-search-toggle" data-blog-search-open aria-label="{{ app()->getLocale() === 'en' ? 'Search website' : 'Cari di website' }}" aria-expanded="false" aria-controls="gh-blog-header-search">
    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path stroke-linecap="round" d="m16 16 5 5"/></svg>
</button>
<form hidden id="gh-blog-header-search" class="gh-blog-header-search" role="search" method="GET" action="{{ route(app()->getLocale() === 'en' ? 'en.blog.index' : 'blog.index') }}">
    <label class="sr-only" for="gh-blog-header-query">{{ app()->getLocale() === 'en' ? 'Search website' : 'Cari di website' }}</label>
    <input id="gh-blog-header-query" type="search" name="q" maxlength="120" value="{{ request('q', '') }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search articles or pages…' : 'Cari artikel atau halaman…' }}">
    @if (request()->routeIs('blog.index', 'en.blog.index') && request()->filled('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
    <button type="submit" aria-label="{{ app()->getLocale() === 'en' ? 'Search' : 'Cari' }}"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path stroke-linecap="round" d="m16 16 5 5"/></svg></button>
    <button type="button" data-blog-search-close aria-label="{{ app()->getLocale() === 'en' ? 'Close search' : 'Tutup pencarian' }}"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg></button>
</form>
<script>
(() => {
    const toggle = document.querySelector('[data-blog-search-open]');
    const form = document.getElementById('gh-blog-header-search');
    if (!toggle || !form) return;
    const header = toggle.closest('header');
    toggle.parentElement.classList.add('gh-blog-header-actions');
    const close = () => {form.hidden = true;header.classList.remove('is-search-open');toggle.setAttribute('aria-expanded', 'false');toggle.focus({preventScroll:true});};
    toggle.addEventListener('click', () => {
        const menu = document.querySelector('[data-blog-mobile-menu]');if(menu) menu.open = false;
        form.hidden = false;header.classList.add('is-search-open');toggle.setAttribute('aria-expanded', 'true');form.querySelector('input[type=search]').focus({preventScroll:true});
    });
    form.querySelector('[data-blog-search-close]').addEventListener('click', close);
    form.addEventListener('keydown', event => {if(event.key === 'Escape'){event.preventDefault();close();}});
})();
</script>
