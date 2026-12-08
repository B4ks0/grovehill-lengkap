{{--
    Layar kelas: tayangan slide untuk TV di ruang kelas, diputar sebelum les
    dimulai (/layar-kelas) dan setelah les selesai (/layar-kelas/selesai).
    Halaman ini sengaja berdiri sendiri, tanpa layout situs: tanpa menu, tanpa
    cookie notice, tanpa footer. Slide berganti otomatis; tombol di remote/
    keyboard: panah kiri/kanan = pindah slide, spasi = jeda, F = layar penuh,
    M = tukar set "mulai"/"selesai".
--}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Kelas · Grovehill &amp; Co</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@600;700;800;900&display=swap">
<style>
  :root { --green:#54b948; --green-d:#3f9a35; --blue:#29a9df; --blue-d:#1b8fc2; --yellow:#f5b61e; --yellow-d:#c98d00; --coral:#f2735f; --coral-d:#d9533e;
    --ink:#2a2d45; --body:#565b72; --muted:#8b90a6; --cream:#fff8ec; --mint:#e7f4e5; --blue-bg:#e7f3fb; --yellow-bg:#fdf2d2; --coral-bg:#fde7e3;
    --accent: var(--green); --accent-bg: var(--mint); }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { width: 100%; height: 100%; overflow: hidden; background: var(--cream); }
  body { font-family: 'Nunito', system-ui, sans-serif; color: var(--ink); cursor: none; }
  body.mouse { cursor: default; }
  /* panggung 1920×1080 yang diskalakan pas ke layar TV apa pun */
  #stage { position: absolute; left: 50%; top: 50%; width: 1920px; height: 1080px; transform-origin: 0 0; overflow: hidden; background: var(--cream); }
  .h { font-family: 'Fredoka', sans-serif; font-weight: 700; letter-spacing: -.01em; }

  /* latar: gelembung warna lembut yang bergerak pelan */
  .blob { position: absolute; border-radius: 50%; filter: blur(8px); opacity: .7; transition: background 1.2s ease; }
  #b1 { width: 900px; height: 900px; left: -260px; top: 420px; background: var(--accent-bg); animation: drift1 16s ease-in-out infinite alternate; }
  #b2 { width: 700px; height: 700px; right: -200px; top: -260px; background: var(--yellow-bg); animation: drift2 19s ease-in-out infinite alternate; }
  #b3 { width: 520px; height: 520px; right: 260px; bottom: -260px; background: var(--blue-bg); animation: drift3 14s ease-in-out infinite alternate; }
  #b4 { width: 380px; height: 380px; left: 38%; top: -200px; background: var(--coral-bg); opacity: .55; animation: drift2 22s ease-in-out infinite alternate-reverse; }
  @keyframes drift1 { 50% { transform: translate(260px, -140px) scale(1.12); } to { transform: translate(520px, -40px) scale(.95); } }
  @keyframes drift2 { 50% { transform: translate(-300px, 180px) scale(.9); } to { transform: translate(-560px, 60px) scale(1.1); } }
  @keyframes drift3 { 50% { transform: translate(-280px, -200px) scale(1.15); } to { transform: translate(-620px, -60px) scale(1); } }
  .spark { position: absolute; width: 34px; height: 34px; opacity: .8; animation: twinkle 4s ease-in-out infinite; }
  @keyframes twinkle { 50% { transform: scale(.6) rotate(20deg); opacity: .35; } }

  /* kepala & kaki layar */
  #logo { position: absolute; left: 90px; top: 64px; height: 84px; }
  #clock { position: absolute; right: 90px; top: 58px; text-align: right; }
  #clock b { display: block; font-family: 'Fredoka'; font-weight: 600; font-size: 66px; line-height: 1; font-variant-numeric: tabular-nums; }
  #clock span { font-weight: 800; font-size: 26px; color: var(--body); }
  #site { position: absolute; right: 90px; bottom: 40px; font-family: 'Fredoka'; font-weight: 600; font-size: 30px; color: var(--accent); transition: color 1s; }
  #pause { position: absolute; left: 90px; bottom: 40px; font-weight: 900; font-size: 24px; color: var(--muted); opacity: 0; transition: opacity .3s; }
  body.paused #pause { opacity: 1; }

  /* slide */
  .slide { position: absolute; left: 0; top: 0; width: 1920px; height: 1080px; padding: 190px 150px 130px; display: none; }
  .slide.on { display: flex; animation: grow 11s linear both; }
  @keyframes grow { from { transform: scale(1); } to { transform: scale(1.08); } }
  .slide.out { opacity: 0; transition: opacity .8s ease; }
  .slide.on .in { animation: rise .9s cubic-bezier(.2,.8,.2,1) both; animation-delay: calc(var(--d, 0) * .12s + .1s); }
  .slide.on .pop { animation: pop .8s cubic-bezier(.3,1.6,.5,1) both; animation-delay: calc(var(--d, 0) * .12s + .1s); }
  @keyframes rise { from { opacity: 0; transform: translateY(46px); } to { opacity: 1; transform: none; } }
  @keyframes pop { from { opacity: 0; transform: scale(.4) rotate(-6deg); } to { opacity: 1; transform: none; } }
  .col { display: flex; flex-direction: column; justify-content: center; width: 100%; }
  .center { align-items: center; text-align: center; }
  .kick { font-weight: 900; font-size: 34px; letter-spacing: .14em; text-transform: uppercase; color: var(--accent); }
  .title { font-size: 150px; line-height: 1.02; margin-top: 18px; }
  .title em { font-style: normal; color: var(--accent); }
  .sub { font-weight: 800; font-size: 50px; line-height: 1.35; color: var(--body); margin-top: 30px; max-width: 1400px; }
  .pill { display: inline-block; font-weight: 900; font-size: 38px; padding: 14px 40px 18px; border-radius: 999px; background: var(--accent-bg); color: var(--accent); margin-top: 44px; }
  .tile { width: 116px; height: 116px; border-radius: 34px; display: flex; align-items: center; justify-content: center; flex: 0 0 auto; }
  .tile svg { width: 60%; height: 60%; stroke: #fff; stroke-width: 2.2; fill: none; stroke-linecap: round; stroke-linejoin: round; }

  /* daftar dengan ikon */
  .rows { display: grid; grid-template-columns: 1fr 1fr; gap: 34px 60px; margin-top: 56px; }
  .row { display: flex; align-items: center; gap: 30px; background: #fff; border-radius: 36px; padding: 26px 34px; box-shadow: 0 18px 40px #2a2d450d; }
  .row b { display: block; font-family: 'Fredoka'; font-weight: 600; font-size: 46px; line-height: 1.1; }
  .row span { display: block; font-weight: 800; font-size: 30px; color: var(--body); margin-top: 6px; }
  .rows.one { grid-template-columns: 1fr; gap: 26px; max-width: 1500px; }

  /* frasa hari ini */
  .phrase { font-size: 130px; line-height: 1.08; margin-top: 30px; color: var(--ink); text-wrap: balance; }
  .mean { font-weight: 800; font-size: 54px; color: var(--body); margin-top: 34px; }
  .quote { font-family: 'Fredoka'; font-weight: 700; font-size: 340px; line-height: .6; color: var(--accent); opacity: .25; height: 150px; }

  /* ungkapan kelas */
  .say { display: grid; grid-template-columns: 1fr 1fr; gap: 30px 44px; margin-top: 50px; }
  .say div { background: #fff; border-radius: 34px; padding: 30px 40px; box-shadow: 0 18px 40px #2a2d450d; border-left: 14px solid var(--accent); }
  .say b { display: block; font-family: 'Fredoka'; font-weight: 600; font-size: 50px; line-height: 1.15; }
  .say span { display: block; font-weight: 800; font-size: 32px; color: var(--body); margin-top: 8px; }

  /* iklan */
  .ad { display: flex; gap: 60px; align-items: center; width: 100%; }
  .cards { display: flex; gap: 36px; margin-top: 50px; }
  .card { flex: 1; background: #fff; border-radius: 40px; padding: 40px 44px; box-shadow: 0 18px 40px #2a2d450f; border-top: 16px solid var(--c); }
  .card b { display: block; font-family: 'Fredoka'; font-weight: 700; font-size: 60px; color: var(--c); }
  .card span { display: block; font-weight: 800; font-size: 32px; color: var(--body); margin-top: 12px; line-height: 1.35; }
  .qr { flex: 0 0 auto; width: 430px; background: #fff; border-radius: 44px; padding: 34px; text-align: center; box-shadow: 0 22px 50px #2a2d4514; }
  .qr svg { width: 360px; height: 360px; display: block; }
  .qr p { font-weight: 900; font-size: 30px; margin-top: 16px; color: var(--accent); }
  .big-url { font-family: 'Fredoka'; font-weight: 600; font-size: 64px; color: #fff; background: var(--accent); display: inline-block; padding: 14px 56px 22px; border-radius: 999px; margin-top: 46px; }
</style>
</head>
<body>
<div id="stage">
  <div class="blob" id="b1"></div><div class="blob" id="b2"></div><div class="blob" id="b3"></div><div class="blob" id="b4"></div>
  <svg class="spark" style="left:46%;top:150px" viewBox="0 0 24 24"><path d="M12 1l2.6 8.4L23 12l-8.4 2.6L12 23l-2.6-8.4L1 12l8.4-2.6z" fill="#f5b61e"/></svg>
  <svg class="spark" style="left:88%;top:62%;animation-delay:1.3s" viewBox="0 0 24 24"><path d="M12 1l2.6 8.4L23 12l-8.4 2.6L12 23l-2.6-8.4L1 12l8.4-2.6z" fill="#29a9df"/></svg>
  <svg class="spark" style="left:6%;top:30%;animation-delay:2.4s" viewBox="0 0 24 24"><path d="M12 1l2.6 8.4L23 12l-8.4 2.6L12 23l-2.6-8.4L1 12l8.4-2.6z" fill="#54b948"/></svg>

  <img id="logo" src="{{ asset('grovehill/grovehill-logo.png') }}" alt="Grovehill & Co">
  <div id="clock"><b id="jam">--.--</b><span id="tgl"></span></div>

  {{-- ================= SEBELUM LES ================= --}}
  <section class="slide" data-set="mulai" data-accent="green">
    <div class="col center">
      <div class="kick in">Selamat datang · Welcome</div>
      <div class="title h in" style="--d:1">Hello, <em>everyone!</em></div>
      <div class="sub in" style="--d:2">Senang bertemu lagi. Silakan duduk dan bersiap,<br>kelas akan segera dimulai.</div>
    </div>
  </section>

  <section class="slide" data-set="mulai" data-accent="blue">
    <div class="col">
      <div class="kick in">Sambil menunggu</div>
      <div class="title h in" style="--d:1;font-size:104px">Siapkan <em>dirimu</em></div>
      <div class="rows">
        <div class="row in" style="--d:2"><div class="tile" style="background:var(--blue)"><svg viewBox="0 0 24 24"><path d="M2 6.5C5 5 9 5 12 7c3-2 7-2 10-.5V19c-3-1.5-7-1.5-10 .5-3-2-7-2-10-.5z"/><path d="M12 7v12.5"/></svg></div><div><b>Buku catatan</b><span>Tulis kosakata baru</span></div></div>
        <div class="row in" style="--d:3"><div class="tile" style="background:var(--green)"><svg viewBox="0 0 24 24"><path d="M15.5 4.5l4 4L8 20H4v-4z"/><path d="M13 7l4 4"/></svg></div><div><b>Alat tulis</b><span>Pulpen atau pensil</span></div></div>
        <div class="row in" style="--d:4"><div class="tile" style="background:var(--coral)"><svg viewBox="0 0 24 24"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M3 3l18 18"/></svg></div><div><b>HP mode senyap</b><span>Fokus belajar dulu</span></div></div>
        <div class="row in" style="--d:5"><div class="tile" style="background:var(--yellow)"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9.5h.01M15 9.5h.01"/></svg></div><div><b>Semangat!</b><span>Siap bicara bahasa Inggris</span></div></div>
      </div>
    </div>
  </section>

  <section class="slide" data-set="mulai" data-accent="coral">
    <div class="col">
      <div class="kick in">Aturan kecil di kelas</div>
      <div class="title h in" style="--d:1;font-size:104px">Biar belajar <em>nyaman</em></div>
      <div class="rows">
        <div class="row in" style="--d:2"><div class="tile" style="background:var(--coral)"><svg viewBox="0 0 24 24"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/></svg></div><div><b>Datang tepat waktu</b><span>Supaya tidak ketinggalan materi pembuka</span></div></div>
        <div class="row in" style="--d:3"><div class="tile" style="background:var(--blue)"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/></svg></div><div><b>Berani bicara, salah itu wajar</b><span>Setiap kesalahan adalah bagian dari belajar</span></div></div>
        <div class="row in" style="--d:4"><div class="tile" style="background:var(--green)"><svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.3-9.2C1.4 8.3 3.7 4.5 7.3 4.5c2 0 3.6 1.1 4.7 2.7 1.1-1.6 2.7-2.7 4.7-2.7 3.6 0 5.9 3.8 4.6 7.3C19.5 16.4 12 21 12 21z"/></svg></div><div><b>Saling menghargai</b><span>Dengarkan teman dan instruktur saat bicara</span></div></div>
        <div class="row in" style="--d:5"><div class="tile" style="background:var(--yellow)"><svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg></div><div><b>Jaga kebersihan kelas</b><span>Rapikan meja sebelum pulang</span></div></div>
      </div>
    </div>
  </section>

  <section class="slide" data-set="mulai selesai" data-os="3" data-accent="yellow" data-phrase>
    <div class="col center">
      <div class="kick in">Phrase of the day</div>
      <div class="quote in" style="--d:1">“</div>
      <div class="phrase h in" style="--d:2" data-en></div>
      <div class="mean in" style="--d:3" data-id></div>
    </div>
  </section>

  <section class="slide" data-set="mulai" data-accent="blue">
    <div class="col">
      <div class="kick in">Classroom English</div>
      <div class="title h in" style="--d:1;font-size:104px">Coba ucapkan <em>ini</em></div>
      <div class="say">
        <div class="in" style="--d:2"><b>Could you repeat that, please?</b><span>Bisa diulang, Kak?</span></div>
        <div class="in" style="--d:3"><b>I don't understand.</b><span>Saya belum paham.</span></div>
        <div class="in" style="--d:4"><b>How do you say … in English?</b><span>Bahasa Inggrisnya … apa?</span></div>
        <div class="in" style="--d:5"><b>May I go to the restroom?</b><span>Boleh saya ke toilet?</span></div>
      </div>
    </div>
  </section>

  <section class="slide" data-set="mulai" data-accent="green">
    <div class="col center">
      <div class="kick in">English zone</div>
      <div class="title h in" style="--d:1">Let's speak <em>English!</em></div>
      <div class="sub in" style="--d:2">Di kelas ini, kita latihan pakai bahasa Inggris.<br>Pelan-pelan saja, yang penting berani mencoba.</div>
      <div class="pill pop" style="--d:4">Mistakes are proof that you are trying.</div>
    </div>
  </section>

  <section class="slide" data-set="mulai selesai" data-os="5" data-accent="blue">
    <div class="ad">
      <div class="col" style="flex:1">
        <div class="kick in">Belajar di Grovehill &amp; Co</div>
        <div class="title h in" style="--d:1;font-size:100px">Ajak teman <em>belajar bareng</em></div>
        <div class="cards">
          <div class="card in" style="--d:2;--c:var(--green)"><b>Les Privat</b><span>Belajar satu-satu bersama instruktur, online atau kunjungan rumah.</span></div>
          <div class="card in" style="--d:3;--c:var(--blue)"><b>Classroom</b><span>Belajar seru dalam kelompok kecil di kelas [Kota].</span></div>
        </div>
      </div>
      @if($qrDaftar)
        <div class="qr pop" style="--d:4">{!! $qrDaftar !!}<p>grovehill.co.id/daftar</p></div>
      @endif
    </div>
  </section>

  <section class="slide" data-set="mulai" data-accent="yellow">
    <div class="ad">
      <div class="col" style="flex:1">
        <div class="kick in">LMS Grovehill</div>
        <div class="title h in" style="--d:1;font-size:104px">Belajar juga <em>di rumah</em></div>
        <div class="sub in" style="--d:2">Materi tiap pertemuan, latihan dari Pre-A1 sampai C1, Pustaka, dan Live Quiz. Semua ada di satu tempat.</div>
        <div><span class="big-url pop" style="--d:4">grovehill.co.id</span></div>
      </div>
      @if($qrLms)
        <div class="qr pop" style="--d:4">{!! $qrLms !!}<p>Masuk ke LMS</p></div>
      @endif
    </div>
  </section>

  {{-- ================= SETELAH LES ================= --}}
  <section class="slide" data-set="selesai" data-os="1" data-accent="green">
    <div class="col center">
      <div class="kick in">Kelas selesai</div>
      <div class="title h in" style="--d:1">Great <em>job</em> today!</div>
      <div class="sub in" style="--d:2">Terima kasih sudah belajar dengan semangat hari ini.</div>
      <div class="pill pop" style="--d:4">See you next time!</div>
    </div>
  </section>

  <section class="slide" data-set="selesai" data-os="2" data-accent="blue">
    <div class="col">
      <div class="kick in">Sebelum pertemuan berikutnya</div>
      <div class="title h in" style="--d:1;font-size:104px">Jangan <em>lupa</em> ya</div>
      <div class="rows one">
        <div class="row in" style="--d:2"><div class="tile" style="background:var(--blue)"><svg viewBox="0 0 24 24"><path d="M2 6.5C5 5 9 5 12 7c3-2 7-2 10-.5V19c-3-1.5-7-1.5-10 .5-3-2-7-2-10-.5z"/><path d="M12 7v12.5"/></svg></div><div><b>Baca ulang materi hari ini</b><span>Ada di menu Sesi pada LMS</span></div></div>
        <div class="row in" style="--d:3"><div class="tile" style="background:var(--green)"><svg viewBox="0 0 24 24"><path d="M4 20V15h5v-5h5V5h6v15z"/></svg></div><div><b>Kerjakan latihan</b><span>Sedikit tiap hari lebih baik daripada banyak sekaligus</span></div></div>
        <div class="row in" style="--d:4"><div class="tile" style="background:var(--yellow)"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/></svg></div><div><b>Pakai kata baru hari ini</b><span>Coba di rumah, ke teman, atau ke keluarga</span></div></div>
      </div>
    </div>
  </section>

  <section class="slide" data-set="selesai" data-os="4" data-accent="coral">
    <div class="col center">
      <div class="kick in">Untuk orang tua / wali</div>
      <div class="title h in" style="--d:1;font-size:118px">Ruang <em>Orang Tua / Wali</em></div>
      <div class="sub in" style="--d:2">Pantau perkembangan belajar anak, rekap bulanan, rencana belajar, pembayaran, dan laporan.</div>
      <div class="pill pop" style="--d:4">grovehill.co.id → Masuk → pilih “Orang tua”</div>
    </div>
  </section>

  <section class="slide" data-set="selesai" data-os="6" data-accent="yellow">
    <div class="col center">
      <div class="kick in">Sampai jumpa</div>
      <div class="title h in" style="--d:1">Take <em>care!</em></div>
      <div class="sub in" style="--d:2">Hati-hati di jalan, sampai bertemu di pertemuan berikutnya.</div>
    </div>
  </section>

  <div id="pause">Dijeda · tekan spasi</div>
  <div id="site">grovehill.co.id</div>
</div>
<script>
(() => {
  const START = @json($mode);
  const ACC = { green: ['#54b948', '#e7f4e5'], blue: ['#29a9df', '#e7f3fb'], yellow: ['#e0a300', '#fdf2d2'], coral: ['#f2735f', '#fde7e3'] };
  const PHRASES = [
    ['Practice makes perfect.', 'Latihan membuat kita makin mahir.'],
    ['Never stop learning.', 'Jangan pernah berhenti belajar.'],
    ['Mistakes help us learn.', 'Kesalahan membantu kita belajar.'],
    ['Every expert was once a beginner.', 'Setiap ahli dulunya juga pemula.'],
    ['Little by little, a little becomes a lot.', 'Sedikit demi sedikit, lama-lama menjadi bukit.'],
    ["Don't be afraid to ask.", 'Jangan takut bertanya.'],
    ['You can do it!', 'Kamu pasti bisa!'],
    ['Today a reader, tomorrow a leader.', 'Hari ini pembaca, besok pemimpin.'],
    ['Believe in yourself.', 'Percayalah pada dirimu sendiri.'],
    ['Small steps every day.', 'Langkah kecil setiap hari.'],
    ['Learning is a journey.', 'Belajar adalah sebuah perjalanan.'],
    ['Better late than never.', 'Lebih baik terlambat daripada tidak sama sekali.'],
    ['Keep going, you are doing great.', 'Terus lanjutkan, kamu sudah hebat.'],
    ['Knowledge is power.', 'Pengetahuan adalah kekuatan.'],
  ];
  const stage = document.getElementById('stage'), body = document.body;
  // panggung 1920×1080 diskalakan agar pas di layar TV mana pun
  function fit() { const s = Math.min(innerWidth / 1920, innerHeight / 1080); stage.style.transform = `scale(${s}) translate(-50%, -50%)`; }
  addEventListener('resize', fit); fit();

  // jam & tanggal WITA ([Kota])
  const fJam = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', hour12: false });
  const fTgl = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Makassar', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  function tick() { const d = new Date(); document.getElementById('jam').textContent = fJam.format(d).replace(':', '.'); document.getElementById('tgl').textContent = fTgl.format(d); }
  tick(); setInterval(tick, 1000);

  // frasa hari ini: berganti tiap hari (WITA)
  function phrase() {
    const day = Math.floor((Date.now() + 8 * 3600e3) / 86400e3), [en, id] = PHRASES[day % PHRASES.length];
    document.querySelectorAll('[data-phrase]').forEach(s => { s.querySelector('[data-en]').textContent = en; s.querySelector('[data-id]').textContent = id; });
  }

  const DUR = 10; // detik per slide, sama untuk semua slide
  let set = START, list = [], i = 0, timer = null, paused = false;
  function build() {
    list = [...document.querySelectorAll('.slide')].filter(s => s.dataset.set.split(' ').includes(set));
    // set "selesai" punya urutan sendiri (data-os), set "mulai" mengikuti urutan di halaman
    if (set === 'selesai') list.sort((a, b) => (+a.dataset.os || 99) - (+b.dataset.os || 99));
  }
  function show(n) {
    phrase();
    document.querySelectorAll('.slide.on').forEach(s => s.classList.remove('on', 'out'));
    i = (n + list.length) % list.length; const s = list[i];
    void s.offsetWidth; s.classList.add('on');
    const [c, bg] = ACC[s.dataset.accent] || ACC.green;
    stage.style.setProperty('--accent', c); stage.style.setProperty('--accent-bg', bg);
    clearTimeout(timer); if (!paused) timer = setTimeout(() => next(1), DUR * 1000);
  }
  // pindah slide: isi slide sekarang memudar dulu, baru slide berikutnya muncul
  function next(step) {
    clearTimeout(timer); const s = list[i]; s.classList.add('out');
    timer = setTimeout(() => show(i + step), 800);
  }
  build(); show(0);

  addEventListener('keydown', e => {
    if (e.key === 'ArrowRight' || e.key === 'PageDown') next(1);
    else if (e.key === 'ArrowLeft' || e.key === 'PageUp') next(-1);
    else if (e.key === ' ' || e.key === 'Enter') { paused = !paused; body.classList.toggle('paused', paused); show(i); }
    else if (e.key === 'f' || e.key === 'F') { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.(); }
    else if (e.key === 'm' || e.key === 'M') { set = set === 'mulai' ? 'selesai' : 'mulai'; build(); show(0); }
  });
  // klik/ketuk = layar penuh; kursor muncul sebentar saat mouse digerakkan
  addEventListener('click', () => { if (!document.fullscreenElement) document.documentElement.requestFullscreen?.().catch(() => {}); });
  let mt; addEventListener('mousemove', () => { body.classList.add('mouse'); clearTimeout(mt); mt = setTimeout(() => body.classList.remove('mouse'), 2500); });
  // layar jangan mati selama tayang
  async function wake() { try { await navigator.wakeLock?.request('screen'); } catch (e) {} }
  wake(); document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && wake());
  // muat ulang tiap 6 jam supaya isi terbaru ikut tampil
  setTimeout(() => location.reload(), 6 * 3600e3);
})();
</script>
</body>
</html>
