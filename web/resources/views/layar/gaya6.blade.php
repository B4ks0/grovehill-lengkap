{{--
    Layar kelas · LAYOUT 6 "Ladang" (/layar/6, /layar/6/selesai).
    Alam terbuka yang cerah: langit biru dengan sedikit awan, matahari dengan sinar
    alami, bukit-bukit ladang hijau berlapis, rumput bergoyang, burung kecil melintas.
    Semua digambar CSS/SVG (tanpa foto). Animasi hanya transform/opacity: ringan untuk TV.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 6 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #10324a; --body: #2f526b; --green: #3f9d2f; --blue: #1a82c4; --yellow: #e6a100; --coral: #e2593d; }
  body { background: #8fd0f5; font-family: 'Outfit', sans-serif; color: var(--ink); }
  #stage { --accent: #2f8a22; --accent-bg: #e4f5dc;
    background: linear-gradient(180deg, #3f9fe6 0%, #6dbbef 30%, #a9dcf7 58%, #e3f4fb 72%, #f4fbff 76%); }

  /* matahari + sinar yang berputar sangat pelan */
  .rays { position: absolute; left: 1330px; top: 200px; width: 2400px; height: 2400px; margin: -1200px 0 0 -1200px; z-index: 1; opacity: .32;
    background: repeating-conic-gradient(from 0deg, rgba(255,255,255,.55) 0deg 4deg, transparent 4deg 15deg);
    -webkit-mask-image: radial-gradient(circle, #000 0%, transparent 55%); mask-image: radial-gradient(circle, #000 0%, transparent 55%);
    animation: turn 120s linear infinite; will-change: transform; }
  @keyframes turn { to { transform: rotate(360deg); } }
  .sunglow { position: absolute; left: 1330px; top: 200px; width: 1100px; height: 1100px; margin: -550px 0 0 -550px; border-radius: 50%; z-index: 1;
    background: radial-gradient(circle, rgba(255,251,225,.95) 0%, rgba(255,246,200,.55) 14%, rgba(255,255,255,.18) 38%, transparent 62%); animation: shine 7s ease-in-out infinite alternate; }
  .sun { position: absolute; left: 1330px; top: 200px; width: 170px; height: 170px; margin: -85px 0 0 -85px; border-radius: 50%; z-index: 1;
    background: radial-gradient(circle, #fffef6 0%, #fff6c9 60%, #ffeaa0 100%); box-shadow: 0 0 80px 30px rgba(255,248,210,.85); }
  @keyframes shine { from { opacity: .8; transform: scale(.95); } to { opacity: 1; transform: scale(1.05); } }

  /* awan tipis yang bergeser */
  .cloud { position: absolute; z-index: 2; will-change: transform; }
  .cloud svg { display: block; fill: #fff; }
  .c1 { left: -120px; top: 110px; width: 420px; opacity: .95; animation: drift 90s linear infinite; }
  .c2 { left: 700px; top: 60px; width: 300px; opacity: .8; animation: drift 120s linear infinite; animation-delay: -40s; }
  .c3 { left: 1100px; top: 330px; width: 260px; opacity: .7; animation: drift 105s linear infinite; animation-delay: -70s; }
  @keyframes drift { from { transform: translateX(-500px); } to { transform: translateX(2300px); } }

  /* burung kecil */
  .birds { position: absolute; left: -200px; top: 250px; width: 110px; z-index: 2; fill: none; stroke: #2a4a62; stroke-width: 2.6; stroke-linecap: round; opacity: .55;
    animation: fly 38s linear infinite; animation-delay: -6s; }
  @keyframes fly { 0% { transform: translate(0, 0); } 50% { transform: translate(1150px, -90px); } 100% { transform: translate(2350px, 20px); } }

  /* kabut cahaya di cakrawala */
  .haze { position: absolute; left: 0; right: 0; top: 640px; height: 220px; z-index: 3; background: radial-gradient(ellipse 60% 100% at 70% 50%, rgba(255,253,235,.75), transparent 70%); }

  /* bukit berlapis + rumput */
  .hills { position: absolute; left: 0; bottom: 0; width: 1920px; height: 460px; z-index: 3; }
  .grass { position: absolute; left: 0; bottom: 0; width: 1920px; height: 110px; z-index: 4; }
  .grass g { transform-box: fill-box; transform-origin: 50% 100%; animation: sway 4.5s ease-in-out infinite alternate; }
  .grass g:nth-child(2n) { animation-duration: 5.5s; animation-delay: -2s; }
  .grass g:nth-child(3n) { animation-duration: 3.8s; animation-delay: -1s; }
  @keyframes sway { from { transform: skewX(-6deg); } to { transform: skewX(6deg); } }

  /* kepala layar */
  #logo { position: absolute; left: 80px; top: 54px; height: 84px; z-index: 9; filter: drop-shadow(0 0 6px #fff) drop-shadow(0 0 14px rgba(255,255,255,.95)); }
  #clock { position: absolute; right: 80px; top: 52px; z-index: 9; text-align: right; }
  #clock b { display: block; font-weight: 800; font-size: 66px; line-height: 1; font-variant-numeric: tabular-nums; color: var(--ink); }
  #clock span { display: block; font-weight: 600; font-size: 22px; color: var(--body); margin-top: 6px; }
  #site { position: absolute; left: 50%; bottom: 36px; transform: translateX(-50%); z-index: 9; font-weight: 700; font-size: 26px; letter-spacing: .12em; color: #fff; text-shadow: 0 2px 10px rgba(10,50,20,.45); }
  #pause { right: 80px; bottom: 40px; font-weight: 700; font-size: 22px; color: #fff; text-shadow: 0 2px 8px rgba(10,50,20,.5); }

  /* isi */
  .slide { left: 0; top: 0; width: 1920px; height: 1080px; padding: 170px 170px 150px; }
  .center { align-items: center; text-align: center; }
  .kick { align-self: flex-start; display: inline-flex; align-items: center; gap: 14px; font-weight: 700; font-size: 26px; letter-spacing: .14em; text-transform: uppercase;
    color: var(--accent); background: rgba(255,255,255,.85); padding: 10px 26px 12px; border-radius: 999px; box-shadow: 0 8px 24px rgba(16,50,74,.1); transition: color 1s; }
  .kick::before { content: ''; width: 12px; height: 12px; border-radius: 50%; background: var(--accent); transition: background 1s; }
  .center .kick { align-self: center; }
  .title { font-weight: 800; font-size: 150px; line-height: 1.02; margin-top: 26px; letter-spacing: -.03em; color: var(--ink); text-shadow: 0 4px 30px rgba(255,255,255,.55); }
  .title em { font-style: normal; color: var(--accent); transition: color 1s; }
  .title.t-md { font-size: 100px; }
  .sub { font-weight: 600; font-size: 38px; line-height: 1.45; color: var(--body); margin-top: 26px; max-width: 1300px; text-shadow: 0 2px 16px rgba(255,255,255,.8); }
  .pill { display: inline-block; margin-top: 40px; font-weight: 700; font-size: 34px; color: #fff; background: var(--accent); padding: 16px 42px 18px; border-radius: 999px; box-shadow: 0 14px 30px rgba(16,50,74,.22); transition: background 1s; }

  /* daftar: kartu putih bersih di atas ladang */
  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 26px 30px; margin-top: 40px; }
  .rows.one { grid-template-columns: 1fr; gap: 20px; max-width: 1250px; }
  .row { display: flex; align-items: center; gap: 24px; background: rgba(255,255,255,.92); border-radius: 30px; padding: 22px 28px; box-shadow: 0 16px 34px rgba(16,50,74,.14); }
  .row .tile { width: 84px; height: 84px; border-radius: 26px; }
  .row .tile svg { stroke: #fff; stroke-width: 2.3; }
  .row b { display: block; font-weight: 700; font-size: 38px; line-height: 1.12; }
  .row span { display: block; font-weight: 500; font-size: 25px; color: var(--body); margin-top: 6px; }
  .rows.one .row { padding: 16px 26px; }
  .rows.one .tile { width: 72px; height: 72px; border-radius: 22px; }

  .phrase { font-weight: 800; font-size: 120px; line-height: 1.04; margin-top: 6px; letter-spacing: -.03em; text-wrap: balance; text-shadow: 0 4px 30px rgba(255,255,255,.6); }
  .quote { font-weight: 800; font-size: 240px; line-height: .6; height: 100px; margin-top: 30px; color: var(--accent); opacity: .55; transition: color 1s; }
  .mean { display: inline-block; font-weight: 700; font-size: 40px; color: var(--body); margin-top: 28px; background: rgba(255,255,255,.85); padding: 10px 34px 12px; border-radius: 999px; }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 26px 30px; margin-top: 40px; }
  .say div { background: rgba(255,255,255,.92); border-radius: 30px; padding: 26px 34px; box-shadow: 0 16px 34px rgba(16,50,74,.14); border-left: 10px solid var(--accent); transition: border-color 1s; }
  .say b { display: block; font-weight: 700; font-size: 40px; line-height: 1.15; }
  .say span { display: block; font-weight: 500; font-size: 27px; color: var(--body); margin-top: 8px; }

  .ad { gap: 60px; }
  .cards { display: flex; gap: 28px; margin-top: 36px; }
  .card { flex: 1; border-radius: 30px; padding: 28px 32px; background: rgba(255,255,255,.92); box-shadow: 0 16px 34px rgba(16,50,74,.14); border-top: 10px solid var(--c); }
  .card b { display: block; font-weight: 800; font-size: 50px; color: var(--c); letter-spacing: -.02em; }
  .card span { display: block; font-weight: 500; font-size: 27px; color: var(--body); margin-top: 8px; line-height: 1.45; }
  .qr { flex: 0 0 auto; width: 400px; padding: 30px; border-radius: 40px; background: #fff; text-align: center; box-shadow: 0 24px 50px rgba(16,50,74,.2); }
  .qr svg { width: 340px; height: 340px; }
  .qr p { font-weight: 700; font-size: 25px; margin-top: 14px; color: var(--accent); }
  .big-url { display: inline-block; margin-top: 36px; font-weight: 800; font-size: 56px; color: #fff; background: var(--accent); padding: 12px 46px 16px; border-radius: 999px; box-shadow: 0 14px 30px rgba(16,50,74,.22); transition: background 1s; }
</style>
</head>
<body>
<div id="stage">
  <i class="rays"></i><i class="sunglow"></i><i class="sun"></i>
  @php($awan = '<svg viewBox="0 0 200 80"><path d="M30 70a24 24 0 0 1 4-47 32 32 0 0 1 58-12 26 26 0 0 1 44 6 24 24 0 0 1 36 22 20 20 0 0 1-4 31z"/></svg>')
  <div class="cloud c1">{!! $awan !!}</div><div class="cloud c2">{!! $awan !!}</div><div class="cloud c3">{!! $awan !!}</div>
  <svg class="birds" viewBox="0 0 110 50"><path d="M4 22q9-9 16 0q7-9 16 0"/><path d="M52 10q7-7 12 0q5-7 12 0"/><path d="M70 38q6-6 11 0q5-6 11 0"/></svg>
  <i class="haze"></i>
  <svg class="hills" viewBox="0 0 1920 460" preserveAspectRatio="none">
    <defs>
      <linearGradient id="h1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b9e39a"/><stop offset="1" stop-color="#9fd57f"/></linearGradient>
      <linearGradient id="h2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8fd16a"/><stop offset="1" stop-color="#6fbb4c"/></linearGradient>
      <linearGradient id="h3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6cc04a"/><stop offset="1" stop-color="#4fa233"/></linearGradient>
      <linearGradient id="h4" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4fae36"/><stop offset="1" stop-color="#367f22"/></linearGradient>
    </defs>
    <path fill="url(#h1)" d="M0 150C220 100 420 120 640 140S1060 90 1300 110 1700 150 1920 120V460H0z"/>
    <path fill="url(#h2)" d="M0 230C260 170 520 190 760 220S1240 170 1500 190 1800 230 1920 210V460H0z"/>
    {{-- garis-garis ladang di bukit tengah --}}
    <path fill="none" stroke="#9edc78" stroke-width="3" opacity=".6" d="M820 250C900 300 980 360 1040 460M1000 236C1100 300 1200 380 1260 460M1180 216C1300 290 1420 370 1500 460M640 246C660 320 640 400 600 460"/>
    <path fill="url(#h3)" d="M0 300C300 250 560 280 900 320S1500 270 1920 310V460H0z"/>
    <path fill="url(#h4)" d="M0 380C320 340 700 360 1000 390S1600 350 1920 375V460H0z"/>
    {{-- bunga kecil di bukit depan --}}
    <g fill="#fff8d6"><circle cx="180" cy="410" r="5"/><circle cx="260" cy="430" r="4"/><circle cx="520" cy="420" r="5"/><circle cx="1380" cy="412" r="5"/><circle cx="1460" cy="432" r="4"/><circle cx="1720" cy="404" r="5"/></g>
    <g fill="#ffd257"><circle cx="340" cy="402" r="4"/><circle cx="1250" cy="428" r="4"/><circle cx="1600" cy="420" r="4"/><circle cx="820" cy="436" r="4"/></g>
  </svg>
  <svg class="grass" viewBox="0 0 1920 110" preserveAspectRatio="none">
    @foreach ([40, 210, 380, 560, 1340, 1500, 1680, 1850] as $gx)
      <g fill="#2f7a1f"><path d="M{{ $gx }} 110q4-50-10-90q20 40 16 90zM{{ $gx + 14 }} 110q2-60 14-100q-4 50-2 100zM{{ $gx + 30 }} 110q6-40 26-72q-14 36-16 72z"/></g>
    @endforeach
  </svg>
  @include('layar._isi')
</div>
<script>window.LAYAR_ACC = { green: ['#2f8a22', '#e4f5dc'], blue: ['#1576b6', '#dff0fb'], yellow: ['#c98700', '#fdf0cc'], coral: ['#d3492d', '#fde3dd'] };</script>
@include('layar._mesin')
</body>
</html>
