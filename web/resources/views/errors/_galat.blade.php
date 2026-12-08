{{-- Cangkang bersama halaman galat. Dipakai 403/404/422/500 supaya gaya dan
     merek Grovehill cuma ditulis di SATU tempat.

     PENTING: halaman galat WAJIB ada untuk tiap status yang dipakai aplikasi.
     Tanpa berkas errors/<kode>.blade.php, Laravel jatuh ke penggambar galat
     bawaan Symfony — dan di server ini penggambar itu MELEMPAR, karena
     symfony/var-dumper v7.4.8 memanggil ReflectionProperty::isVirtual() yang
     baru ada di PHP 8.4 sementara servernya PHP 8.3. Akibatnya abort(403)
     dan abort(422) berubah jadi 500. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tajuk ?? $judul }} — Grovehill LMS</title>
    <meta name="theme-color" content="#54b948">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/pwa/icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --gh-green:  #54b948;
            --gh-blue:   #29a9df;
            --gh-yellow: #f5b61e;
            --gh-mint:   #e7f4e5;
            --gh-ink:    #2a2d45;
            --gh-body:   #565b72;
            --gh-muted:  #94a3b8;
            --gh-line:   #e8ecf0;
            --gh-cream:  #f8f9fb;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Nunito', sans-serif;
            background: var(--gh-cream);
            color: var(--gh-ink);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }

        /* Konfeti dekoratif */
        .confetti { position: absolute; border-radius: 6px; opacity: .8; z-index: 0; }
        .c1 { width: 26px; height: 26px; background: var(--gh-green);  top: 12%;  left: 14%; transform: rotate(18deg); }
        .c2 { width: 18px; height: 18px; background: var(--gh-yellow); top: 22%;  right: 16%; transform: rotate(-12deg); }
        .c3 { width: 22px; height: 22px; background: var(--gh-blue);   bottom: 18%; left: 18%; transform: rotate(24deg); }
        .c4 { width: 14px; height: 14px; background: var(--gh-yellow); bottom: 26%; right: 20%; transform: rotate(8deg); }
        .c5 { width: 20px; height: 20px; background: var(--gh-mint);   top: 40%;  left: 8%; transform: rotate(-20deg); }

        .card {
            position: relative;
            z-index: 1;
            background: #fff;
            border: 1.5px solid var(--gh-line);
            border-radius: 28px;
            box-shadow: 0 18px 50px rgba(41,169,223,.12);
            max-width: 420px;
            width: 100%;
            padding: 36px 28px 30px;
            text-align: center;
        }

        .logo { height: 34px; margin-bottom: 22px; }

        .meme {
            width: 132px; height: 132px;
            object-fit: cover;
            border-radius: 22px;
            border: 3px solid var(--gh-mint);
            margin-bottom: 18px;
        }

        .code {
            font-family: 'Fredoka', sans-serif;
            font-weight: 700;
            font-size: 64px;
            line-height: 1;
            letter-spacing: -2px;
            margin-bottom: 6px;
            background: linear-gradient(120deg, var(--gh-green), var(--gh-blue));
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        h1 {
            font-family: 'Fredoka', sans-serif;
            font-weight: 600;
            font-size: 22px;
            color: var(--gh-ink);
            margin-bottom: 8px;
        }
        p.lead {
            font-size: 14px;
            color: var(--gh-body);
            line-height: 1.6;
            margin-bottom: 26px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            background: var(--gh-green);
            color: #fff;
            font-family: 'Nunito', sans-serif;
            font-weight: 800;
            font-size: 15px;
            text-decoration: none;
            padding: 14px 22px;
            border-radius: 30px;
            box-shadow: 0 6px 18px rgba(84,185,72,.35);
            transition: transform .12s ease, box-shadow .12s ease;
        }
        .btn:hover  { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(84,185,72,.42); }
        .btn:active { transform: translateY(0); }

        .btn-ghost {
            display: inline-block;
            margin-top: 14px;
            font-size: 13px;
            font-weight: 700;
            color: var(--gh-muted);
            text-decoration: none;
        }
        .btn-ghost:hover { color: var(--gh-body); }
    </style>
</head>
<body>
    <span class="confetti c1"></span>
    <span class="confetti c2"></span>
    <span class="confetti c3"></span>
    <span class="confetti c4"></span>
    <span class="confetti c5"></span>

    <div class="card">
        <img class="logo" src="/grovehill/grovehill-logo.png" alt="Grovehill &amp; Co">
        <img class="meme" src="/grovehill/meme{{ rand(1, 3) }}.jpeg" alt="">

        <div class="code">{{ $kode }}</div>
        <h1>{{ $judul }}</h1>
        <p class="lead">
            {{ $pesan }}
        </p>

        <a class="btn" href="{{ url('/portal') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 11 9-8 9 8"/><path d="M5 10v10a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V10"/>
            </svg>
            Kembali ke Beranda
        </a>

        <a class="btn-ghost" href="{{ url('/login') }}">atau masuk lewat halaman login →</a>
    </div>
</body>
</html>
