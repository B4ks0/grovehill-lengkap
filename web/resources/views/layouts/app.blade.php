<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Grovehill and Co LMS' }}</title>
    <meta name="theme-color" content="#54b948">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Grovehill">
    <link rel="icon" href="/favicon.ico?v=20260608-1920" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="/pwa/icon-192.png?v=20260608-1920">
    <link rel="manifest" href="/manifest.webmanifest?v=20261015-lms-2">
    <link rel="apple-touch-icon" href="/pwa/icon-192.png?v=20260608-1920">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
    <link rel="stylesheet" href="{{ asset('grovehill/video-quality/player-v1.css') }}">
    <script src="{{ asset('grovehill/video-quality/player-v3.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('grovehill/video-quality/media-v3.css') }}">
    <script src="{{ asset('grovehill/video-quality/media-v4.js') }}" defer></script>
    @if (request()->routeIs('portal*', 'parent.*'))
    <script src="/pwa/lms-install-v1.js?v=20261015-3" defer></script>
    @endif
</head>
<body class="min-h-screen bg-stone-50 text-zinc-950 antialiased">
    <header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/95 backdrop-blur">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-md bg-emerald-700 text-sm font-black text-white">GH</span>
                <span>
                    <span class="block text-sm font-black uppercase tracking-wide">Grovehill and Co</span>
                    <span class="block text-xs text-zinc-500">Independent At-home ESL Center</span>
                </span>
            </a>
            <div class="hidden items-center gap-1 text-sm font-semibold text-zinc-700 md:flex">
                <a class="rounded-md px-3 py-2 hover:bg-zinc-100" href="{{ route('courses.index') }}">Courses</a>
                <a class="rounded-md px-3 py-2 hover:bg-zinc-100" href="{{ route('portal') }}">Student Portal</a>
                <a class="rounded-md px-3 py-2 hover:bg-zinc-100" href="{{ route('admin') }}">Admin</a>
            </div>
            <div class="flex items-center gap-2">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-bold text-zinc-700 hover:bg-zinc-100">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-md border border-zinc-300 px-3 py-2 text-sm font-bold text-zinc-700 hover:bg-zinc-100 sm:inline-flex">Log in</a>
                @endauth
                <a href="{{ route('daftar') }}" class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Open Konsultasi Gratis</a>
            </div>
        </nav>
    </header>

    @if (session('status'))
        <div class="border-b border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-sm font-semibold text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 bg-white">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 text-sm text-zinc-600 sm:px-6 md:grid-cols-3 lg:px-8">
            <div>
                <p class="font-black text-zinc-950">Grovehill and Co LMS</p>
                <p class="mt-2">Portal belajar untuk siswa Grovehill: materi, tugas, laporan, tagihan, dan histori les.</p>
            </div>
            <div>
                <p class="font-bold text-zinc-950">Built-in workflows</p>
                <p class="mt-2">Course catalog, lesson map, free consultation, assignments, resources, and admin pipeline.</p>
            </div>
            <div>
                <p class="font-bold text-zinc-950">Data siswa</p>
                <p class="mt-2">Profil, laporan, tagihan, rencana, dan sesi berada dalam satu database Grovehill.</p>
            </div>
        </div>
    </footer>
    @if (request()->routeIs('portal*', 'parent.*'))
        @include('partials.lms-install')
    @endif
</body>
</html>
