{{--
    Layar kelas · LAYOUT 5 "Welcome" (/layar/5, /layar/5/selesai).
    Nuansa slide ibadah modern: latar gelap sinematik, cahaya berpendar warna aksen,
    partikel debu cahaya naik pelan, butiran film, huruf tinggi besar + serif miring.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 5 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Cormorant+Garamond:ital,wght@1,500;1,600&family=Montserrat:wght@400;500;600;700&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #f4f1ea; --body: rgba(244,241,234,.72); --dim: rgba(244,241,234,.45); --line: rgba(244,241,234,.18);
    --green: #6fcf62; --blue: #4fb0ec; --yellow: #e8b74a; --coral: #f08468; }
  body { background: #06070a; font-family: 'Montserrat', sans-serif; color: var(--ink); }
  #stage { background: radial-gradient(ellipse at 50% 120%, #14161d 0%, #06070a 60%); --accent: #6fcf62; --accent-bg: rgba(111,207,98,.5); }

  /* cahaya berpendar (hanya transform/opacity: ringan untuk TV) */
  .glow { position: absolute; border-radius: 50%; z-index: 1; will-change: transform, opacity; }
  .g1 { width: 1300px; height: 1300px; left: 310px; top: -120px; background: radial-gradient(circle, var(--accent-bg) 0%, transparent 62%); opacity: .55; animation: breathe 9s ease-in-out infinite alternate; transition: background 1.2s; }
  .g2 { width: 900px; height: 900px; left: -300px; bottom: -420px; background: radial-gradient(circle, rgba(79,176,236,.35) 0%, transparent 65%); animation: drift 17s ease-in-out infinite alternate; }
  .g3 { width: 900px; height: 900px; right: -320px; top: -420px; background: radial-gradient(circle, rgba(232,183,74,.28) 0%, transparent 65%); animation: drift 21s ease-in-out infinite alternate-reverse; }
  @keyframes breathe { from { transform: scale(.9); opacity: .4; } to { transform: scale(1.1); opacity: .7; } }
  @keyframes drift { to { transform: translate(260px, -120px) scale(1.15); } }
  /* berkas cahaya yang menyapu pelan */
  .beam { position: absolute; left: -900px; top: -200px; width: 700px; height: 1500px; z-index: 2; transform: rotate(18deg);
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.05), transparent); animation: sweep 14s ease-in-out infinite; }
  @keyframes sweep { 0%, 15% { transform: translateX(0) rotate(18deg); } 85%, 100% { transform: translateX(3300px) rotate(18deg); } }
  /* partikel debu cahaya */
  .dust { position: absolute; bottom: -20px; border-radius: 50%; background: #fff; z-index: 2; opacity: 0; animation: up linear infinite; }
  @keyframes up { 0% { transform: translateY(0); opacity: 0; } 15% { opacity: var(--o, .5); } 85% { opacity: var(--o, .5); } 100% { transform: translate(var(--x, 40px), -1150px); opacity: 0; } }
  /* butiran film + vinyet (statis) */
  .grain { position: absolute; inset: 0; z-index: 8; pointer-events: none; opacity: .09;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
  .vig { position: absolute; inset: 0; z-index: 7; pointer-events: none; background: radial-gradient(ellipse at center, transparent 55%, rgba(0,0,0,.6) 100%); }

  /* kepala layar */
  #logo { position: absolute; left: 80px; top: 60px; height: 70px; z-index: 9; }
  #clock { position: absolute; right: 80px; top: 62px; z-index: 9; text-align: right; }
  #clock b { display: block; font-family: 'Bebas Neue'; font-weight: 400; font-size: 64px; line-height: .9; letter-spacing: .06em; font-variant-numeric: tabular-nums; }
  #clock span { display: block; font-weight: 600; font-size: 17px; letter-spacing: .32em; text-transform: uppercase; color: var(--dim); margin-top: 8px; }
  #site { position: absolute; left: 50%; bottom: 52px; transform: translateX(-50%); z-index: 9; font-weight: 600; font-size: 19px; letter-spacing: .5em; text-transform: uppercase; color: var(--dim); padding-left: .5em; }
  #site::before, #site::after { content: ''; position: absolute; top: 50%; width: 90px; height: 1px; background: var(--line); }
  #site::before { right: calc(100% + 30px); } #site::after { left: calc(100% + 30px); }
  #pause { right: 80px; bottom: 50px; font-weight: 600; font-size: 18px; letter-spacing: .2em; text-transform: uppercase; color: var(--dim); }

  /* isi */
  .slide { left: 0; top: 0; width: 1920px; height: 1080px; padding: 190px 200px 160px; }
  .slide .col { align-items: center; text-align: center; }
  .kick { font-weight: 600; font-size: 24px; letter-spacing: .55em; text-transform: uppercase; color: var(--accent); padding-left: .55em; transition: color 1s; }
  .title { font-family: 'Bebas Neue'; font-weight: 400; font-size: 250px; line-height: .88; letter-spacing: .015em; text-transform: uppercase; margin-top: 30px;
    text-shadow: 0 0 60px rgba(255,255,255,.12); }
  .title em { font-family: 'Cormorant Garamond'; font-style: italic; font-weight: 500; font-size: .72em; line-height: 1; padding: 0 .06em; letter-spacing: 0; text-transform: none; color: var(--accent); transition: color 1s; }
  .title.t-md { font-size: 160px; }
  .sub { font-weight: 400; font-size: 36px; line-height: 1.6; color: var(--body); margin-top: 36px; max-width: 1300px; }
  .pill { display: inline-block; margin-top: 46px; font-weight: 600; font-size: 24px; letter-spacing: .32em; text-transform: uppercase; padding: 20px 46px 20px calc(46px + .32em);
    border: 1px solid rgba(244,241,234,.5); border-radius: 999px; }

  /* daftar minimalis bergaris tipis */
  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 0 80px; margin-top: 54px; width: 100%; max-width: 1450px; text-align: left; }
  .rows.one { grid-template-columns: 1fr; max-width: 1100px; }
  .row { display: flex; align-items: center; gap: 30px; padding: 28px 4px; border-top: 1px solid var(--line); }
  .row .tile { width: 76px; height: 76px; border-radius: 50%; background: transparent !important; border: 1px solid rgba(244,241,234,.45); }
  .row .tile svg { stroke: var(--ink); stroke-width: 1.6; }
  .row b { display: block; font-weight: 600; font-size: 36px; line-height: 1.15; }
  .row span { display: block; font-weight: 400; font-size: 24px; color: var(--dim); margin-top: 6px; }

  .phrase { font-family: 'Cormorant Garamond'; font-style: italic; font-weight: 500; font-size: 150px; line-height: 1.02; margin-top: 10px; text-wrap: balance; text-shadow: 0 0 60px rgba(255,255,255,.12); }
  .quote { font-family: 'Cormorant Garamond'; font-style: italic; font-size: 260px; line-height: .6; height: 100px; margin-top: 34px; color: var(--accent); transition: color 1s; }
  .mean { font-weight: 600; font-size: 24px; letter-spacing: .4em; text-transform: uppercase; color: var(--dim); margin-top: 40px; padding-left: .4em; }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 0 80px; margin-top: 54px; width: 100%; max-width: 1450px; text-align: left; }
  .say div { padding: 30px 4px; border-top: 1px solid var(--line); }
  .say b { display: block; font-family: 'Cormorant Garamond'; font-style: italic; font-weight: 600; font-size: 56px; line-height: 1.05; }
  .say span { display: block; font-weight: 400; font-size: 24px; color: var(--dim); margin-top: 10px; letter-spacing: .04em; }

  /* slide iklan: kiri teks, kanan QR */
  .slide:has(.ad) { padding: 170px 170px 150px; }
  .ad { gap: 90px; }
  .ad > .col { align-items: flex-start !important; text-align: left !important; }
  .ad .title { font-size: 150px; }
  .ad .title em { display: inline; }
  .cards { display: flex; gap: 60px; margin-top: 50px; }
  .card { flex: 1; padding-top: 26px; border-top: 1px solid var(--line); }
  .card b { display: block; font-family: 'Bebas Neue'; font-weight: 400; font-size: 64px; letter-spacing: .04em; color: var(--c); }
  .card span { display: block; font-weight: 400; font-size: 26px; color: var(--body); margin-top: 8px; line-height: 1.55; }
  .qr { flex: 0 0 auto; width: 400px; text-align: center; }
  .qr svg { width: 400px; height: 400px; padding: 24px; background: #fff; border-radius: 6px; box-shadow: 0 0 80px var(--accent-bg); transition: box-shadow 1s; }
  .qr p { font-weight: 600; font-size: 20px; letter-spacing: .3em; text-transform: uppercase; color: var(--dim); margin-top: 26px; }
  .big-url { display: inline-block; margin-top: 44px; font-family: 'Bebas Neue'; font-size: 92px; letter-spacing: .06em; line-height: 1; color: var(--ink); border-bottom: 2px solid var(--accent); padding-bottom: 6px; }
</style>
</head>
<body>
<div id="stage">
  <i class="glow g1"></i><i class="glow g2"></i><i class="glow g3"></i>
  <i class="beam"></i>
  @foreach ([[120,3,14,0,.5,60],[340,2,19,4,.35,-40],[520,4,16,9,.45,30],[700,2,22,2,.3,-60],[860,3,17,12,.5,50],[1010,2,20,6,.35,-30],[1180,4,15,1,.4,70],[1340,2,23,10,.3,-50],[1480,3,18,5,.5,40],[1640,2,21,13,.35,-70],[1790,3,16,8,.45,20],[260,2,24,15,.3,80],[950,3,19,16,.4,-20],[1560,2,17,3,.4,60]] as [$x, $s, $t, $d, $o, $dx])
    <i class="dust" style="left:{{ $x }}px;width:{{ $s }}px;height:{{ $s }}px;animation-duration:{{ $t }}s;animation-delay:-{{ $d }}s;--o:{{ $o }};--x:{{ $dx }}px"></i>
  @endforeach
  @include('layar._isi')
  <i class="vig"></i><i class="grain"></i>
</div>
<script>window.LAYAR_ACC = { green: ['#7fd872', 'rgba(111,207,98,.55)'], blue: ['#5cbaf2', 'rgba(79,176,236,.55)'], yellow: ['#f0c35c', 'rgba(232,183,74,.55)'], coral: ['#f4927a', 'rgba(240,132,104,.55)'] };</script>
@include('layar._mesin')
</body>
</html>
