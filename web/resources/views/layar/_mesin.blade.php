{{-- Mesin slide bersama: jam WITA, frasa harian, 10 dtk/slide, fade-out, tombol remote. --}}
<script>
(() => {
  const START = @json($mode);
  // warna aksen per slide; layout boleh menimpanya lewat window.LAYAR_ACC
  const ACC = window.LAYAR_ACC || { green: ['#54b948', '#e7f4e5'], blue: ['#29a9df', '#e7f3fb'], yellow: ['#e0a300', '#fdf2d2'], coral: ['#f2735f', '#fde7e3'] };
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
    stage.style.setProperty('--accent', c); stage.style.setProperty('--accent-bg', bg); stage.dataset.accent = s.dataset.accent;
    window.LAYAR_ONSHOW?.(s, i);
    clearTimeout(timer); if (!paused) timer = setTimeout(() => next(1), DUR * 1000);
  }
  // pindah slide: isi slide sekarang memudar dulu, baru slide berikutnya muncul
  function next(step) {
    clearTimeout(timer); const s = list[i]; s.classList.add('out');
    timer = setTimeout(() => show(i + step), window.LAYAR_OUT_MS || 800);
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
