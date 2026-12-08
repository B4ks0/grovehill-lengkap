@php
    $currentLang = app()->getLocale();
    $ghJalur = rtrim(request()->getPathInfo(), '/');
    $ghEnNav = $ghJalur === '/en' || str_starts_with($ghJalur, '/en/');
    $ghDasarNav = $ghEnNav ? gh_slug_id(substr($ghJalur, 3)) : $ghJalur;
    $ghTukarUrl = $ghEnNav ? ($ghDasarNav === '' ? '/' : $ghDasarNav) : '/en' . gh_slug_en($ghDasarNav);
    // The registration confirmation has no English route of its own.
    if (request()->routeIs('registration.done')) $ghTukarUrl = '/en/register';
@endphp
<style>
/* Tombol ganti bahasa yang selalu terlihat (sebelumnya hanya ada di dalam menu). */
.gh-public-lang{display:flex;flex:none;align-items:center;gap:6px;height:42px;padding:0 11px;border:1px solid var(--gh-line);border-radius:12px;background:#fff;color:var(--gh-ink);font:800 13px/1 Nunito,sans-serif;letter-spacing:.04em;text-decoration:none}
.gh-public-lang:hover{background:var(--gh-cream)}
.gh-public-lang:focus-visible{outline:2px solid var(--gh-green);outline-offset:3px}
.gh-home-public-header .gh-public-lang{background:transparent;border-color:rgba(255,255,255,.35);color:#fff}
.gh-home-public-header .gh-public-lang:hover{background:rgba(255,255,255,.15)}
.gh-home-public-header.is-search-open .gh-public-lang{visibility:hidden}
</style>
<div class="flex items-center gap-2">
    @include('blog.header-search')
    @if (! request()->routeIs('blog.*') || ($blogEnglishAvailable ?? true))
        <a href="{{ $ghTukarUrl }}" class="gh-public-lang" lang="{{ $currentLang === 'en' ? 'id' : 'en' }}" hreflang="{{ $currentLang === 'en' ? 'id' : 'en' }}"
           aria-label="{{ $currentLang === 'en' ? 'Ganti ke Bahasa Indonesia' : 'Switch to English' }}" title="{{ $currentLang === 'en' ? 'Ganti ke Bahasa Indonesia' : 'Switch to English' }}">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/></svg>
            <span aria-hidden="true">{{ $currentLang === 'en' ? 'ID' : 'EN' }}</span>
        </a>
    @endif
    @include('blog.mobile-menu')
</div>
