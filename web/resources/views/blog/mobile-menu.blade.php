<style>
.gh-blog-mobile-menu{display:block;position:relative;flex:none}
.gh-blog-mobile-menu:not([open]) .gh-blog-menu-panel{display:none}
@media(max-width:639px){
    .gh-blog-mobile-header [data-gh-public-auth]{display:none}
    .gh-blog-mobile-menu{display:block}
}
.gh-blog-mobile-menu summary{list-style:none;display:flex;width:42px;height:42px;align-items:center;justify-content:center;border:1px solid var(--gh-line);border-radius:12px;background:#fff;color:var(--gh-ink);cursor:pointer}
.gh-blog-mobile-menu summary::-webkit-details-marker{display:none}
.gh-blog-mobile-menu summary:focus-visible,.gh-blog-mobile-menu a:focus-visible,.gh-blog-mobile-menu button:focus-visible{outline:2px solid var(--gh-green);outline-offset:3px}
.gh-blog-menu-close{display:none}.gh-blog-mobile-menu[open] .gh-blog-menu-open{display:none}.gh-blog-mobile-menu[open] .gh-blog-menu-close{display:block}
.gh-blog-menu-panel{position:absolute;right:0;top:50px;width:min(280px,calc(100vw - 32px));padding:8px;background:#fff;border:1px solid var(--gh-line);border-radius:16px;box-shadow:0 12px 36px rgba(26,52,37,.14);z-index:55}
.gh-blog-menu-panel a,.gh-blog-menu-panel button{display:flex;align-items:center;width:100%;padding:12px 14px;font-size:14px;font-weight:800;border:0;border-radius:10px;background:transparent;color:var(--gh-ink);text-align:left;text-decoration:none}
.gh-blog-menu-panel a:hover,.gh-blog-menu-panel button:hover{background:var(--gh-cream)}
.gh-blog-menu-panel a[aria-current]{color:var(--gh-green-dark);background:var(--gh-mint)}
.gh-blog-menu-panel .gh-blog-menu-account{border-top:1px solid var(--gh-line);margin-top:6px;padding-top:6px}
.gh-blog-menu-account a,.gh-blog-menu-account button{color:var(--gh-green-dark)}
</style>
<details class="gh-blog-mobile-menu" data-blog-mobile-menu>
    <summary aria-label="{{ app()->getLocale() === 'en' ? 'Website menu' : 'Menu website' }}" aria-controls="gh-blog-menu-panel">
        <svg class="gh-blog-menu-open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <svg class="gh-blog-menu-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
    </summary>
    <nav class="gh-blog-menu-panel" id="gh-blog-menu-panel" aria-label="{{ app()->getLocale() === 'en' ? 'Website navigation' : 'Navigasi website' }}">
        <a href="{{ gh_url('/paket') }}" @if(request()->routeIs('paket.*', 'en.paket.*')) aria-current="page" @endif>{{ __('nav_paket') }}</a>
        <a href="{{ route(app()->getLocale() === 'en' ? 'en.blog.index' : 'blog.index') }}" @if(request()->routeIs('blog.*', 'en.blog.*')) aria-current="page" @endif>Blog</a>
        <a href="{{ gh_url('/galeri') }}" @if(request()->routeIs('gallery.*', 'en.gallery.*')) aria-current="page" @endif>{{ app()->getLocale() === 'en' ? 'Gallery' : 'Galeri' }}</a>
        <a href="{{ gh_url('/tentang') }}" @if(request()->routeIs('tentang', 'en.tentang')) aria-current="page" @endif>{{ __('nav_tentang') }}</a>
        <a href="{{ gh_url('/faq') }}" @if(request()->routeIs('faq', 'en.faq')) aria-current="page" @endif>FAQ</a>
        @if (!request()->routeIs('blog.*') || $blogEnglishAvailable)
            <a href="{{ $ghTukarUrl }}" lang="{{ $currentLang === 'en' ? 'id' : 'en' }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="flex:none;margin-right:10px"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/></svg>{{ $currentLang === 'en' ? 'Bahasa Indonesia' : 'English' }} <span aria-hidden="true" style="margin-left:auto">EN / ID</span></a>
        @endif
        <div class="gh-blog-menu-account">
            @auth
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ app()->getLocale() === 'en' ? 'Log out' : 'Keluar' }}</button></form>
            @else
                <a href="{{ route('login') }}">{{ __('Log in') }}</a>
            @endauth
        </div>
    </nav>
</details>
<script>
(() => {
    const menu = document.querySelector('[data-blog-mobile-menu]');
    if (!menu) return;
    document.addEventListener('click', event => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            event.preventDefault();menu.open = false;menu.querySelector('summary').focus();
        }
    });

})();
</script>
