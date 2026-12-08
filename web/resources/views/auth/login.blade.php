<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in - Grovehill LMS</title>
    <meta name="description" content="Log in to the Grovehill & Co student portal to open your lessons, assignments, progress reports, and invoices.">
    <link rel="canonical" href="https://grovehill.co.id/login">
    <meta name="theme-color" content="#54b948">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Grovehill">
    <link rel="icon" href="/favicon.ico?v=20260608-1920" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="/pwa/icon-192.png?v=20260608-1920">
    <link rel="manifest" href="/manifest.webmanifest?v=20261015-lms-2">
    <link rel="apple-touch-icon" href="/pwa/icon-192.png?v=20260608-1920">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://www.google.com/recaptcha/api.js?render={{ urlencode((string) config('services.recaptcha.site_key')) }}&hl=id" async defer></script>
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
        @keyframes gh-spin  { to { transform: rotate(360deg); } }
        @keyframes gh-color {
            0%,33%  { background: #54b948; }
            34%,66% { background: #29a9df; }
            67%,100%{ background: #f5b61e; }
        }
        /* alias for inline usage */
        @keyframes _gh-spin  { to { transform: rotate(360deg); } }
        @keyframes _gh-color {
            0%,33%  { background: #54b948; }
            34%,66% { background: #29a9df; }
            67%,100%{ background: #f5b61e; }
        }
        .btn-squircle { display:inline-flex; align-items:center; justify-content:center; pointer-events:none; }
        .btn-squircle-icon {
            width: 22px; height: 22px; border-radius: 7px;
            animation: gh-spin .9s linear infinite, gh-color 1.5s steps(1,end) infinite;
        }
        .login-modes {border:0;padding:0;margin:0 0 20px;}
        .login-modes legend {font-size:13px;font-weight:700;margin-bottom:8px;}
        .login-mode-options {display:flex;gap:8px;}
        .login-mode-options label {flex:1;cursor:pointer;position:relative;}
        .login-mode-options input {position:absolute;opacity:0;width:1px;height:1px;}
        .login-mode-options span {display:block;text-align:center;padding:12px 8px;border:1px solid #d9e2dd;border-radius:12px;font-size:14px;font-weight:700;background:#f8faf9;}
        .login-mode-options input:checked + span {background:#eaf7ed;border-color:#2d8157;color:#215a3d;}
        .login-mode-options input:focus-visible + span {outline:3px solid #29a9df;outline-offset:3px;}
        /* Full-screen loader */
        #ldr {
            position:fixed; inset:0; z-index:99999;
            display:flex; flex-direction:column; align-items:center; justify-content:center; gap:20px;
            background:#fff;
            opacity:0; visibility:hidden; pointer-events:none;
            transition:opacity .4s ease,visibility 0s linear .4s;
        }
        #ldr.show {
            opacity:1; visibility:visible; pointer-events:auto;
            transition:opacity .4s ease,visibility 0s;
        }
        #ldr .sq {
            width:60px; height:60px; border-radius:18px;
            animation: gh-spin .9s linear infinite, gh-color 1.5s steps(1,end) infinite;
        }
        #ldr .ldr-text {
            font-family:inherit; font-size:14px; font-weight:700;
            color:#64748b; letter-spacing:.3px;
        }
        @keyframes ldr-dots {
            0%,20%  { content:''; }
            40%     { content:'.'; }
            60%     { content:'..'; }
            80%,100%{ content:'...'; }
        }
        #ldr .ldr-text::after { content:''; animation: ldr-dots 1.2s steps(1,end) infinite; }
    </style>
    <script src="/pwa/lms-install-v1.js?v=20261015-3" defer></script>
</head>
<body class="min-h-screen bg-[var(--gh-cream)] antialiased">

    {{-- Back arrow --}}
    <a href="{{ route('home') }}"
       class="absolute left-4 top-4 flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm hover:bg-[var(--gh-mint)]">
        <svg class="h-5 w-5 text-[color:var(--gh-ink)]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
        </svg>
    </a>

    <section class="flex min-h-screen items-center justify-center px-4 py-16">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <img class="mx-auto h-12 w-auto" src="{{ asset('grovehill/grovehill-logo.png') }}" alt="Grovehill and Co">
                <h1 class="mt-4 text-2xl font-black text-[color:var(--gh-ink)]">Log in</h1>
            </div>
            <form id="login-form" method="POST" action="{{ route('login.store') }}" class="gh-card p-6">
                @csrf
                <fieldset class="login-modes">
                    <legend>Masuk sebagai</legend>
                    <div class="login-mode-options">
                        <label><input type="radio" name="portal_mode" value="student" @checked(old('portal_mode', request('mode', 'student')) !== 'parent')><span>Siswa</span></label>
                        <label><input type="radio" name="portal_mode" value="parent" @checked(old('portal_mode', request('mode')) === 'parent')><span>Orang tua</span></label>
                    </div>
                    <p style="font-size:12px;line-height:1.7;color:#64748b;margin-top:10px">Orang tua menggunakan email dan password akun anak untuk melihat perkembangannya.</p>
                </fieldset>
                <div class="grid gap-4">
                    <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autofocus>
                    <input class="input" type="password" name="password" placeholder="Password" required>
                    <label class="flex items-center gap-2 text-sm font-semibold text-[color:var(--gh-body)]">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded">
                        Remember this device
                    </label>
                    <input type="hidden" name="g-recaptcha-response" id="login-recaptcha-token">
                    <p class="text-xs leading-5 text-[color:var(--gh-muted)]">Formulir ini dilindungi oleh Google reCAPTCHA.</p>
                    <p id="login-error" class="{{ $errors->has('email') || $errors->has('g-recaptcha-response') ? '' : 'hidden' }} text-sm font-semibold text-red-700">
                        {{ $errors->first('g-recaptcha-response') ?: $errors->first('email') }}
                    </p>
                    <button id="login-btn" type="submit" class="gh-btn-green px-5 py-3 text-sm" data-label="Log in">Log in</button>
                </div>
            </form>
            <p class="mt-4 text-center text-sm text-[color:var(--gh-muted)]">
                Lupa password? Hubungi instrukturmu. 🙏
            </p>
            <p class="mt-2 text-center text-xs text-[color:var(--gh-muted)]">
                <a class="font-bold underline underline-offset-2" href="{{ route('privacy') }}">Kebijakan Privasi &amp; Cookie</a>
            </p>
            <button type="button" data-gh-install-open data-gh-install-menu hidden class="gh-install-login"><svg  viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M11 3h9m-4.5 0v9m-3-3 3 3 3-3M9 18h4"/></svg><span>Pasang aplikasi LMS</span></button>
        </div>
    </section>

    @include('partials.cookie-notice')

    {{-- Loader overlay --}}
    <div id="ldr">
        <div class="sq"></div>
        <span class="ldr-text">Masuk</span>
    </div>

    <script>
    (() => {
        const form = document.getElementById('login-form');
        const ldr = document.getElementById('ldr');
        const btn = document.getElementById('login-btn');
        const error = document.getElementById('login-error');
        const captchaToken = document.getElementById('login-recaptcha-token');
        const captchaSiteKey = @json((string) config('services.recaptcha.site_key'));
        const buttonLabel = btn.dataset.label || btn.textContent.trim() || 'Log in';

        function ldrShow() {
            requestAnimationFrame(() => requestAnimationFrame(() => ldr.classList.add('show')));
        }
        function ldrHide() {
            ldr.classList.remove('show');
        }

        function setButtonLoading(isLoading) {
            btn.innerHTML = isLoading
                ? '<span class="btn-squircle"><span class="btn-squircle-icon"></span></span>'
                : buttonLabel;
            btn.disabled = isLoading;
        }

        function showError(message) {
            error.textContent = message || 'Login gagal. Cek email dan password kamu.';
            error.classList.remove('hidden');
        }

        function createCaptchaToken() {
            return new Promise((resolve, reject) => {
                if (!window.grecaptcha || typeof window.grecaptcha.execute !== 'function') {
                    reject(new Error('reCAPTCHA belum siap'));
                    return;
                }
                window.grecaptcha.ready(() => {
                    window.grecaptcha.execute(captchaSiteKey, { action: 'login' })
                        .then(resolve)
                        .catch(reject);
                });
            });
        }

        function clearEntryFlags() {
            try {
                sessionStorage.removeItem('gh_nav');
                sessionStorage.removeItem('gh_nav_t');
                sessionStorage.removeItem('gh_just_logged_in');
                sessionStorage.removeItem('gh_login_t');
                sessionStorage.removeItem('gh_login_target');
            } catch(e) {}
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearEntryFlags();
            error.classList.add('hidden');
            setButtonLoading(true);

            try {
                const isDemoLogin = String(form.elements.email.value || '').trim().toLowerCase() === 'admin.demo@example.com';
                captchaToken.value = isDemoLogin ? '' : await createCaptchaToken();
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    showError(data?.errors?.['g-recaptcha-response']?.[0] || data?.errors?.email?.[0] || data?.message);
                    captchaToken.value = '';
                    setButtonLoading(false);
                    return;
                }

                try {
                    const destination = data.redirect || '{{ route('portal') }}';
                    if (new URL(destination, window.location.origin).pathname.startsWith('/portal')) {
                        sessionStorage.setItem('gh_nav', '1');
                        sessionStorage.setItem('gh_nav_t', String(Date.now()));
                        sessionStorage.setItem('gh_just_logged_in', '1');
                        sessionStorage.setItem('gh_login_t', String(Date.now()));
                        sessionStorage.setItem('gh_login_target', new URL(destination, window.location.origin).pathname);
                    }
                } catch(e) {}
                ldrShow();
                window.location.assign(data.redirect || '{{ route('portal') }}');
            } catch(e) {
                clearEntryFlags();
                showError(e?.message === 'reCAPTCHA belum siap'
                    ? 'Verifikasi keamanan belum siap. Tunggu sebentar lalu coba lagi.'
                    : 'Tidak bisa menghubungi server. Coba lagi sebentar.');
                captchaToken.value = '';
                setButtonLoading(false);
            }
        });

        // If login failed, clear flag + restore button
        @if($errors->has('email') || $errors->has('g-recaptcha-response'))
        clearEntryFlags();
        ldrHide();
        setButtonLoading(false);
        @endif
    })();
    </script>
    @include('partials.lms-install')
</body>
</html>
