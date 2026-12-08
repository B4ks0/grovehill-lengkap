{{--
    Layar kelas · LAYOUT 1 "Editorial" (/layar/1, /layar/1/selesai).
    Panel warna di kiri berisi jam besar; isi di kanan bergaya majalah:
    judul serif, daftar bergaris tipis, tanpa kartu.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 1 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Inter:wght@500;600;700;800&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #1f2233; --body: #4d5266; --paper: #f7f3ea; --line: #d9d2c3; }
  body { background: var(--paper); font-family: 'Inter', sans-serif; color: var(--ink); }
  #stage { background: var(--paper); --accent: #3f9a35; --accent-bg: #e3f0dd; }

  /* panel kiri: warna aksen + garis miring yang bergeser pelan */
  #panel { position: absolute; left: 0; top: 0; width: 560px; height: 1080px; background: var(--accent); transition: background 1s ease; overflow: hidden; z-index: 3; }
  #panel::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(135deg, rgba(255,255,255,.08) 0 26px, transparent 26px 70px); }
  #panel .ring { position: absolute; border-radius: 50%; border: 3px solid rgba(255,255,255,.35); }
  #panel .r1 { width: 620px; height: 620px; left: -260px; bottom: -260px; animation: breathe 9s ease-in-out infinite alternate; }
  #panel .r2 { width: 300px; height: 300px; right: -120px; top: 120px; animation: breathe 7s ease-in-out infinite alternate-reverse; }
  @keyframes breathe { to { transform: scale(1.18) rotate(20deg); } }
  #panel .brand { position: absolute; left: 70px; top: 70px; color: #fff; font-weight: 800; font-size: 22px; letter-spacing: .3em; text-transform: uppercase; opacity: .9; }
  #panel .tag { position: absolute; left: 70px; bottom: 70px; right: 60px; color: #fff; font-family: 'DM Serif Display'; font-style: italic; font-size: 40px; line-height: 1.2; opacity: .95; }
  #clock { position: absolute; left: 70px; top: 380px; z-index: 4; color: #fff; }
  #clock b { display: block; font-family: 'DM Serif Display'; font-weight: 400; font-size: 190px; line-height: .9; font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
  #clock span { display: block; font-weight: 700; font-size: 28px; margin-top: 18px; opacity: .92; }

  /* latar kanan: lingkaran samar yang melayang */
  .float { position: absolute; border-radius: 50%; background: var(--accent-bg); transition: background 1s; z-index: 1; }
  .f1 { width: 760px; height: 760px; right: -260px; top: -300px; animation: drift 18s ease-in-out infinite alternate; }
  .f2 { width: 420px; height: 420px; right: 360px; bottom: -260px; opacity: .7; animation: drift 13s ease-in-out infinite alternate-reverse; }
  @keyframes drift { to { transform: translate(-160px, 120px) scale(1.1); } }

  #logo { position: absolute; right: 100px; top: 70px; height: 74px; z-index: 6; }
  #site { position: absolute; right: 100px; bottom: 60px; z-index: 6; font-weight: 800; font-size: 26px; letter-spacing: .08em; color: var(--accent); transition: color 1s; }
  #pause { left: 640px; bottom: 60px; font-weight: 800; font-size: 22px; color: var(--body); }

  /* area isi */
  .slide { left: 560px; top: 0; width: 1360px; height: 1080px; padding: 190px 120px 140px 130px; }
  .center { align-items: flex-start; text-align: left; }
  .kick { display: flex; align-items: center; gap: 22px; font-weight: 800; font-size: 26px; letter-spacing: .22em; text-transform: uppercase; color: var(--accent); }
  .kick::before { content: ''; width: 70px; height: 3px; background: var(--accent); }
  .title { font-family: 'DM Serif Display'; font-weight: 400; font-size: 150px; line-height: 1; margin-top: 26px; letter-spacing: -.01em; }
  .title em { font-style: italic; color: var(--accent); }
  .title.t-md { font-size: 108px; }
  .sub { font-size: 40px; line-height: 1.45; color: var(--body); margin-top: 34px; max-width: 1050px; font-weight: 500; }
  .pill { display: inline-block; margin-top: 44px; font-family: 'DM Serif Display'; font-style: italic; font-size: 46px; color: var(--accent); border-bottom: 4px solid var(--accent); padding-bottom: 6px; }

  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 0 70px; margin-top: 44px; counter-reset: n; }
  .rows.one { grid-template-columns: 1fr; }
  .row { display: flex; align-items: center; gap: 28px; padding: 24px 0; border-top: 2px solid var(--line); counter-increment: n; }
  .row .tile { width: 78px; height: 78px; border-radius: 50%; background: transparent !important; border: 3px solid var(--accent); }
  .row .tile svg { stroke: var(--accent); stroke-width: 2; }
  .row b { display: block; font-family: 'DM Serif Display'; font-weight: 400; font-size: 46px; line-height: 1.1; }
  .row span { display: block; font-size: 26px; color: var(--body); margin-top: 6px; font-weight: 500; }

  .phrase { font-family: 'DM Serif Display'; font-style: italic; font-size: 118px; line-height: 1.08; margin-top: 14px; text-wrap: balance; }
  .quote { font-family: 'DM Serif Display'; font-size: 300px; line-height: .6; height: 120px; color: var(--accent); margin-top: 30px; }
  .mean { font-size: 44px; color: var(--body); margin-top: 34px; font-weight: 600; }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 0 70px; margin-top: 40px; }
  .say div { padding: 26px 0; border-top: 2px solid var(--line); }
  .say b { display: block; font-family: 'DM Serif Display'; font-weight: 400; font-size: 50px; line-height: 1.12; }
  .say span { display: block; font-size: 28px; color: var(--body); margin-top: 8px; font-weight: 600; }

  .ad { gap: 60px; }
  .cards { display: flex; gap: 0; margin-top: 46px; border-top: 2px solid var(--line); }
  .card { flex: 1; padding: 30px 40px 0 0; }
  .card + .card { padding-left: 40px; border-left: 2px solid var(--line); }
  .card b { display: block; font-family: 'DM Serif Display'; font-weight: 400; font-size: 60px; color: var(--accent); }
  .card span { display: block; font-size: 28px; color: var(--body); margin-top: 10px; line-height: 1.45; font-weight: 500; }
  .qr { flex: 0 0 auto; width: 380px; padding: 26px; background: #fff; border: 3px solid var(--ink); text-align: center; }
  .qr svg { width: 324px; height: 324px; }
  .qr p { font-weight: 800; font-size: 24px; margin-top: 14px; letter-spacing: .04em; color: var(--ink); }
  .big-url { display: inline-block; margin-top: 44px; font-family: 'DM Serif Display'; font-size: 66px; color: var(--accent); border-bottom: 5px solid var(--accent); }
</style>
</head>
<body>
<div id="stage">
  <div class="float f1"></div><div class="float f2"></div>
  <div id="panel"><i class="ring r1"></i><i class="ring r2"></i><div class="brand">Grovehill &amp; Co</div><div class="tag">Learn English,<br>step by step.</div></div>
  @include('layar._isi')
</div>
<script>window.LAYAR_ACC = { green: ['#3f9a35', '#e3f0dd'], blue: ['#1b8fc2', '#dcedf7'], yellow: ['#c98a00', '#f6e8c4'], coral: ['#d9533e', '#f6dfd9'] };</script>
@include('layar._mesin')
</body>
</html>
