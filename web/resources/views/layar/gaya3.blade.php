{{--
    Layar kelas · LAYOUT 3 "Kartu melayang" (/layar/3, /layar/3/selesai).
    Satu kartu putih besar di tengah, di atas latar gradasi warna lembut yang
    terus bergerak. Logo & jam di luar kartu.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 3 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #1e2340; --body: #5a6080; --green: #54b948; --blue: #29a9df; --yellow: #f5b61e; --coral: #f2735f; }
  body { background: #eef2f9; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink); }
  #stage { background: #eef3fb; --accent: #46a23b; --accent-bg: #e3f3df; }

  /* latar gradasi bergerak: gumpalan warna besar yang diburamkan */
  .mesh { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .75; z-index: 1; will-change: transform; }
  .m1 { width: 900px; height: 900px; left: -200px; top: -300px; background: #9be08f; animation: m1 17s ease-in-out infinite alternate; }
  .m2 { width: 820px; height: 820px; right: -240px; top: -200px; background: #8fd3f5; animation: m2 21s ease-in-out infinite alternate; }
  .m3 { width: 760px; height: 760px; left: 30%; bottom: -380px; background: #ffd37a; animation: m3 15s ease-in-out infinite alternate; }
  .m4 { width: 560px; height: 560px; right: 10%; bottom: -220px; background: #ffb3a6; animation: m1 19s ease-in-out infinite alternate-reverse; }
  .m5 { width: 520px; height: 520px; left: 8%; bottom: -160px; background: var(--accent); opacity: .35; transition: background 1s; animation: m2 13s ease-in-out infinite alternate-reverse; }
  @keyframes m1 { to { transform: translate(420px, 260px) scale(1.15); } }
  @keyframes m2 { to { transform: translate(-460px, 300px) scale(.9); } }
  @keyframes m3 { to { transform: translate(-380px, -240px) scale(1.2); } }

  /* kartu */
  #card { position: absolute; left: 120px; top: 160px; width: 1680px; height: 820px; border-radius: 60px; z-index: 3;
    background: rgba(255,255,255,.86); border: 3px solid rgba(255,255,255,.95); box-shadow: 0 40px 90px rgba(30,35,64,.16), inset 0 2px 0 #fff; }
  #card::before { content: ''; position: absolute; left: 60px; top: 0; width: 220px; height: 10px; border-radius: 0 0 10px 10px; background: var(--accent); transition: background 1s; }

  #logo { position: absolute; left: 130px; top: 50px; height: 76px; z-index: 6; }
  #clock { position: absolute; right: 130px; top: 46px; z-index: 6; display: flex; align-items: baseline; gap: 18px; background: rgba(255,255,255,.75); border-radius: 999px; padding: 12px 34px 14px; box-shadow: 0 10px 30px rgba(30,35,64,.1); }
  #clock b { font-weight: 800; font-size: 50px; line-height: 1; font-variant-numeric: tabular-nums; }
  #clock span { font-weight: 700; font-size: 22px; color: var(--body); }
  #site { position: absolute; left: 50%; bottom: 34px; transform: translateX(-50%); z-index: 6; font-weight: 800; font-size: 26px; color: var(--ink); opacity: .7; letter-spacing: .04em; }
  #pause { right: 130px; bottom: 38px; font-weight: 800; font-size: 22px; color: var(--body); }

  /* isi di dalam kartu */
  .slide { left: 120px; top: 160px; width: 1680px; height: 820px; padding: 80px 110px; }
  .center { align-items: center; text-align: center; }
  .kick { align-self: flex-start; display: inline-flex; align-items: center; gap: 14px; font-weight: 800; font-size: 26px; letter-spacing: .12em; text-transform: uppercase;
    color: var(--accent); background: var(--accent-bg); padding: 10px 26px 12px; border-radius: 999px; }
  .kick::before { content: ''; width: 14px; height: 14px; border-radius: 50%; background: var(--accent); }
  .center .kick { align-self: center; }
  .title { font-weight: 800; font-size: 132px; line-height: 1.02; margin-top: 26px; letter-spacing: -.035em; }
  .title em { font-style: normal; background: linear-gradient(90deg, var(--accent), #29a9df); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .title.t-md { font-size: 92px; }
  .sub { font-weight: 600; font-size: 40px; line-height: 1.45; color: var(--body); margin-top: 28px; max-width: 1300px; }
  .pill { display: inline-block; margin-top: 40px; font-weight: 800; font-size: 34px; color: #fff; background: var(--accent); padding: 14px 40px 16px; border-radius: 999px; box-shadow: 0 14px 30px rgba(30,35,64,.14); }

  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 24px 30px; margin-top: 40px; }
  .rows.one { grid-template-columns: 1fr; gap: 18px; }
  .row { display: flex; align-items: center; gap: 24px; background: #f5f7fc; border-radius: 30px; padding: 22px 28px; }
  .row .tile { width: 84px; height: 84px; border-radius: 26px; box-shadow: 0 10px 20px rgba(30,35,64,.12); }
  .row .tile svg { stroke: #fff; stroke-width: 2.2; }
  .row b { display: block; font-weight: 800; font-size: 38px; line-height: 1.12; letter-spacing: -.01em; }
  .row span { display: block; font-weight: 600; font-size: 25px; color: var(--body); margin-top: 6px; }
  .rows.one .row { padding: 16px 26px; }
  .rows.one .tile { width: 72px; height: 72px; border-radius: 22px; }

  .phrase { font-weight: 800; font-size: 112px; line-height: 1.05; margin-top: 8px; letter-spacing: -.03em; text-wrap: balance; }
  .quote { font-weight: 800; font-size: 240px; line-height: .6; height: 100px; margin-top: 30px; color: var(--accent); opacity: .3; }
  .mean { font-weight: 700; font-size: 42px; color: var(--body); margin-top: 30px; }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 24px 30px; margin-top: 40px; }
  .say div { background: #f5f7fc; border-radius: 30px; padding: 26px 34px; position: relative; }
  .say div::before { content: ''; position: absolute; left: 0; top: 26px; bottom: 26px; width: 8px; border-radius: 0 8px 8px 0; background: var(--accent); }
  .say b { display: block; font-weight: 800; font-size: 40px; line-height: 1.15; letter-spacing: -.01em; }
  .say span { display: block; font-weight: 600; font-size: 27px; color: var(--body); margin-top: 8px; }

  .ad { gap: 60px; }
  .cards { display: flex; gap: 28px; margin-top: 40px; }
  .card { flex: 1; border-radius: 34px; padding: 30px 34px; background: #f5f7fc; position: relative; overflow: hidden; }
  .card::after { content: ''; position: absolute; right: -40px; top: -40px; width: 140px; height: 140px; border-radius: 50%; background: var(--c); opacity: .18; }
  .card b { display: block; font-weight: 800; font-size: 50px; color: var(--c); letter-spacing: -.02em; }
  .card span { display: block; font-weight: 600; font-size: 27px; color: var(--body); margin-top: 10px; line-height: 1.45; }
  .qr { flex: 0 0 auto; width: 400px; padding: 30px; border-radius: 40px; background: #fff; text-align: center; box-shadow: 0 24px 50px rgba(30,35,64,.14); }
  .qr svg { width: 340px; height: 340px; }
  .qr p { font-weight: 800; font-size: 25px; margin-top: 14px; color: var(--accent); }
  .big-url { display: inline-block; margin-top: 40px; font-weight: 800; font-size: 56px; color: #fff; background: var(--accent); padding: 12px 46px 16px; border-radius: 999px; box-shadow: 0 14px 30px rgba(30,35,64,.14); }
</style>
</head>
<body>
<div id="stage">
  <i class="mesh m1"></i><i class="mesh m2"></i><i class="mesh m3"></i><i class="mesh m4"></i><i class="mesh m5"></i>
  <div id="card"></div>
  @include('layar._isi')
</div>
<script>window.LAYAR_ACC = { green: ['#46a23b', '#e3f3df'], blue: ['#1b92c6', '#ddf0fa'], yellow: ['#d69a00', '#fdf0cc'], coral: ['#e5583f', '#fde3dd'] };</script>
@include('layar._mesin')
</body>
</html>
