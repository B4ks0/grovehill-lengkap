{{--
    Layar kelas · LAYOUT 4 "Buku catatan" (/layar/4, /layar/4/selesai).
    Kertas bergaris dengan garis margin merah, judul tulisan tangan, kata kunci
    distabilo, daftar berupa sticky note bertape, dan coretan yang melayang pelan.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 4 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Nunito:wght@600;700;800&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #263045; --body: #55607a; --rule: #c9dcef; --margin: #ef8f8f; --green: #4fae44; --blue: #2a9fd6; --yellow: #f0b31c; --coral: #ee6a55; }
  body { background: #fbfaf4; font-family: 'Nunito', sans-serif; color: var(--ink); }
  /* kertas: garis biru tipis + garis margin merah (statis, ringan untuk TV) */
  #stage { --accent: #3f9a35; --accent-bg: #d8f0c9;
    background: linear-gradient(90deg, transparent 214px, var(--margin) 214px, var(--margin) 217px, transparent 217px),
                repeating-linear-gradient(180deg, transparent 0 58px, var(--rule) 58px 60px), #fbfaf4; }
  /* lubang binder di kiri */
  .hole { position: absolute; left: 70px; width: 54px; height: 54px; border-radius: 50%; background: #e6e2d6; box-shadow: inset 0 4px 8px rgba(0,0,0,.18); z-index: 2; }

  /* coretan yang melayang pelan */
  .doodle { position: absolute; z-index: 1; fill: none; stroke-linecap: round; stroke-linejoin: round; stroke-width: 3.5; opacity: .5; will-change: transform; }
  .d1 { width: 120px; left: 1650px; top: 760px; stroke: var(--yellow); animation: fl1 11s ease-in-out infinite alternate; }
  .d2 { width: 150px; left: 1360px; top: 190px; stroke: var(--blue); animation: fl2 14s ease-in-out infinite alternate; }
  .d3 { width: 110px; left: 300px; top: 900px; stroke: var(--coral); animation: fl1 12s ease-in-out infinite alternate-reverse; }
  .d4 { width: 200px; left: 1080px; top: 930px; stroke: var(--green); animation: fl2 16s ease-in-out infinite alternate-reverse; }
  .d5 { width: 90px; left: 960px; top: 70px; stroke: var(--coral); animation: fl1 9s ease-in-out infinite alternate; }
  @keyframes fl1 { to { transform: translate(-40px, -30px) rotate(-14deg); } }
  @keyframes fl2 { to { transform: translate(50px, 24px) rotate(12deg); } }
  /* pesawat kertas yang terbang melintas */
  .plane { position: absolute; left: -200px; top: 300px; width: 120px; z-index: 2; fill: #fff; stroke: var(--ink); stroke-width: 2.5; stroke-linejoin: round; opacity: .55;
    animation: fly 26s linear infinite; }
  @keyframes fly { 0% { transform: translate(0, 0) rotate(8deg); } 50% { transform: translate(1100px, -180px) rotate(-6deg); } 100% { transform: translate(2300px, 60px) rotate(10deg); } }

  /* kepala layar */
  #logo { position: absolute; left: 260px; top: 46px; height: 80px; z-index: 6; }
  #clock { position: absolute; right: 80px; top: 34px; z-index: 6; text-align: right; }
  #clock b { display: block; font-family: 'Caveat'; font-weight: 700; font-size: 88px; line-height: .95; font-variant-numeric: tabular-nums; color: var(--ink); }
  #clock span { display: block; font-weight: 800; font-size: 22px; color: var(--body); }
  #clock::after { content: ''; display: block; height: 8px; margin-top: 6px; border-radius: 8px; background: var(--accent); opacity: .55; transform: rotate(-1.5deg); transition: background 1s; }
  #site { position: absolute; right: 80px; bottom: 40px; z-index: 6; font-family: 'Caveat'; font-weight: 700; font-size: 44px; color: var(--accent); transition: color 1s; }
  #pause { left: 260px; bottom: 46px; font-weight: 800; font-size: 22px; color: var(--body); }

  /* isi */
  .slide { left: 217px; top: 0; width: 1703px; height: 1080px; padding: 190px 130px 130px 90px; }
  .center { align-items: center; text-align: center; }
  .kick { align-self: flex-start; font-family: 'Caveat'; font-weight: 700; font-size: 54px; line-height: 1; color: var(--accent); transform: rotate(-2deg); transition: color 1s; }
  .kick::after { content: ''; display: block; height: 14px; margin-top: 4px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 14'%3E%3Cpath d='M0 7q5-6 10 0t10 0 10 0 10 0' fill='none' stroke='%23263045' stroke-width='2.5' stroke-linecap='round' opacity='.45'/%3E%3C/svg%3E") repeat-x 0 0 / 40px 14px; }
  .center .kick { align-self: center; }
  .title { font-weight: 800; font-size: 136px; line-height: 1.04; margin-top: 30px; letter-spacing: -.025em; }
  .title em { font-family: 'Caveat'; font-weight: 700; font-style: normal; font-size: 1.22em; letter-spacing: 0; padding: 0 .12em;
    background: linear-gradient(176deg, transparent 0 46%, var(--accent-bg) 46% 88%, transparent 88%); }
  .title.t-md { font-size: 94px; }
  .sub { font-weight: 700; font-size: 40px; line-height: 1.5; color: var(--body); margin-top: 30px; max-width: 1350px; }
  .pill { display: inline-block; margin-top: 44px; font-family: 'Caveat'; font-weight: 700; font-size: 58px; line-height: 1.1; color: var(--ink); padding: 8px 34px 12px;
    border: 4px solid var(--accent); border-radius: 46% 54% 50% 50% / 60% 48% 52% 40%; transform: rotate(-1.5deg); }

  /* sticky note bertape */
  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 40px 50px; margin-top: 50px; }
  .rows.one { grid-template-columns: 1fr; gap: 26px; max-width: 1250px; }
  .row { position: relative; display: flex; align-items: center; gap: 24px; padding: 26px 30px; background: #fff7c7; box-shadow: 0 12px 22px rgba(38,48,69,.13); }
  .row:nth-child(2n) { background: #e3f3fb; }
  .row:nth-child(3n) { background: #fde4de; }
  .rows:not(.one) .row:nth-child(odd) { transform: rotate(-1.2deg); }
  .rows:not(.one) .row:nth-child(even) { transform: rotate(1deg); }
  .row::before, .say div::before, .card::before { content: ''; position: absolute; left: 50%; top: -16px; width: 130px; height: 32px; margin-left: -65px;
    background: rgba(255,255,255,.65); box-shadow: 0 1px 3px rgba(0,0,0,.1); transform: rotate(-3deg); }
  .row .tile { width: 82px; height: 82px; border-radius: 50%; }
  .row .tile svg { stroke: #fff; stroke-width: 2.3; }
  .row b { display: block; font-weight: 800; font-size: 38px; line-height: 1.12; }
  .row span { display: block; font-weight: 700; font-size: 25px; color: var(--body); margin-top: 6px; }
  .rows.one .row { padding: 18px 28px; }
  .rows.one .row::before { left: 60px; margin-left: 0; width: 90px; }
  .rows.one .tile { width: 70px; height: 70px; }

  .phrase { font-family: 'Caveat'; font-weight: 700; font-size: 150px; line-height: 1; margin-top: 4px; text-wrap: balance; }
  .quote { font-family: 'Caveat'; font-weight: 700; font-size: 280px; line-height: .6; height: 110px; margin-top: 30px; color: var(--accent); opacity: .5; }
  .mean { font-weight: 800; font-size: 42px; color: var(--body); margin-top: 34px; }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 40px 50px; margin-top: 50px; }
  .say div { position: relative; background: #fff; padding: 30px 34px 26px; box-shadow: 0 12px 22px rgba(38,48,69,.12);
    background-image: repeating-linear-gradient(180deg, transparent 0 46px, #e4eef8 46px 48px); }
  .say div:nth-child(odd) { transform: rotate(-.8deg); }
  .say div:nth-child(even) { transform: rotate(.9deg); }
  .say b { display: block; font-family: 'Caveat'; font-weight: 700; font-size: 58px; line-height: 1.02; }
  .say span { display: block; font-weight: 700; font-size: 26px; color: var(--body); margin-top: 8px; }

  .ad { gap: 70px; }
  .cards { display: flex; gap: 44px; margin-top: 50px; }
  .card { position: relative; flex: 1; padding: 32px 34px; background: #fff7c7; box-shadow: 0 12px 22px rgba(38,48,69,.13); transform: rotate(-1deg); }
  .card + .card { background: #e3f3fb; transform: rotate(1.2deg); }
  .card b { display: block; font-family: 'Caveat'; font-weight: 700; font-size: 70px; line-height: 1; color: var(--c); }
  .card span { display: block; font-weight: 700; font-size: 27px; color: var(--body); margin-top: 10px; line-height: 1.45; }
  /* QR seperti foto polaroid bertape */
  .qr { position: relative; flex: 0 0 auto; width: 400px; padding: 28px 28px 20px; background: #fff; text-align: center; box-shadow: 0 18px 34px rgba(38,48,69,.18); transform: rotate(2.5deg); }
  .qr::before { content: ''; position: absolute; left: 50%; top: -18px; width: 150px; height: 36px; margin-left: -75px; background: rgba(240,179,28,.45); transform: rotate(4deg); }
  .qr svg { width: 344px; height: 344px; }
  .qr p { font-family: 'Caveat'; font-weight: 700; font-size: 40px; margin-top: 8px; color: var(--ink); }
  .big-url { display: inline-block; margin-top: 44px; font-family: 'Caveat'; font-weight: 700; font-size: 84px; line-height: 1; color: var(--ink); padding: 0 .1em;
    background: linear-gradient(176deg, transparent 0 50%, var(--accent-bg) 50% 90%, transparent 90%); }
</style>
</head>
<body>
<div id="stage">
  <i class="hole" style="top:170px"></i><i class="hole" style="top:513px"></i><i class="hole" style="top:856px"></i>
  {{-- coretan: bintang, spiral, hati, panah, awan kecil --}}
  <svg class="doodle d1" viewBox="0 0 60 60"><path d="M30 5l7 16 17 2-13 11 4 17-15-9-15 9 4-17L6 23l17-2z"/></svg>
  <svg class="doodle d2" viewBox="0 0 80 60"><path d="M40 30c0-4 6-4 6 0s-10 8-12 0 10-14 18-6 4 22-12 22S16 34 24 20 54 4 64 18"/></svg>
  <svg class="doodle d3" viewBox="0 0 60 56"><path d="M30 50S6 36 6 19C6 10 12 5 19 5c5 0 9 3 11 8 2-5 6-8 11-8 7 0 13 5 13 14 0 17-24 31-24 31z"/></svg>
  <svg class="doodle d4" viewBox="0 0 120 40"><path d="M4 30c20-24 30 8 50-6s24-18 40-6M90 8l12 10-14 6"/></svg>
  <svg class="doodle d5" viewBox="0 0 60 40"><path d="M14 34h34a10 10 0 0 0 0-20 14 14 0 0 0-26-4A12 12 0 0 0 14 34z"/></svg>
  <svg class="plane" viewBox="0 0 64 40"><path d="M2 18L62 2 40 38 30 24z"/><path d="M62 2L30 24l-4 12"/></svg>
  @include('layar._isi')
</div>
<script>window.LAYAR_ACC = { green: ['#3f9a35', '#d8f0c9'], blue: ['#1b8fc2', '#cfeaf8'], yellow: ['#c98a00', '#fce7a4'], coral: ['#dd523b', '#fcd6cd'] };</script>
@include('layar._mesin')
</body>
</html>
