{{-- Isi slide BERSAMA untuk semua layout /layar/{nomor}. Ubah teks di sini saja;
     tiap layout (gaya1, gaya2, ...) hanya mengatur tampilan lewat CSS-nya sendiri. --}}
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
      <div class="title t-md h in" style="--d:1">Siapkan <em>dirimu</em></div>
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
      <div class="title t-md h in" style="--d:1">Biar belajar <em>nyaman</em></div>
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
      <div class="title t-md h in" style="--d:1">Coba ucapkan <em>ini</em></div>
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
        <div class="title t-md h in" style="--d:1">Ajak teman <em>belajar bareng</em></div>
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
        <div class="title t-md h in" style="--d:1">Belajar juga <em>di rumah</em></div>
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
      <div class="title t-md h in" style="--d:1">Jangan <em>lupa</em> ya</div>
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
      <div class="title t-md h in" style="--d:1">Ruang <em>Orang Tua / Wali</em></div>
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
