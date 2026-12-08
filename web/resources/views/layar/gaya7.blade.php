{{--
    Layar kelas · LAYOUT 7 "Retro" (/layar/7, /layar/7/selesai).
    Gaya groovy 70-an: krem hangat, sinar matahari retro yang berputar pelan,
    garis bergelombang 4 warna yang mengalir di bawah, bunga daisy melayang,
    judul huruf melengkung tebal dengan bayangan berlapis.
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas 7 · Grovehill &amp; Co</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Shrikhand&family=DM+Sans:opsz,wght@9..40,500;9..40,700;9..40,800&display=swap">
@include('layar._dasar')
<style>
  :root { --ink: #43261a; --body: #6e4a35; --cream: #fbeed7; --orange: #e8692c; --mustard: #f2b134; --olive: #5f9b3c; --teal: #1f8a8a;
    --green: #5f9b3c; --blue: #1f8a8a; --yellow: #e2a01c; --coral: #e8692c; }
  body { background: var(--cream); font-family: 'DM Sans', sans-serif; color: var(--ink); }
  #stage { background: var(--cream); --accent: #4f8f2f; --accent-bg: #e2efcf; }

  /* sinar matahari retro dari pojok kanan bawah, berputar sangat pelan */
  .burst { position: absolute; left: 1700px; top: 1000px; width: 2600px; height: 2600px; margin: -1300px 0 0 -1300px; z-index: 1; opacity: .5;
    background: repeating-conic-gradient(from 0deg, #f7dfb5 0deg 7.5deg, transparent 7.5deg 15deg); animation: turn 150s linear infinite; will-change: transform; }
  @keyframes turn { to { transform: rotate(360deg); } }
  /* pelangi setengah lingkaran di pojok kanan bawah */
  .rainbow { position: absolute; left: 1700px; top: 1000px; width: 760px; height: 760px; margin: -380px 0 0 -380px; border-radius: 50%; z-index: 2;
    background: radial-gradient(circle, var(--cream) 0 30%, var(--teal) 30% 44%, var(--olive) 44% 58%, var(--mustard) 58% 72%, var(--orange) 72% 86%, transparent 86%); }

  /* bunga daisy melayang */
  .daisy { position: absolute; z-index: 2; will-change: transform; }
  .d1 { left: 26px; top: 200px; width: 110px; animation: spin 22s linear infinite, bob 7s ease-in-out infinite alternate; }
  .d2 { left: 1500px; top: 250px; width: 84px; animation: spin 18s linear infinite reverse, bob 6s ease-in-out infinite alternate-reverse; }
  .d3 { left: 940px; top: 60px; width: 64px; animation: spin 26s linear infinite; }
  .d4 { left: 60px; top: 800px; width: 74px; animation: spin 20s linear infinite reverse; }
  @keyframes spin { to { rotate: 360deg; } }
  @keyframes bob { to { translate: 0 40px; } }

  /* garis bergelombang yang mengalir */
  .waves { position: absolute; left: 0; bottom: 0; width: 3840px; height: 170px; z-index: 3; animation: flow 22s linear infinite; will-change: transform; }
  @keyframes flow { to { transform: translateX(-1920px); } }

  /* kepala layar */
  #logo { position: absolute; left: 80px; top: 54px; height: 88px; z-index: 9; }
  #clock { position: absolute; right: 80px; top: 44px; z-index: 9; text-align: right; }
  #clock b { display: block; font-family: 'Shrikhand'; font-weight: 400; font-size: 70px; line-height: 1.05; font-variant-numeric: tabular-nums; color: var(--ink); text-shadow: 4px 4px 0 var(--mustard); }
  #clock span { display: block; font-weight: 800; font-size: 21px; letter-spacing: .06em; color: var(--body); }
  #site { position: absolute; left: 50%; bottom: 48px; transform: translateX(-50%); z-index: 9; font-family: 'Shrikhand'; font-size: 36px; color: var(--cream); text-shadow: 3px 3px 0 var(--ink); }
  #pause { right: 80px; bottom: 54px; font-weight: 800; font-size: 22px; color: var(--cream); text-shadow: 2px 2px 0 var(--ink); }

  /* isi */
  .slide { left: 0; top: 0; width: 1920px; height: 1080px; padding: 180px 170px 210px; }
  .center { align-items: center; text-align: center; }
  .kick { align-self: flex-start; font-weight: 800; font-size: 26px; letter-spacing: .14em; text-transform: uppercase; color: #fff; background: var(--accent);
    padding: 11px 30px 13px; border-radius: 999px; box-shadow: 4px 4px 0 var(--ink); transition: background 1s; }
  .center .kick { align-self: center; }
  .title { font-family: 'Shrikhand'; font-weight: 400; font-size: 136px; line-height: 1.08; margin-top: 30px; color: var(--ink); }
  .title em { font-style: normal; color: var(--accent); text-shadow: 4px 4px 0 var(--ink); transition: color 1s; }
  .title.t-md { font-size: 96px; }
  .sub { font-weight: 700; font-size: 38px; line-height: 1.45; color: var(--body); margin-top: 28px; max-width: 1300px; }
  .pill { display: inline-block; margin-top: 40px; font-family: 'Shrikhand'; font-size: 38px; color: var(--ink); background: var(--mustard); padding: 12px 40px 16px; border-radius: 999px;
    border: 4px solid var(--ink); box-shadow: 6px 6px 0 var(--ink); }

  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 26px 34px; margin-top: 40px; }
  .rows.one { grid-template-columns: 1fr; gap: 20px; max-width: 1250px; }
  .row { display: flex; align-items: center; gap: 24px; background: #fffaf0; border: 4px solid var(--ink); border-radius: 36px; padding: 20px 28px; box-shadow: 7px 7px 0 var(--ink); }
  .row .tile { width: 84px; height: 84px; border-radius: 50%; border: 4px solid var(--ink); }
  .row .tile svg { stroke: #fff; stroke-width: 2.4; }
  .row b { display: block; font-weight: 800; font-size: 37px; line-height: 1.12; }
  .row span { display: block; font-weight: 500; font-size: 25px; color: var(--body); margin-top: 6px; }
  .rows.one .row { padding: 14px 26px; }
  .rows.one .tile { width: 70px; height: 70px; }

  .phrase { font-family: 'Shrikhand'; font-size: 118px; line-height: 1.1; margin-top: 6px; text-wrap: balance; color: var(--ink); text-shadow: 5px 5px 0 var(--mustard); }
  .quote { font-family: 'Shrikhand'; font-size: 230px; line-height: .6; height: 100px; margin-top: 30px; color: var(--accent); transition: color 1s; }
  .mean { display: inline-block; font-weight: 800; font-size: 40px; margin-top: 30px; color: var(--ink); background: #fffaf0; border: 4px solid var(--ink); border-radius: 999px; padding: 8px 34px 12px; box-shadow: 5px 5px 0 var(--ink); }

  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 26px 34px; margin-top: 40px; }
  .say div { background: #fffaf0; border: 4px solid var(--ink); border-radius: 36px; padding: 24px 34px; box-shadow: 7px 7px 0 var(--accent); transition: box-shadow 1s; }
  .say b { display: block; font-weight: 800; font-size: 40px; line-height: 1.15; }
  .say span { display: block; font-weight: 500; font-size: 27px; color: var(--body); margin-top: 8px; }

  .ad { gap: 60px; }
  .cards { display: flex; gap: 34px; margin-top: 38px; }
  .card { flex: 1; background: #fffaf0; border: 4px solid var(--ink); border-radius: 36px; padding: 26px 32px; box-shadow: 8px 8px 0 var(--c); }
  .card b { display: block; font-family: 'Shrikhand'; font-weight: 400; font-size: 50px; color: var(--c); }
  .card span { display: block; font-weight: 500; font-size: 27px; color: var(--body); margin-top: 8px; line-height: 1.45; }
  .qr { flex: 0 0 auto; width: 400px; padding: 28px; border-radius: 44px; background: #fff; text-align: center; border: 5px solid var(--ink); box-shadow: 10px 10px 0 var(--orange); }
  .qr svg { width: 334px; height: 334px; }
  .qr p { font-family: 'Shrikhand'; font-size: 28px; margin-top: 10px; color: var(--ink); }
  .big-url { display: inline-block; margin-top: 38px; font-family: 'Shrikhand'; font-size: 60px; color: #fff; background: var(--accent); padding: 8px 40px 16px; border-radius: 999px;
    border: 4px solid var(--ink); box-shadow: 6px 6px 0 var(--ink); transition: background 1s; }
</style>
</head>
<body>
<div id="stage">
  <i class="burst"></i><i class="rainbow"></i>
  @php($daisy = '<svg viewBox="0 0 100 100"><g fill="#fffaf0" stroke="#43261a" stroke-width="3.5"><ellipse cx="50" cy="22" rx="13" ry="20"/><ellipse cx="50" cy="78" rx="13" ry="20"/><ellipse cx="22" cy="50" rx="20" ry="13"/><ellipse cx="78" cy="50" rx="20" ry="13"/><ellipse cx="30" cy="30" rx="13" ry="20" transform="rotate(-45 30 30)"/><ellipse cx="70" cy="70" rx="13" ry="20" transform="rotate(-45 70 70)"/><ellipse cx="70" cy="30" rx="13" ry="20" transform="rotate(45 70 30)"/><ellipse cx="30" cy="70" rx="13" ry="20" transform="rotate(45 30 70)"/></g><circle cx="50" cy="50" r="15" fill="#f2b134" stroke="#43261a" stroke-width="3.5"/></svg>')
  <div class="daisy d1">{!! $daisy !!}</div><div class="daisy d2">{!! $daisy !!}</div><div class="daisy d3">{!! $daisy !!}</div><div class="daisy d4">{!! $daisy !!}</div>
  {{-- 4 garis bergelombang; lebar 2× layar dan berulang tiap 1920px supaya alirannya mulus --}}
  <svg class="waves" viewBox="0 0 3840 170" preserveAspectRatio="none">
    @foreach ([['#e8692c', 20], ['#f2b134', 58], ['#5f9b3c', 96], ['#1f8a8a', 134]] as [$warna, $y])
      <path fill="{{ $warna }}" d="M0 {{ $y }} {{ str_repeat('q120 -34 240 0 t240 0 ', 16) }}V170H0z"/>
    @endforeach
  </svg>
  @include('layar._isi')
</div>
<script>window.LAYAR_ACC = { green: ['#4f8f2f', '#e2efcf'], blue: ['#1a7b7b', '#d5ecec'], yellow: ['#c98700', '#fbe6b5'], coral: ['#d2561c', '#fbdccb'] };</script>
@include('layar._mesin')
</body>
</html>
