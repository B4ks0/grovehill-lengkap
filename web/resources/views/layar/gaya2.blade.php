{{--
    Layar kelas · LAYOUT 2 "Poster" (/layar/2, /layar/2/selesai).
    Latar warna solid per slide, tipografi tebal raksasa, kotak bergaris hitam
    dengan bayangan keras, dan baris teks raksasa yang berjalan di latar.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 2 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Archivo:wght@500;600;700;800&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #1b1b1f; --green: #3fa535; --blue: #1f9ad6; --yellow: #f2a900; --coral: #ec5a43; }
  body { background: #fff3c4; font-family: 'Archivo', sans-serif; color: var(--ink); }
  #stage { background: var(--accent-bg); transition: background .8s ease; --accent: #2f8f2a; --accent-bg: #c9ecc0; }

  /* teks raksasa bergaris luar yang berjalan */
  .band { position: absolute; left: 0; white-space: nowrap; font-family: 'Archivo Black'; font-size: 230px; line-height: 1; text-transform: uppercase;
    color: transparent; -webkit-text-stroke: 3px rgba(27,27,31,.12); z-index: 1; will-change: transform; }
  .band.b1 { top: 40px; animation: run 60s linear infinite; }
  .band.b2 { top: 420px; animation: run 75s linear infinite reverse; }
  .band.b3 { top: 800px; animation: run 66s linear infinite; }
  @keyframes run { from { transform: translateX(0); } to { transform: translateX(-50%); } }
  /* bentuk geometris tebal */
  .geo { position: absolute; z-index: 2; border: 6px solid var(--ink); }
  .g1 { width: 300px; height: 300px; border-radius: 50%; right: -90px; bottom: -110px; background: #fff; animation: spin 24s linear infinite; }
  .g1::after { content: ''; position: absolute; inset: 60px; border-radius: 50%; background: var(--accent); border: 6px solid var(--ink); transition: background .8s; }
  .g2 { width: 120px; height: 120px; left: 1180px; top: 70px; background: #ffd23f; animation: wob 5s ease-in-out infinite alternate; }
  .g3 { width: 0; height: 0; border: 0; left: 70px; bottom: 120px; border-left: 60px solid transparent; border-right: 60px solid transparent; border-bottom: 104px solid var(--ink);
    animation: wob 6s ease-in-out infinite alternate-reverse; }
  @keyframes spin { to { transform: rotate(360deg); } }
  @keyframes wob { to { transform: translate(40px, 30px) rotate(45deg); } }

  /* kepala layar */
  #logo { position: absolute; left: 70px; top: 54px; height: 92px; z-index: 6; }
  #clock { position: absolute; right: 70px; top: 54px; z-index: 6; background: var(--ink); color: #fff; padding: 12px 28px 16px; border-radius: 18px; text-align: right; box-shadow: 8px 8px 0 var(--accent); transition: box-shadow .8s; }
  #clock b { display: block; font-family: 'Archivo Black'; font-weight: 400; font-size: 56px; line-height: 1; font-variant-numeric: tabular-nums; }
  #clock span { font-weight: 700; font-size: 20px; opacity: .85; }
  #site { position: absolute; left: 70px; bottom: 50px; z-index: 6; font-family: 'Archivo Black'; font-size: 28px; background: #fff; border: 4px solid var(--ink); padding: 6px 20px 8px; border-radius: 12px; }
  #pause { right: 70px; bottom: 56px; font-weight: 800; font-size: 22px; }

  /* isi */
  .slide { left: 0; top: 0; width: 1920px; height: 1080px; padding: 210px 150px 150px; }
  .center { align-items: center; text-align: center; }
  .kick { align-self: flex-start; display: inline-block; font-family: 'Archivo Black'; font-size: 30px; text-transform: uppercase; letter-spacing: .04em;
    background: var(--ink); color: #fff; padding: 10px 24px 12px; transform: rotate(-2deg); }
  .center .kick { align-self: center; }
  .title { font-family: 'Archivo Black'; font-weight: 400; font-size: 156px; line-height: .95; text-transform: uppercase; margin-top: 30px; letter-spacing: -.02em; }
  .title em { font-style: normal; color: #fff; background: var(--ink); padding: 0 .14em; box-decoration-break: clone; -webkit-box-decoration-break: clone; }
  .title.t-md { font-size: 106px; }
  .sub { font-weight: 700; font-size: 44px; line-height: 1.35; margin-top: 34px; max-width: 1400px; }
  .pill { display: inline-block; margin-top: 44px; font-family: 'Archivo Black'; font-size: 38px; background: #fff; border: 5px solid var(--ink); padding: 14px 34px 16px; box-shadow: 10px 10px 0 var(--ink); transform: rotate(-1.5deg); }

  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 30px 44px; margin-top: 46px; }
  .rows.one { grid-template-columns: 1fr; gap: 22px; max-width: 1350px; }
  .row { display: flex; align-items: center; gap: 26px; background: #fff; border: 5px solid var(--ink); padding: 22px 30px; box-shadow: 10px 10px 0 var(--ink); }
  .row .tile { width: 92px; height: 92px; border: 4px solid var(--ink); border-radius: 0; }
  .row .tile svg { stroke: #fff; stroke-width: 2.4; }
  .row b { display: block; font-family: 'Archivo Black'; font-weight: 400; font-size: 40px; line-height: 1.08; text-transform: uppercase; }
  .row span { display: block; font-weight: 700; font-size: 26px; margin-top: 6px; }
  .rows.one .row { padding: 16px 28px; }
  .rows.one .tile { width: 78px; height: 78px; }

  .phrase { font-family: 'Archivo Black'; font-size: 120px; line-height: 1; text-transform: uppercase; margin-top: 10px; text-wrap: balance; letter-spacing: -.02em; }
  .quote { font-family: 'Archivo Black'; font-size: 260px; line-height: .55; height: 110px; margin-top: 36px; }
  .mean { display: inline-block; font-weight: 800; font-size: 42px; margin-top: 40px; background: #fff; border: 5px solid var(--ink); padding: 10px 30px 14px; box-shadow: 8px 8px 0 var(--ink); }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 30px 44px; margin-top: 44px; }
  .say div { background: #fff; border: 5px solid var(--ink); padding: 24px 32px; box-shadow: 10px 10px 0 var(--ink); }
  .say b { display: block; font-family: 'Archivo Black'; font-weight: 400; font-size: 42px; line-height: 1.1; }
  .say span { display: block; font-weight: 700; font-size: 28px; margin-top: 10px; }

  .ad { gap: 70px; }
  .cards { display: flex; gap: 40px; margin-top: 48px; }
  .card { flex: 1; background: #fff; border: 5px solid var(--ink); padding: 30px 36px; box-shadow: 12px 12px 0 var(--c); }
  .card b { display: block; font-family: 'Archivo Black'; font-weight: 400; font-size: 52px; text-transform: uppercase; }
  .card span { display: block; font-weight: 700; font-size: 28px; margin-top: 12px; line-height: 1.4; }
  .qr { flex: 0 0 auto; width: 400px; background: #fff; border: 6px solid var(--ink); padding: 26px; text-align: center; box-shadow: 14px 14px 0 var(--ink); transform: rotate(2deg); }
  .qr svg { width: 336px; height: 336px; }
  .qr p { font-family: 'Archivo Black'; font-size: 24px; margin-top: 14px; text-transform: uppercase; }
  .big-url { display: inline-block; margin-top: 44px; font-family: 'Archivo Black'; font-size: 60px; background: var(--ink); color: #fff; padding: 12px 36px 16px; box-shadow: 10px 10px 0 #fff; }
</style>
</head>
<body>
<div id="stage">
  @php($kata = 'English • Speak up • Grovehill • Practice • Learn • Grow • ')
  <div class="band b1">{{ str_repeat($kata, 4) }}</div>
  <div class="band b2">{{ str_repeat('Let\'s learn • Be brave • Have fun • Step by step • ', 4) }}</div>
  <div class="band b3">{{ str_repeat($kata, 4) }}</div>
  <i class="geo g1"></i><i class="geo g2"></i><i class="geo g3"></i>
  @include('layar._isi')
</div>
<script>window.LAYAR_ACC = { green: ['#2f8f2a', '#c9ecc0'], blue: ['#1680b3', '#bfe3f6'], yellow: ['#c98a00', '#ffe08a'], coral: ['#d9442c', '#ffc9bc'] };</script>
@include('layar._mesin')
</body>
</html>
