@props(['title' => null, 'parentDashboard' => false, 'pageTitle' => null, 'seoDescription' => null, 'blogEnglishAvailable' => true])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Grovehill and Co LMS' }}</title>
    @include('partials.seo')
    @stack('head')
    <meta name="theme-color" content="#54b948">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Grovehill">
    <link rel="icon" href="/favicon.ico?v=20260608-1920" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="/pwa/icon-192.png?v=20260608-1920">
    <link rel="manifest" href="/manifest.webmanifest?v=20261015-lms-2">
    <link rel="apple-touch-icon" href="/pwa/icon-192.png?v=20260608-1920">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Page loader --}}
    <style>
        @keyframes _gh-spin  { to{transform:rotate(360deg);} }
        @keyframes _gh-color { 0%,33%{background:#54b948}34%,66%{background:#29a9df}67%,100%{background:#f5b61e} }
        #gh-instant-loader {
            position:fixed;inset:0;z-index:999999;
            display:flex;align-items:center;justify-content:center;
            background:#fff;
            opacity:0;visibility:hidden;pointer-events:none;
            transition:opacity .4s ease,visibility 0s linear .4s;
        }
        #gh-instant-loader.show {
            opacity:1;visibility:visible;pointer-events:auto;
            transition:opacity .4s ease,visibility 0s;
        }
        #gh-instant-loader .sq {
            width:52px;height:52px;border-radius:16px;
            animation:_gh-spin .9s linear infinite,_gh-color 1.5s steps(1,end) infinite;
        }
    </style>
    <script>
        // Detect incoming navigation flag — show loader before content renders
        try {
            if (sessionStorage.getItem('gh_nav')) {
                document.documentElement.setAttribute('data-gh-nav','1');
            }
        } catch(e) {}
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js?v=20261015-lms-2', {
                    scope: '/',
                    updateViaCache: 'none'
                }).then(function (registration) {
                    registration.update().catch(function () {});
                }).catch(function () {});
            });
        }
    </script>
    <style>
        /* Pertahankan bottom navigation secara visual saat berpindah halaman portal. */
        @view-transition { navigation: auto; }
        .gh-bottom-nav { view-transition-name: gh-persistent-bottom-nav; }
        ::view-transition-group(gh-persistent-bottom-nav),
        ::view-transition-old(gh-persistent-bottom-nav),
        ::view-transition-new(gh-persistent-bottom-nav) {
            animation-duration: 0s;
            animation-name: none;
            mix-blend-mode: normal;
        }

        /* Perbaikan scroll: konten selalu bisa di-scroll penuh & tidak ketutup bottom nav / safe-area device */
        body.student-shell {
            padding-bottom: calc(76px + env(safe-area-inset-bottom, 0px)) !important;
        }
        body.focused-practice-shell {
            padding-bottom: 0 !important;
        }
        /* Loader hanya menutup konten. Bottom bar tetap terlihat dan tidak berkedip. */
        body.student-shell #gh-instant-loader {
            bottom: calc(68px + env(safe-area-inset-bottom, 0px));
        }
        body.focused-practice-shell #gh-instant-loader {
            bottom: 0;
        }
        .gh-bottom-nav {
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
        /* Pakai SMALL viewport height (svh) — STATIS, tidak ikut resize saat bar browser
           sembunyi/muncul ketika scroll. (dvh dinamis dulu bikin viewport resize saat scroll
           sehingga area tap meleset di Android Chrome.) */
        @supports (min-height: 100svh) {
            body.min-h-screen { min-height: 100svh; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('grovehill/video-quality/player-v1.css') }}">
    <script src="{{ asset('grovehill/video-quality/player-v3.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('grovehill/video-quality/media-v3.css') }}">
    <script src="{{ asset('grovehill/video-quality/media-v4.js') }}" defer></script>
    @if (request()->routeIs('portal*', 'parent.*'))
    <script src="/pwa/lms-install-v1.js?v=20261015-3" defer></script>
    @endif
</head>
@php
    $isMaterialDetail = request()->routeIs('portal.materials.show');
    $isFocusedPractice = request()->routeIs('portal.activities.show', 'portal.assignments.exam', 'portal.quizzes.show');
    $practiceActivity = request()->routeIs('portal.activities.show') ? request()->route('activity') : null;
    $practiceQuestionTotal = $practiceActivity ? max(count($practiceActivity->questions ?? []), 1) : 0;
    $practiceLevelLabel = $practiceActivity
        ? ($practiceActivity->level === 'pre-a1' ? 'Pre-A1' : strtoupper($practiceActivity->level))
        : null;
    $showParentShell = $parentDashboard || request()->routeIs('parent.*');
    $isParentAdminPage = $showParentShell && ! request()->routeIs('parent.dashboard');
    $showStudentShell = ($showParentShell || request()->routeIs('portal*')) && ! $isMaterialDetail;
    $isStudentHome = $showStudentShell && ! $showParentShell && request()->routeIs('portal');
    $studentPageTitle = $pageTitle ?? match (true) {
        request()->routeIs('portal') => 'Home',
        request()->routeIs('portal.sessions*', 'portal.materials*') => 'Sesi Belajar',
        request()->routeIs('portal.library*') => 'Pustaka',
        request()->routeIs('portal.assignments*', 'portal.activities*') => 'Latihan',
        request()->routeIs('portal.quizzes*') => 'Quiz',
        request()->routeIs('portal.bloom*') => 'Peta Kemampuan Bloom',
        request()->routeIs('portal.profile*') => 'Profil',
        request()->routeIs('parent.plan*') => 'Rencana Belajar',
        request()->routeIs('parent.billing*') => 'Pembayaran',
        request()->routeIs('parent.reports*') => 'Laporan',
        request()->routeIs('portal.guide*') => 'Panduan',
        default => 'LMS',
    };
    $showGuideShortcut = $showStudentShell && ! $showParentShell;
    // Program siswa (privat/classroom) → simbol logo di header student shell.
    $studentProgram = ($showStudentShell && auth()->check() && (auth()->user()->program ?? null) === 'classroom')
        ? 'classroom' : 'privat';
    $showFooter = request()->routeIs('home', 'paket.index', 'paket.show', 'faq', 'tentang', 'privacy', 'daftar', 'blog.*', 'gallery.*', 'en.*');
    $isPublicHome = request()->routeIs('home', 'en.home');
    $usePublicHeader = ! $showStudentShell && ! $isMaterialDetail && request()->routeIs(
        'home', 'en.home', 'paket.*', 'en.paket.*', 'faq', 'en.faq',
        'tentang', 'en.tentang', 'privacy', 'en.privacy', 'daftar', 'en.daftar',
        'blog.*', 'en.blog.*', 'gallery.*', 'en.gallery.*', 'registration.done'
    );
    $instructorContact = ($showStudentShell && auth()->check())
        ? grovehill_student_instructor_contact(auth()->user())
        : null;
    // Akun tidak aktif → penghalang total. Defensif: hanya blokir kalau kolom `is_active`
    // ADA & bernilai 0 untuk siswa. Kalau kolom belum ada (null) → TIDAK memblokir siapa pun.
    // Preserve the parent dashboard's read-only access when a student account is inactive.
    $accountInactive = ! $showParentShell && auth()->check()
        && (auth()->user()->role ?? null) === 'student'
        && auth()->user()->getAttribute('is_active') !== null
        && (int) auth()->user()->getAttribute('is_active') === 0;
    $inactiveInstructor = $accountInactive
        ? grovehill_student_instructor_contact(auth()->user())
        : null;
    // Checkpoint navigasi utama: setiap bagian mengingat halaman terakhirnya sendiri.
    $ghCheckpointSection = match (true) {
        request()->routeIs('portal') && ! request()->routeIs('portal.*') => 'home',
        request()->routeIs('portal.materials*', 'portal.sessions*') => 'materi',
        request()->routeIs('portal.library*') => 'pustaka',
        default => null,
    };
    $ghCheckpointUser = auth()->check() ? (string) auth()->id() : 'guest';
@endphp
<body class="min-h-screen antialiased {{ $showStudentShell ? 'student-shell pb-[68px]' : '' }} {{ $isFocusedPractice ? 'focused-practice-shell' : '' }} {{ $isPublicHome ? 'home-shell' : '' }} {{ request()->routeIs('blog.*', 'en.blog.*') ? 'gh-blog-shell' : '' }}">

    @if (request()->routeIs('portal*') && auth()->check())
        <script>
        (() => {
            const section = @js($ghCheckpointSection);
            const storagePrefix = @js('gh_portal_checkpoint_'.$ghCheckpointUser.'_');
            const fallbacks = {
                home: @js(route('portal')),
                materi: @js(route('portal.sessions')),
                pustaka: @js(route('portal.library')),
            };

            // Jika login diarahkan ke bagian selain Beranda, penanda welcome langsung habis.
            if (section !== 'home') {
                try {
                    sessionStorage.removeItem('gh_just_logged_in');
                    sessionStorage.removeItem('gh_login_t');
                    sessionStorage.removeItem('gh_login_target');
                } catch (e) {}
            }

            function pathInside(candidate, base) {
                return candidate === base || candidate.startsWith(base + '/');
            }

            function valid(sectionName, candidate) {
                try {
                    const url = new URL(candidate, window.location.origin);
                    if (url.origin !== window.location.origin) return false;
                    const materialBase = new URL(fallbacks.materi).pathname.replace(/\/$/, '');
                    const legacyMaterialBase = materialBase.replace(/\/sessions$/, '/materials');
                    const libraryBase = new URL(fallbacks.pustaka).pathname.replace(/\/$/, '');
                    const homePath = new URL(fallbacks.home).pathname.replace(/\/$/, '') || '/';
                    if (sectionName === 'home') return (url.pathname.replace(/\/$/, '') || '/') === homePath;
                    if (sectionName === 'materi') {
                        return pathInside(url.pathname, materialBase) || pathInside(url.pathname, legacyMaterialBase);
                    }
                    if (sectionName === 'pustaka') return pathInside(url.pathname, libraryBase);
                } catch (e) {}
                return false;
            }

            function checkpointUrl(sectionName, candidate) {
                const url = new URL(candidate, window.location.origin);
                if (sectionName === 'pustaka') {
                    // Asal kunjungan hanya berlaku untuk perjalanan saat ini, bukan checkpoint menu.
                    url.searchParams.delete('dari');
                    url.searchParams.delete('dari_sesi');
                    url.searchParams.delete('dari_pencarian');
                    url.searchParams.delete('halaman_pencarian');
                }
                return url.pathname + url.search + url.hash;
            }

            function menuTarget(sectionName) {
                // Mengetuk menu Pustaka ketika sudah di Pustaka selalu membuka daftar utamanya.
                return sectionName === 'pustaka' && section === 'pustaka'
                    ? fallbacks.pustaka : read(sectionName);
            }

            function read(sectionName) {
                const fallback = fallbacks[sectionName] || fallbacks.home;
                try {
                    const saved = localStorage.getItem(storagePrefix + sectionName);
                    if (!saved || !valid(sectionName, saved)) return fallback;
                    const clean = checkpointUrl(sectionName, saved);
                    if (clean !== saved) localStorage.setItem(storagePrefix + sectionName, clean);
                    return clean;
                } catch (e) {
                    return fallback;
                }
            }

            function saveCurrent() {
                if (!section || !valid(section, window.location.href)) return;
                try {
                    localStorage.setItem(
                        storagePrefix + section,
                        checkpointUrl(section, window.location.href)
                    );
                } catch (e) {}
            }

            function applyLinks() {
                document.querySelectorAll('[data-gh-checkpoint-link]').forEach((link) => {
                    link.href = menuTarget(link.dataset.ghCheckpointLink);
                });
            }

            window.ghOpenCheckpoint = function (event, link) {
                const sectionName = link.dataset.ghCheckpointLink;
                const target = menuTarget(sectionName);
                link.href = target;
                if (event && (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
                    return true;
                }
                if (sectionName === 'pustaka') {
                    try { sessionStorage.removeItem(@js('ghPustakaRiwayat_'.$ghCheckpointUser)); } catch (e) {}
                }
                // Tiga menu utama harus terasa instan: pindah langsung tanpa overlay/fade loader.
                if (sectionName === 'home' || sectionName === 'materi' || sectionName === 'pustaka') {
                    if (event && event.preventDefault) event.preventDefault();
                    window.location.assign(target);
                    return false;
                }
                if (typeof window.ghNavigateWithLoader === 'function') {
                    return window.ghNavigateWithLoader(event, target);
                }
                if (event && event.preventDefault) event.preventDefault();
                window.location.assign(target);
                return false;
            };

            saveCurrent();
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', applyLinks, {once: true});
            } else {
                applyLinks();
            }
            window.addEventListener('pageshow', () => {
                saveCurrent();
                applyLinks();
            });
        })();
        </script>
    @endif

    {{-- Instant entry loader (shown before content renders) --}}
    <div id="gh-instant-loader"><div class="sq"></div></div>
    <script>
        // Instantly cover the page if we arrived via a flagged navigation — the loader was
        // already fully covering the previous page (faded in there), so it must continue
        // seamlessly here with no flicker/refade.
        (function() {
            if (document.documentElement.getAttribute('data-gh-nav')) {
                var el = document.getElementById('gh-instant-loader');
                el.style.cssText += ';opacity:1!important;visibility:visible!important;pointer-events:auto!important;transition:none!important';
                el.classList.add('show');
                requestAnimationFrame(function() { el.style.cssText = ''; });
            }
        })();
    </script>

    @if ($accountInactive)
        {{-- ===== Akun tidak aktif: penghalang total (100%), server-rendered & tak bisa ditutup ===== --}}
        <style>html.gh-locked, html.gh-locked body { overflow: hidden !important; height: 100%; touch-action: none; }</style>
        <div id="gh-account-inactive"
             role="dialog" aria-modal="true" aria-labelledby="gh-inactive-title"
             style="position:fixed; inset:0; z-index:2147483647; display:flex; align-items:center; justify-content:center; padding:24px; background:linear-gradient(160deg,#ffffff 0%,var(--gh-cream,#fbf7ef) 100%);">
            <div style="width:100%; max-width:24rem; text-align:center;">
                <span style="margin:0 auto; display:flex; height:4.5rem; width:4.5rem; align-items:center; justify-content:center; border-radius:22px; background:var(--gh-yellow-bg,#fdf0cf); color:var(--gh-yellow-dark,#b8860b);">
                    <svg style="height:2.25rem;width:2.25rem" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M10.34 3.94 1.82 18a1.5 1.5 0 0 0 1.29 2.25h17.78a1.5 1.5 0 0 0 1.29-2.25L13.66 3.94a1.5 1.5 0 0 0-2.58 0Z"/>
                    </svg>
                </span>
                <h1 id="gh-inactive-title" style="margin-top:1.25rem; font-size:1.5rem; line-height:1.15; font-weight:900; color:var(--gh-ink,#131826); font-family:Fredoka,sans-serif;">Akun Tidak Aktif</h1>
                <p style="margin-top:.75rem; font-size:.95rem; line-height:1.6; color:var(--gh-body,#3f4756);">
                    Akun anak saat ini sedang <strong>tidak aktif</strong>, jadi fitur LMS belum bisa dibuka. Silakan hubungi instruktur untuk informasi kenapa akun tidak aktif.
                </p>
                <a href="{{ $inactiveInstructor['url'] ?? 'https://wa.me/6280000000001' }}" target="_blank" rel="noopener noreferrer"
                   style="margin-top:1.5rem; display:inline-flex; align-items:center; justify-content:center; gap:.5rem; width:100%; border-radius:9999px; background:var(--gh-green,#54b948); padding:.85rem 1rem; font-size:.95rem; font-weight:800; color:#ffffff; text-decoration:none;">
                    <svg style="height:1.15rem;width:1.15rem" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106a1.125 1.125 0 0 0-1.173.417l-.97 1.293a1.125 1.125 0 0 1-1.21.38 12.035 12.035 0 0 1-7.143-7.143 1.125 1.125 0 0 1 .38-1.21l1.293-.97a1.125 1.125 0 0 0 .417-1.173L6.963 3.102A1.125 1.125 0 0 0 5.872 2.25H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/>
                    </svg>
                    {{ ($inactiveInstructor['is_fallback'] ?? true) ? 'Hubungi Instruktur' : 'Hubungi '.$inactiveInstructor['name'] }}
                </a>
                <form method="POST" action="{{ route('logout') }}" style="margin-top:.75rem;">
                    @csrf
                    <button type="submit" style="width:100%; background:none; border:none; padding:.5rem; font-size:.8rem; font-weight:700; color:var(--gh-muted,#8b93a3); cursor:pointer;">Keluar</button>
                </form>
            </div>
        </div>
        <script>document.documentElement.classList.add('gh-locked');</script>
    @endif

    <header class="{{ $isPublicHome ? 'absolute inset-x-0 top-0 z-40 bg-transparent' : 'gh-nav sticky top-0 z-40' }} {{ $practiceActivity ? 'practice-header' : '' }} {{ $usePublicHeader ? 'gh-blog-mobile-header' : '' }} {{ $isPublicHome ? 'gh-home-public-header' : '' }}">
        <nav style="{{ $isStudentHome ? 'display:grid;grid-template-columns:minmax(0,1fr) 40px;gap:12px' : ($showStudentShell && (! $showParentShell || $isParentAdminPage) && ! $practiceActivity ? 'display:grid;grid-template-columns:84px minmax(0,1fr) 84px;gap:4px' : '') }}" class="{{ request()->routeIs('portal.library*') && ! $showParentShell ? 'gh-library-header' : '' }} mx-auto flex max-w-7xl items-center {{ $isMaterialDetail ? 'justify-center' : 'justify-between' }} gap-3 px-4 py-3 sm:px-6 lg:px-8">
            @if ($isMaterialDetail)
                <div class="relative flex w-full items-center justify-center">
                    <a href="{{ route('portal.materials') }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.materials') }}')"
                       class="absolute left-0 flex h-10 w-10 items-center justify-center rounded-full bg-[var(--gh-cream)] text-[color:var(--gh-green-dark)]"
                       aria-label="Kembali">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                    </a>
                    <h1 style="margin:0;padding:0 88px;text-align:center;font-size:20px;font-weight:800">{{ $studentPageTitle }}</h1>
                    <img style="position:absolute;right:0;width:76px;height:38px;object-fit:contain"
                         src="{{ asset('grovehill/grovehill-logo-web.webp') }}" alt="Grovehill and Co">
                </div>
            @elseif ($practiceActivity)
                <div class="practice-header-content">
                    <a href="{{ route('portal.activities.index', $practiceActivity->level) }}" data-practice-exit
                       class="rounded-full bg-[var(--gh-cream)] px-3 py-2 text-xs font-black text-[color:var(--gh-green-dark)]">
                        Keluar
                    </a>
                    <div class="min-w-0 text-center">
                        <h1 class="practice-header-title">{{ $practiceActivity->title }}</h1>
                        <p class="mt-0.5 truncate text-[10px] font-bold text-[color:var(--gh-muted)]">
                            <span id="practiceCounter">Bagian 1 dari {{ $practiceQuestionTotal }}</span>
                            <span aria-hidden="true"> · </span>{{ $practiceLevelLabel }}
                            <span aria-hidden="true"> · </span>Tidak disimpan
                        </p>
                    </div>
                    <button type="button" data-practice-restart
                            class="rounded-full border-0 bg-[var(--gh-cream)] px-3 py-2 text-xs font-black text-[color:var(--gh-green-dark)]">
                        Ulangi
                    </button>
                </div>
            @elseif ($showStudentShell)
                @if ($isStudentHome)
                    @include('portal._home-identity', ['student' => auth()->user()])
                @elseif ($showParentShell)
                    <img style="{{ $isParentAdminPage ? 'display:block;width:84px;max-width:100%;height:32px;object-fit:contain;object-position:left center' : 'height:2rem;width:auto;max-width:132px;flex:none' }}"
                         src="{{ asset('storage/images/program-'.$studentProgram.'-tight.png') }}?v=2"
                         alt="{{ $studentProgram === 'classroom' ? 'Les Classroom' : 'Les Privat' }}">
                    @if ($isParentAdminPage)
                        <h1 style="margin:0;text-align:center;font-size:clamp(14px,3.8vw,20px);font-weight:800;line-height:1.3;overflow-wrap:anywhere;color:var(--gh-ink)">{{ $studentPageTitle }}</h1>
                    @endif
                @else
                    <img style="display:block;width:84px;max-width:100%;height:32px;object-fit:contain;object-position:left center"
                         src="{{ asset('storage/images/program-'.$studentProgram.'-tight.png') }}?v=2"
                         alt="{{ $studentProgram === 'classroom' ? 'Les Classroom' : 'Les Privat' }}">
                    <h1 style="margin:0;text-align:center;font-size:clamp(14px,3.8vw,20px);font-weight:800;line-height:1.3;overflow-wrap:anywhere;color:var(--gh-ink)">{{ $studentPageTitle }}</h1>
                @endif
                {{-- Aksi header: bahasa khusus Pustaka dan panduan. --}}
                <div class="flex items-center gap-1" style="margin-left:auto">
                    @if ($showParentShell)
                        @unless ($isParentAdminPage)<span class="gh-pill bg-[var(--gh-mint)] px-3 py-1 text-xs font-black text-[color:var(--gh-green-dark)]">Orang tua / wali</span>@endunless
                        @if(request()->routeIs('parent.bloom*')) @include('parent.bloom-language') @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex h-10 w-10 items-center justify-center rounded-full text-[color:var(--gh-muted)] transition hover:bg-[var(--gh-cream)]" aria-label="Keluar" title="Keluar">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 8V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2v-3M3 12h12m-9-3-3 3 3 3"/></svg>
                            </button>
                        </form>
                    @endif
                    @if (request()->routeIs('portal.library*') && ! $showParentShell)
                        @include('portal._library-header-menu')
                    @endif
                    @if ($showGuideShortcut && ! (request()->routeIs('portal.library*') && ! $showParentShell))
                        <a href="{{ route('portal.guide') }}"
                           class="flex h-10 w-10 items-center justify-center rounded-full text-[color:var(--gh-muted)] transition hover:bg-[var(--gh-cream)] hover:text-[color:var(--gh-body)]"
                           aria-label="Panduan penggunaan" title="Panduan penggunaan">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v6" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7h.01" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </a>
                    @endif
                </div>
            @else
                <a href="{{ gh_url('/') }}" class="flex min-w-0 items-center">
                    <img
                        class="{{ $isPublicHome ? 'h-14 w-auto sm:h-16' : 'gh-logo' }}"
                        src="{{ asset('grovehill/grovehill-logo-web.webp') }}"
                        width="287" height="144"
                        alt="Grovehill and Co">
                </a>
            @endif
            @if ($usePublicHeader)
                @include('public.header-actions')
            @else
            @unless ($showStudentShell || $isMaterialDetail)
                @if ($showFooter)
                    <div class="gh-nav-publik hidden items-center gap-2 sm:flex">
                        <a href="{{ gh_url('/paket') }}"
                           class="{{ $isPublicHome ? 'rounded-[7px] px-3 py-2 text-sm font-bold text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-3 py-2 text-sm font-bold text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}">{{ __('nav_paket') }}</a>
                        <a href="{{ gh_url('/tentang') }}"
                           class="{{ $isPublicHome ? 'rounded-[7px] px-3 py-2 text-sm font-bold text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-3 py-2 text-sm font-bold text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}">{{ __('nav_tentang') }}</a>
                        <a href="{{ route(app()->getLocale() === 'en' ? 'en.blog.index' : 'blog.index') }}"
                           class="{{ $isPublicHome ? 'rounded-[7px] px-3 py-2 text-sm font-bold text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-3 py-2 text-sm font-bold text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}">Blog</a>
                        <a href="{{ gh_url('/faq') }}"
                           class="{{ $isPublicHome ? 'rounded-[7px] px-3 py-2 text-sm font-bold text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-3 py-2 text-sm font-bold text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}">FAQ</a>
                    </div>
                @endif
                <div class="{{ $isPublicHome ? 'flex items-center gap-1 rounded-[10px] border border-white/20 bg-white/20 p-1 shadow-lg backdrop-blur-md' : 'flex items-center gap-2' }}">
                    @auth
                        <form data-gh-public-auth method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="{{ $isPublicHome ? 'rounded-[7px] bg-white/10 px-4 py-2 text-sm font-bold text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-4 py-2 text-sm text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}">Log out</button>
                        </form>
                    @else
                        <a data-gh-public-auth href="{{ route('login') }}" class="{{ $isPublicHome ? 'rounded-[7px] bg-white/10 px-4 py-2 text-sm font-bold text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-4 py-2 text-sm text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}">{{ __('Log in') }}</a>
                    @endauth
                    {{-- Language switcher --}}
                    @php
                        // Halaman publik: bahasa ditentukan URL (/… vs /en/…), bukan sesi,
                        // supaya tiap versi punya alamat sendiri yang bisa diindeks.
                        // Halaman portal tetap memakai pengalih berbasis sesi.
                        $currentLang = app()->getLocale();
                        $ghJalur     = rtrim(request()->getPathInfo(), '/');
                        $ghEnNav     = $ghJalur === '/en' || str_starts_with($ghJalur, '/en/');
                        $ghDasarNav  = $ghEnNav ? gh_slug_id(substr($ghJalur, 3)) : $ghJalur;
                        $ghTukarUrl  = $showFooter
                            ? ($ghEnNav ? ($ghDasarNav === '' ? '/' : $ghDasarNav) : '/en' . gh_slug_en($ghDasarNav))
                            : route('lang.switch', $currentLang === 'en' ? 'id' : 'en');
                    @endphp
                    @if (! request()->routeIs('blog.*', 'en.blog.*'))
                    <a href="{{ $ghTukarUrl }}"
                       class="{{ $isPublicHome ? 'rounded-[7px] bg-white/10 px-3 py-2 text-xs font-black text-white drop-shadow hover:bg-white/25' : 'gh-pill border border-[var(--gh-line)] bg-white px-3 py-2 text-xs font-black text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]' }}"
                       title="{{ $currentLang === 'en' ? 'Switch to Indonesian' : 'Switch to English' }}">
                        <span class="{{ $isPublicHome ? ($currentLang === 'en' ? 'text-white' : 'text-white/65') : ($currentLang === 'en' ? 'text-[color:var(--gh-green-dark)]' : 'text-[color:var(--gh-muted)]') }}">EN</span>
                        <span class="{{ $isPublicHome ? 'mx-0.5 text-white/40' : 'mx-0.5 text-[color:var(--gh-line)]' }}">/</span>
                        <span class="{{ $isPublicHome ? ($currentLang === 'id' ? 'text-white' : 'text-white/65') : ($currentLang === 'id' ? 'text-[color:var(--gh-green-dark)]' : 'text-[color:var(--gh-muted)]') }}">ID</span>
                    </a>
                    @endif
                    @if (request()->routeIs('blog.*', 'en.blog.*'))
                        @include('blog.header-search')
                        @include('blog.mobile-menu')
                    @endif
                </div>
            @endunless
            @endif
        </nav>
        @if ($showFooter && ! $usePublicHeader)
            <style>.gh-public-mobile-links{display:flex;justify-content:center;gap:24px;padding:8px 16px 12px;font-size:13px;font-weight:800;color:{{ $isPublicHome ? '#fff' : 'var(--gh-ink)' }}}@media(min-width:640px){.gh-public-mobile-links{display:none}}</style>
            <nav class="gh-public-mobile-links" aria-label="{{ app()->getLocale() === 'en' ? 'Website navigation' : 'Menu website' }}">
                <a href="{{ gh_url('/paket') }}">{{ __('nav_paket') }}</a>
                <a href="{{ route(app()->getLocale() === 'en' ? 'en.blog.index' : 'blog.index') }}" @if(request()->routeIs('blog.*', 'en.blog.*')) aria-current="page" @endif>Blog</a>
                <a href="{{ gh_url('/tentang') }}">{{ __('nav_tentang') }}</a>
                <a href="{{ gh_url('/galeri') }}">{{ app()->getLocale() === 'en' ? 'Gallery' : 'Galeri' }}</a>
                <a href="{{ gh_url('/faq') }}">FAQ</a>
            </nav>
        @endif
    </header>

    @if (session('status'))
        <div class="border-b border-[var(--gh-line)] bg-[var(--gh-mint)] px-4 py-3 text-center text-sm font-bold text-[color:var(--gh-green-dark)]">
            {{ session('status') }}
        </div>
    @endif

    @php $ghRemahTampil = $isFocusedPractice ? [] : gh_remah(); @endphp

    <main>
        @if ($ghRemahTampil)
            <nav aria-label="{{ __('bc_label') }}" class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <ol class="flex flex-wrap items-center gap-2 text-sm font-semibold text-[color:var(--gh-muted)]">
                    @foreach ($ghRemahTampil as $ghR)
                        @unless ($loop->first)
                            <li aria-hidden="true" class="text-[color:var(--gh-line)]">&rsaquo;</li>
                        @endunless
                        <li>
                            @if ($loop->last)
                                <span class="text-[color:var(--gh-ink)]" aria-current="page">{{ $ghR['nama'] }}</span>
                            @else
                                <a href="{{ $ghR['url'] }}" class="hover:text-[color:var(--gh-ink)]">{{ $ghR['nama'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        {{ $slot }}
    </main>

    @if ($showParentShell)
        @include('parent.navigation')
    @endif

    @if ($showStudentShell && ! $showParentShell && ! $isFocusedPractice)
        @php
            $isHome      = request()->routeIs('portal') && !request()->routeIs('portal.*');
            $isMateri    = request()->routeIs('portal.materials*') || request()->routeIs('portal.sessions*');
            $isLibrary   = request()->routeIs('portal.library*');
            $isLatihan   = request()->routeIs('portal.assignments', 'portal.activities.*');
            $isSesi      = request()->routeIs('portal.calendar*');
            $isMore      = request()->routeIs('portal.profile*', 'portal.bloom*', 'portal.quizzes*', 'portal.guide*');
            $navOn  = 'text-[var(--gh-green-dark)]';
            $navOff = 'text-[var(--gh-muted)]';
        @endphp

        {{-- Backdrop --}}
        <div id="gh-more-backdrop"
             onclick="ghCloseMore()"
             class="fixed inset-0 z-40 hidden bg-black/40"
             style="backdrop-filter:blur(2px)"></div>

        {{-- More bottom sheet --}}
        <div id="gh-more-sheet"
             class="fixed inset-x-0 bottom-0 z-50 translate-y-full transition-transform duration-300 ease-out">
            <div class="max-h-[85vh] overflow-y-auto rounded-t-[28px] border-t border-[var(--gh-line)] bg-white px-5 pb-10 pt-3 shadow-2xl">
                <div class="mx-auto mb-4 h-1 w-12 rounded-full bg-[var(--gh-line)]"></div>
                <p class="mb-4 text-center text-xs font-bold uppercase tracking-widest text-[var(--gh-muted)]" style="font-family:Fredoka">Menu lainnya</p>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" data-gh-install-open data-gh-install-menu hidden
                            class="flex items-center gap-3 rounded-[18px] bg-[var(--gh-blue-bg)] p-4 text-left active:scale-95 transition-transform">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-blue)]"><svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M11 3h9m-4.5 0v9m-3-3 3 3 3-3M9 18h4"/></svg></span>
                        <span><span class="block text-sm font-bold text-[var(--gh-ink)]" style="font-family:Fredoka">Pasang aplikasi</span><span class="block text-xs text-[var(--gh-muted)]">LMS di layar utama</span></span>
                    </button>
                    <a href="{{ route('portal.profile') }}" onclick="ghCloseMore()"
                       class="flex items-center gap-3 rounded-[18px] bg-[var(--gh-blue-bg)] p-4 active:scale-95 transition-transform">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-blue)]">
                            <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[var(--gh-ink)]" style="font-family:Fredoka">Profil</p>
                            <p class="text-xs text-[var(--gh-muted)]">Info akun</p>
                        </div>
                    </a>
                    <a href="{{ route('portal.bloom') }}" onclick="ghCloseMore()"
                       class="flex items-center gap-3 rounded-[18px] bg-[var(--gh-yellow-bg)] p-4 active:scale-95 transition-transform">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-yellow-dark)] text-white text-xl font-black" aria-hidden="true">✦</span>
                        <div><p class="text-sm font-bold text-[var(--gh-ink)]" style="font-family:Fredoka">Kemampuan</p><p class="text-xs text-[var(--gh-muted)]">Peta Bloom</p></div>
                    </a>
                    <a href="{{ route('portal.guide') }}" onclick="ghCloseMore()"
                       class="flex items-center gap-3 rounded-[18px] bg-[var(--gh-cream)] p-4 active:scale-95 transition-transform">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-green)]">
                            <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[var(--gh-ink)]" style="font-family:Fredoka">Panduan</p>
                            <p class="text-xs text-[var(--gh-muted)]">Cara pakai website</p>
                        </div>
                    </a>
                    <a href="{{ $instructorContact['url'] ?? 'https://wa.me/6280000000001' }}" onclick="ghCloseMore()" target="_blank" rel="noopener noreferrer"
                       class="flex items-center gap-3 rounded-[18px] bg-[var(--gh-mint)] p-4 active:scale-95 transition-transform">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-green)]">
                            <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106a1.125 1.125 0 0 0-1.173.417l-.97 1.293a1.125 1.125 0 0 1-1.21.38 12.035 12.035 0 0 1-7.143-7.143 1.125 1.125 0 0 1 .38-1.21l1.293-.97a1.125 1.125 0 0 0 .417-1.173L6.963 3.102A1.125 1.125 0 0 0 5.872 2.25H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[13px] font-bold leading-tight text-[var(--gh-ink)]" style="font-family:Fredoka">Kontak instruktur</p>
                            <p class="truncate text-xs text-[var(--gh-muted)]">
                                {{ ($instructorContact['is_fallback'] ?? true) ? 'Chat via WhatsApp' : 'Chat '.$instructorContact['name'] }}
                            </p>
                        </div>
                    </a>
                    <a href="{{ route('privacy') }}" onclick="ghCloseMore()"
                       class="flex items-center gap-3 rounded-[18px] bg-[var(--gh-cream)] p-4 active:scale-95 transition-transform">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-ink)]">
                            <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.751h-.152c-3.196 0-6.1-1.25-8.25-3.286Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[var(--gh-ink)]" style="font-family:Fredoka">Privasi</p>
                            <p class="text-xs text-[var(--gh-muted)]">Cookie & data</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        {{-- Bottom nav --}}
        <nav class="gh-bottom-nav fixed inset-x-0 bottom-0 z-30">
            <div class="grid" style="grid-template-columns:repeat(5,minmax(0,1fr))">
                <a href="{{ route('portal') }}" data-gh-checkpoint-link="home" onclick="return ghOpenCheckpoint(event, this)"
                   class="gh-nav-item {{ $isHome ? $navOn : $navOff }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span>Home</span>
                    @if ($isHome)<span class="gh-nav-dot"></span>@endif
                </a>
                <a href="{{ route('portal.sessions') }}" data-gh-checkpoint-link="materi" onclick="return ghOpenCheckpoint(event, this)"
                   class="gh-nav-item {{ $isMateri ? $navOn : $navOff }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                    </svg>
                    <span>Sesi</span>
                    @if ($isMateri)<span class="gh-nav-dot"></span>@endif
                </a>
                <a href="{{ route('portal.library') }}" data-gh-checkpoint-link="pustaka" onclick="return ghOpenCheckpoint(event, this)"
                   class="gh-nav-item {{ $isLibrary ? $navOn : $navOff }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                    </svg>
                    <span>Pustaka</span>
                    @if ($isLibrary)<span class="gh-nav-dot"></span>@endif
                </a>
                <a href="{{ route('portal.assignments') }}"
                   class="gh-nav-item {{ $isLatihan ? $navOn : $navOff }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                    </svg>
                    <span>Latihan</span>
                    @if ($isLatihan)<span class="gh-nav-dot"></span>@endif
                </a>
                <button type="button"
                        onclick="ghToggleMore()"
                        id="gh-more-btn"
                        class="gh-nav-item {{ $isMore ? $navOn : $navOff }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                    <span>Lainnya</span>
                    @if ($isMore)<span class="gh-nav-dot"></span>@endif
                </button>
            </div>
        </nav>

        <script>
            function ghToggleMore() {
                const sheet = document.getElementById('gh-more-sheet');
                const backdrop = document.getElementById('gh-more-backdrop');
                if (sheet.classList.contains('translate-y-full')) {
                    sheet.classList.remove('translate-y-full');
                    backdrop.classList.remove('hidden');
                    document.body.style.overflow = 'hidden';
                } else {
                    ghCloseMore();
                }
            }
            function ghCloseMore() {
                document.getElementById('gh-more-sheet').classList.add('translate-y-full');
                document.getElementById('gh-more-backdrop').classList.add('hidden');
                document.body.style.overflow = '';
            }
        </script>
    @endif

    @if ($showFooter)
        <footer class="border-t border-[var(--gh-line)] bg-white">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 text-sm text-[color:var(--gh-body)] sm:px-6 md:grid-cols-3 lg:px-8">
                <div>
                    <img class="h-12 w-auto" src="{{ asset('grovehill/grovehill-logo-web.webp') }}" width="287" height="144" loading="lazy" decoding="async" alt="Grovehill and Co">
                    <p class="mt-2">{{ __('footer_about') }}</p>
                    <nav class="mt-3 flex flex-wrap gap-3 text-sm font-bold">
                        <a href="{{ gh_url('/paket') }}">{{ __('pg_paket_biaya') }}</a>
                        <a href="{{ gh_url('/tentang') }}">{{ __('ftr_tentang_kami') }}</a>
                        <a href="{{ route(app()->getLocale() === 'en' ? 'en.blog.index' : 'blog.index') }}">Blog</a>
                        <a href="{{ gh_url('/galeri') }}">{{ app()->getLocale() === 'en' ? 'Gallery' : 'Galeri' }}</a>
                        <a href="{{ gh_url('/faq') }}">{{ __('pg_pertanyaan_umum') }}</a>
                        <a href="{{ gh_url('/daftar') }}">{{ __('ftr_daftar_les') }}</a>
                        <a href="{{ gh_url('/kebijakan-privasi') }}">{{ __('privacy_footer_link') }}</a>
                    </nav>
                </div>
                <div>
                    <p class="gh-heading font-bold">{{ __('footer_workflows_title') }}</p>
                    <p class="mt-2">{{ __('footer_workflows_desc') }}</p>
                </div>
                <div>
                    <p class="gh-heading font-bold">{{ __('footer_data_title') }}</p>
                    <p class="mt-2">{{ __('footer_data_desc') }}</p>
                </div>
            </div>
        </footer>
    @endif

    @if ($showFooter || ($showStudentShell && ! $isFocusedPractice))
        {{-- Foxy NPC: walks on the public-home footer, or the student-shell bottom nav --}}
        <script src="{{ asset('foxy-npc/foxy-npc.js') }}?v=8" data-footer="footer, .gh-bottom-nav" defer></script>
    @endif

    @include('partials.cookie-notice')

    <script>
        // Transisi singkat: cukup memberi umpan balik tanpa menahan navigasi.
        // Use on <a onclick="return ghNavigateWithLoader(event, '...')">.
        window.ghNavigateWithLoader = function (event, url, coverFullScreen) {
            if (event && event.preventDefault) event.preventDefault();
            var el = document.getElementById('gh-instant-loader');
            if (!el) { window.location.assign(url); return false; }

            // Latihan memakai layar fokus tanpa bottom menu. Saat masuk ke sana,
            // perluas loader sampai sisi bawah agar footer menu ikut tertutup.
            if (coverFullScreen) el.style.bottom = '0';

            var isPracticeNavigation = coverFullScreen === true;
            var FADE_IN_MS  = isPracticeNavigation ? 450 : 80;
            var FADE_OUT_MS = isPracticeNavigation ? 450 : 120;
            var MIN_VISIBLE_MS = isPracticeNavigation ? 2000 : 0;
            var navigationStartedAt = Date.now();
            var bottomNav = isPracticeNavigation ? document.querySelector('.gh-bottom-nav') : null;

            // Bottom nav biasanya dipertahankan oleh native View Transition. Putuskan
            // lapisan khusus itu sebelum masuk latihan agar snapshot footer tidak
            // sempat muncul di atas loader layar penuh.
            if (bottomNav) bottomNav.style.viewTransitionName = 'none';

            function continueNavigation() {
                try {
                    sessionStorage.setItem('gh_nav', '1');
                    sessionStorage.setItem('gh_nav_min', String(MIN_VISIBLE_MS));
                    sessionStorage.setItem('gh_nav_fadeout_ms', String(FADE_OUT_MS));
                    if (isPracticeNavigation) {
                        sessionStorage.setItem('gh_nav_t', String(navigationStartedAt));
                        sessionStorage.setItem('gh_nav_smooth', '1');
                    } else {
                        sessionStorage.removeItem('gh_nav_t');
                        sessionStorage.removeItem('gh_nav_smooth');
                    }
                } catch (e) {}
                // Pada titik ini loader sudah opaque. Hilangkan footer sebelum browser
                // mengambil snapshot halaman lama, tanpa menimbulkan kedipan terlihat.
                if (bottomNav) bottomNav.style.visibility = 'hidden';
                window.location.assign(url);
            }

            if (isPracticeNavigation && typeof el.animate === 'function') {
                // Tunggu animasi compositor benar-benar selesai sebelum navigasi.
                // Ini mencegah browser memotong fade-in ketika dokumen mulai berganti.
                el.classList.add('show');
                el.style.transition = 'none';
                el.style.opacity = '0';
                el.style.visibility = 'visible';
                el.style.pointerEvents = 'auto';
                requestAnimationFrame(function () {
                    var animation = el.animate(
                        [{ opacity: 0 }, { opacity: 1 }],
                        { duration: FADE_IN_MS, easing: 'cubic-bezier(.22, 1, .36, 1)', fill: 'forwards' }
                    );
                    animation.finished.then(function () {
                        el.style.opacity = '1';
                        animation.cancel();
                        continueNavigation();
                    }).catch(continueNavigation);
                });
            } else {
                el.style.transition = 'opacity ' + FADE_IN_MS + 'ms cubic-bezier(.22, 1, .36, 1), visibility 0s';
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () { el.classList.add('show'); });
                });
                setTimeout(continueNavigation, FADE_IN_MS);
            }

            return false;
        };
    </script>
    <script>
    (() => {
        const el = document.getElementById('gh-instant-loader');

        function hide() {
            const fadeOutMs = +sessionStorage.getItem('gh_nav_fadeout_ms');
            const useSmoothFade = sessionStorage.getItem('gh_nav_smooth') === '1';
            sessionStorage.removeItem('gh_nav_fadeout_ms');
            sessionStorage.removeItem('gh_nav_smooth');
            if (fadeOutMs && useSmoothFade && typeof el.animate === 'function') {
                // Pertahankan overlay sampai animasi compositor selesai. Setelah itu
                // bersihkan inline style agar loader siap dipakai lagi.
                el.classList.add('show');
                el.style.transition = 'none';
                el.style.opacity = '1';
                el.style.visibility = 'visible';
                const animation = el.animate(
                    [{ opacity: 1 }, { opacity: 0 }],
                    { duration: fadeOutMs, easing: 'cubic-bezier(.22, 1, .36, 1)', fill: 'forwards' }
                );
                animation.finished.then(function () {
                    el.classList.remove('show');
                    animation.cancel();
                    el.style.removeProperty('transition');
                    el.style.removeProperty('opacity');
                    el.style.removeProperty('visibility');
                    el.style.removeProperty('pointer-events');
                }).catch(function () { el.classList.remove('show'); });
            } else if (fadeOutMs) {
                // Apply the custom transition FIRST and let it land in its own
                // style pass — changing `transition` and removing `.show` in the
                // same tick gets coalesced by the browser, so opacity jumps
                // instantly instead of animating. Double-rAF forces the new
                // transition to register before the opacity change kicks in.
                el.style.transition = 'opacity ' + fadeOutMs + 'ms cubic-bezier(.22, 1, .36, 1), visibility 0s';
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () { el.classList.remove('show'); });
                });
            } else {
                el.classList.remove('show');
            }
        }

        // Only show loader when arriving via a flagged navigation (login, "Cek materi", etc.)
        try {
            if (sessionStorage.getItem('gh_nav')) {
                sessionStorage.removeItem('gh_nav');
                const arrived = +sessionStorage.getItem('gh_nav_t') || Date.now();
                const MIN     = sessionStorage.getItem('gh_nav_min') !== null ? +sessionStorage.getItem('gh_nav_min') : 2000;
                sessionStorage.removeItem('gh_nav_t');
                sessionStorage.removeItem('gh_nav_min');
                function fadeOutWhenReady() {
                    const wait = Math.max(0, MIN - (Date.now() - arrived));
                    setTimeout(hide, wait);
                }
                if (document.readyState === 'complete') fadeOutWhenReady();
                else window.addEventListener('load', fadeOutWhenReady, {once:true});
            }
        } catch(e) {}
    })();
    </script>
    @stack('scripts')
    @if (request()->routeIs('portal*', 'parent.*'))
        @include('partials.lms-install')
    @endif
</body>
</html>
