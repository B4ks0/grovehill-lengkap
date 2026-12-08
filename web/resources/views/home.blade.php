<x-layouts.app :title="__('seo_title_home')">
    <div class="gh-home">
    {{-- HERO = poster Kelas Bahasa Inggris (landscape A4), seluruh gambar adalah tautan ke pendaftaran classroom.
         Dipasang 2026-11-23 atas permintaan pemilik; hero teks lama ada di cadangan home.blade.php.bak-* --}}
    <section class="gh-home-hero gh-poster-hero gh-hero-poster-img" aria-labelledby="poster-course-title">
      <h1 id="poster-course-title" class="gh-hp-sr">{{ app()->getLocale()==='en' ? 'English Classes in [Kota] — Grovehill & Co' : 'Kursus Kelas Bahasa Inggris di [Kota] — Grovehill & Co' }}</h1>
      <a class="gh-hp-link" href="{{ gh_url('/daftar') }}?program=classroom">
        <img src="/grovehill/poster-kelas-full-1600.webp"
             srcset="/grovehill/poster-kelas-full-640.webp 640w, /grovehill/poster-kelas-full-1600.webp 1600w, /grovehill/poster-kelas-full-2400.webp 2400w"
             sizes="(min-width: 1320px) 1200px, 94vw" width="1600" height="1112" fetchpriority="high" decoding="async"
             alt="Poster Kelas Bahasa Inggris Grovehill & Co untuk siswa SD, SMP, SMA/SMK. Lokasi kelas [Alamat disensor], [Kelurahan], Kec. [Kecamatan], Kota [Kota]. Rp150.000 per 8 kali pertemuan, pertemuan pertama gratis. Klik untuk daftar.">
      </a>
      <a class="gh-hp-cta" href="{{ gh_url('/daftar') }}?program=classroom">{{ app()->getLocale()==='en' ? 'Tap the poster to register' : 'Klik poster untuk daftar' }} <span aria-hidden="true">↗</span></a>
      <style>
      /* Poster selebar layar (full-bleed), tepat di bawah header bergradasi + logo berwarna */
      .gh-home .gh-hero-poster-img{display:block;background:#fffdf8;padding:88px 0 0;min-height:0;text-align:center}
      .gh-hp-sr{position:absolute!important;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
      .gh-hp-link{display:block;width:100%;margin:0;line-height:0}
      .gh-hp-link img{display:block;width:100%;height:auto}
      .gh-hp-link:focus-visible,.gh-hp-cta:focus-visible{outline:3px solid #46a23b;outline-offset:-6px}
      .gh-hp-cta{display:inline-block;margin:14px 0 18px;color:#092D48!important;font-size:14px;font-weight:800;letter-spacing:.02em;text-decoration:underline;text-underline-offset:5px;text-decoration-color:#46a23b}
      .home-shell .gh-home-public-header{background:linear-gradient(90deg,#ffffff 0%,#f2f9ef 50%,#e7f1fa 100%)!important;box-shadow:0 1px 0 rgba(9,45,72,.07)}
      .home-shell .gh-home-public-header.is-search-open{background:#fff!important}
      .home-shell .gh-home-public-header .gh-public-lang,
      .home-shell .gh-home-public-header .gh-blog-search-toggle,
      .home-shell .gh-home-public-header .gh-blog-mobile-menu summary{background:#fff!important;border-color:rgba(9,45,72,.16)!important;color:#092D48!important}
      .home-shell .gh-home-public-header .gh-public-lang:hover,
      .home-shell .gh-home-public-header .gh-blog-search-toggle:hover{background:#f5f3eb!important}
      .home-shell .gh-home-public-header .text-white{color:#092D48!important;filter:none!important}
      @media(max-width:767px){.gh-home .gh-hero-poster-img{padding-top:80px}.gh-hp-cta{margin:12px 0 16px;font-size:13px}}
      </style>
    </section>

    @include('partials.home-stats')

    <section id="program-paket" class="gh-progsec" data-home-reveal>
        <style>
            .gh-progsec{padding:4rem 1rem;max-width:80rem;margin:0 auto}
            @media(min-width:640px){.gh-progsec{padding:4rem 1.5rem}}
            @media(min-width:1024px){.gh-progsec{padding:4rem 2rem}}
            .gh-progsec .head{text-align:center;max-width:46rem;margin:0 auto}
            .gh-progsec .grid2{display:flex;flex-direction:column;gap:24px;margin-top:2.5rem}
            .gh-progsec .pcard{min-width:0;display:flex;flex-direction:column;padding:24px;align-items:stretch;border:1px solid var(--gh-line);border-radius:24px;background:#fff}
            .gh-progsec .pcard.green{background:#f4f8f5}
            .gh-progsec .logo{height:3.2rem;width:auto;max-width:15rem;object-fit:contain;object-position:left center;align-self:flex-start}
            .gh-progsec .tiers{margin-top:1.2rem}
            .gh-progsec .tier{padding:16px 0;border-bottom:1px solid var(--gh-line)}
            .gh-progsec .tier:first-child{padding-top:4px}
            .gh-progsec .tier:last-child{border-bottom:0}
            .gh-progsec .tier-top{display:flex;align-items:baseline;gap:8px;justify-content:space-between}
            .gh-progsec .tier-name{font-weight:800;font-size:1rem;color:var(--gh-ink)}
            .gh-progsec .tier-price{font-weight:800;font-size:1rem;color:var(--gh-ink);white-space:nowrap;text-align:right}
            .gh-progsec .tier-price small{display:block;font-weight:500;font-size:.68rem;line-height:1.4;color:var(--gh-muted);margin-top:2px}
            .gh-progsec .tier-level{margin-top:3px;font-size:.7rem;font-weight:600;color:var(--gh-muted)}
            .gh-progsec .tier-tags{margin-top:8px;display:flex;flex-wrap:wrap;gap:4px 0}
            .gh-progsec .tier-tags span{font-size:.73rem;color:var(--gh-body);line-height:1.5}
            .gh-progsec .tier-tags span:not(:last-child)::after{content:"·";margin:0 7px;color:var(--gh-muted)}
            .gh-progsec .classprice{margin-top:1.2rem;display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;padding-bottom:16px;border-bottom:1px solid var(--gh-line)}
            .gh-progsec .classprice .amt{font-size:2rem;font-weight:800;color:var(--gh-green-dark);line-height:1.15;letter-spacing:-.03em}
            .gh-progsec .classprice .unit{font-size:.78rem;color:var(--gh-muted);line-height:1.4}
            .gh-progsec .manfaat{margin:20px 0 24px;border-top:1px solid var(--gh-line);padding-top:18px;text-align:left}
            .gh-progsec .manfaat h4{margin:0 0 12px;font-size:.72rem;font-weight:700;color:var(--gh-muted)}
            .gh-progsec .manfaat ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:9px}
            .gh-progsec .manfaat li{display:flex;gap:9px;font-size:.84rem;line-height:1.5;color:var(--gh-body)}
            .gh-progsec .manfaat li::before{content:"✓";flex:none;font-weight:700;color:var(--gh-green-dark)}
            .gh-progsec .maplabel{margin:20px 0 4px;font-size:.9rem;font-weight:700;color:var(--gh-ink)}
            .gh-progsec .mapnote{margin:0 0 12px;font-size:.78rem;line-height:1.5;color:var(--gh-muted)}
            .gh-progsec .classmap{border-radius:12px;overflow:hidden;border:1px solid var(--gh-line);background:#e8eeea}
            .gh-progsec .classmap iframe{width:100%;height:180px;display:block;border:0}
            .gh-progsec .loc{margin-top:12px;font-size:.83rem;font-weight:600;color:var(--gh-ink);line-height:1.5}
            .gh-progsec .loc a{color:var(--gh-green-dark);text-decoration:none}
            .gh-progsec .loc a:hover{text-decoration:underline}
            .gh-progsec .coord{margin-top:3px;font-size:.71rem;color:var(--gh-muted)}
            .gh-progsec .freetrial{margin-top:16px;align-self:flex-start;display:inline-block;background:var(--gh-yellow-bg);color:var(--gh-yellow-dark);font-weight:700;font-size:.75rem;line-height:1.5;padding:6px 10px;border-radius:7px}
            .gh-progsec .cta{margin-top:auto;align-self:flex-start;text-align:center}
            @media(max-width:479px){.gh-progsec .pcard{padding:22px 20px}.gh-progsec .pcard{border-radius:18px}.gh-progsec .cta{width:100%}}
            @media(min-width:900px){.gh-progsec .pcard{padding:32px}}
        </style>

        @php
            $privatPackages = [
                ['name' => __('pg_nama_starter'),  'meta' => __('pg_level_pemula'),   'price' => 'Rp 500.000',   'accent' => 'var(--gh-green)',  'outcomes' => ['Basic vocabulary', 'Daily conversation', 'Phonics']],
                ['name' => __('pg_nama_reguler'),  'meta' => __('pg_level_menengah'), 'price' => 'Rp 800.000',   'accent' => 'var(--gh-blue)',   'outcomes' => ['Grammar practice', 'Reading & writing', 'Speaking fluency']],
                ['name' => __('pg_nama_intensif'), 'meta' => __('pg_level_lanjutan'), 'price' => 'Rp 1.200.000', 'accent' => 'var(--gh-yellow)', 'outcomes' => ['Academic English', 'Presentation', 'Exam prep']],
            ];
            $privatManfaat = ['home2_private_b1','home2_private_b2','home2_private_b3'];
            $classManfaat  = ['home2_class_b1','home2_class_b2','home2_class_b3'];
        @endphp

        <div class="head" data-home-reveal-item>
            <p class="gh-kicker">{{ __('home_prog_kicker') }}</p>
            <h2 class="mt-3 text-3xl md:text-4xl">{{ __('home_prog_heading') }}</h2>
            <p class="mx-auto mt-3 max-w-2xl text-[color:var(--gh-muted)]">{{ __('home2_program_sub') }}</p>
        </div>

        <div class="grid2">
            {{-- ===== Les Privat: logo → 3 paket → manfaat ===== --}}
            <article class="pcard" data-home-reveal-item>
                <img class="logo" style="height:3.36rem" src="{{ asset('storage/images/program-privat-tight.webp') }}?v=2" width="296" height="162" alt="{{ __('program_privat_label') }}" loading="lazy" decoding="async">
                <span class="freetrial">{{ __('home_privat_free') }}</span>
                <div class="tiers">
                    @foreach ($privatPackages as $package)
                        <div class="tier" style="--accent:{{ $package['accent'] }}">
                            <div class="tier-top">
                                <span class="tier-name">{{ $package['name'] }}</span>
                                <span class="tier-price">{{ $package['price'] }}<small>{{ __('pg_per_bulan') }}</small></span>
                            </div>
                            <div class="tier-level">{{ $package['meta'] }}</div>
                            <div class="tier-tags">
                                @foreach ($package['outcomes'] as $outcome)<span>{{ $outcome }}</span>@endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="manfaat">
                    <h4>{{ __('home_manfaat_label') }}</h4>
                    <ul>@foreach ($privatManfaat as $m)<li>{{ __($m) }}</li>@endforeach</ul>
                </div>
                <a class="gh-btn-blue cta px-6 py-3 text-sm" href="{{ gh_url('/daftar') }}?program=privat">{{ __('book_trial') }}</a>
            </article>

            {{-- ===== Les Classroom: logo → harga → manfaat ===== --}}
            <article class="pcard green" data-home-reveal-item style="--gh-delay:90ms">
                <img class="logo" style="height:3.264rem" src="{{ asset('storage/images/program-classroom-tight.webp') }}?v=2" width="409" height="162" alt="{{ __('program_classroom_label') }}" loading="lazy" decoding="async">
                <div class="classprice">
                    <span class="amt">{{ __('home_class_price_amount') }}</span>
                    <span class="unit">{{ __('home_class_price_unit') }}</span>
                </div>
                <div class="manfaat">
                    <h4>{{ __('home_manfaat_label') }}</h4>
                    <ul>@foreach ($classManfaat as $m)<li>{{ __($m) }}</li>@endforeach</ul>
                </div>
                <a class="gh-home-location-link" href="#lokasi-kelas">{{ __('home2_view_location') }} →</a>
                <a class="gh-btn-green cta px-6 py-3 text-sm" href="{{ gh_url('/daftar') }}?program=classroom">{{ __('book_trial') }}</a>
            </article>
        </div>
    </section>

    <section class="gh-home-block gh-home-learning" aria-labelledby="home-learning-title" data-home-reveal>
        <div class="gh-home-learning-layout">
            <div class="gh-home-app-preview" data-home-reveal-item>
                <img src="{{ asset('grovehill/allinone-app.webp') }}" width="1080" height="1350" loading="lazy" decoding="async" alt="{{ __('alt_aplikasi') }}">
                <p>{{ __('home2_app_caption') }}</p>
            </div>
            <div data-home-reveal-item>
                <p class="gh-kicker">{{ __('home2_learning_kicker') }}</p>
                <h2 id="home-learning-title">{{ __('home2_learning_title') }}</h2>
                <p class="gh-home-section-description">{{ __('home2_learning_sub') }}</p>
                <ol class="gh-home-learning-steps">
                    @foreach(['learn','practice','progress'] as $step)
                        <li><span aria-hidden="true">{{ $loop->iteration }}</span><div><h3>{{ __('home2_'.$step.'_title') }}</h3><p>{{ __('home2_'.$step.'_desc') }}</p></div></li>
                    @endforeach
                </ol>
                <a class="gh-home-text-link" href="{{ route('class-1b.daily-activities') }}">Class 1B — Interactive English Slides →</a>
            </div>
        </div>
        <div class="gh-home-lms-video" data-home-reveal-item>
            <h3>{{ app()->getLocale() === 'en' ? 'Meet the Grovehill LMS' : 'Kenalan dengan LMS Grovehill' }}</h3>
            <p>{{ app()->getLocale() === 'en' ? 'A quick tour of learning on your phone or laptop.' : 'Lihat cara belajar lewat HP atau laptop dalam tur singkat ini.' }}</p>
            <div class="gh-home-lms-video-frame">
                <video controls playsinline preload="none" poster="{{ asset('grovehill/library-videos/kenalan-lms-poster.png') }}" aria-label="{{ app()->getLocale() === 'en' ? 'Grovehill LMS introduction video (Indonesian)' : 'Video pengenalan LMS Grovehill' }}">
                    <source src="{{ asset('grovehill/library-videos/grovehill-kenalan-lms-1menit.mp4') }}" type="video/mp4">
                    <a href="{{ asset('grovehill/library-videos/grovehill-kenalan-lms-1menit.mp4') }}">{{ app()->getLocale() === 'en' ? 'Watch video' : 'Tonton video' }}</a>
                </video>
            </div>
        </div>
    </section>

    {{-- Publikasi poster: deret poster yang bisa digeser kiri-kanan; ketuk untuk lihat besar.
         Data dari tabel report_card_app_homeposter, diatur di panel Django → "Poster beranda"
         (tambah, urutkan, sembunyikan). Tabel kosong / belum ada → bagian ini tidak tampil. --}}
    @php($posters = rescue(fn () => \Illuminate\Support\Facades\DB::table('report_card_app_homeposter')->where('is_active', 1)->orderBy('sort_order')->orderBy('id')->get(), collect(), false))
    @if ($posters->isNotEmpty())
    <section id="publikasi" class="gh-home-block gh-home-poster" aria-labelledby="home-poster-title" data-home-reveal>
        <div class="gh-home-section-head" data-home-reveal-item>
            <p class="gh-kicker">{{ __('home2_poster_kicker') }}</p>
            <h2 id="home-poster-title">{{ __('home2_poster_title') }}</h2>
            <p class="gh-home-section-description">{{ __('home2_poster_sub') }}</p>
        </div>
        <div class="gh-poster-wrap" data-home-reveal-item>
            <button type="button" class="gh-poster-nav gh-poster-prev" aria-label="{{ __('home2_poster_prev') }}" data-poster-geser="-1" disabled><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg></button>
            <ul class="gh-poster-row" data-poster-row>
                @foreach ($posters as $p)
                    @php($judul = (app()->getLocale() === 'en' && filled($p->title_en)) ? $p->title_en : $p->title)
                    <li>
                        <button type="button" class="gh-poster-card" data-poster-full="{{ $p->image_url }}" aria-label="{{ __('home2_poster_open', ['judul' => $judul]) }}">
                            <img src="{{ $p->thumb_url }}" width="{{ $p->thumb_width ?: 636 }}" height="{{ $p->thumb_height ?: 900 }}" alt="{{ $judul }}" loading="lazy" decoding="async">
                            <span>{{ $judul }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="gh-poster-nav gh-poster-next" aria-label="{{ __('home2_poster_next') }}" data-poster-geser="1"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg></button>
        </div>
    </section>
    <dialog class="gh-poster-lb" data-poster-lb aria-label="{{ __('home2_poster_title') }}">
        <div class="gh-poster-lb-in">
            <button type="button" class="gh-poster-lb-x" data-poster-tutup aria-label="{{ __('home2_poster_close') }}"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg></button>
            <button type="button" class="gh-poster-lb-nav gh-poster-lb-prev" data-poster-lompat="-1" aria-label="{{ __('home2_poster_prev') }}"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg></button>
            <figure><img data-poster-img src="" alt=""><figcaption data-poster-cap></figcaption></figure>
            <button type="button" class="gh-poster-lb-nav gh-poster-lb-next" data-poster-lompat="1" aria-label="{{ __('home2_poster_next') }}"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg></button>
        </div>
    </dialog>
    @endif
<style>
.gh-poster-wrap{position:relative}
.gh-poster-row{display:flex;gap:18px;list-style:none;margin:0;padding:8px 4px 20px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-padding:0 4px;scrollbar-width:thin;-webkit-overflow-scrolling:touch}
.gh-poster-row>li{flex:none;scroll-snap-align:start}
.gh-poster-card{display:inline-flex;flex-direction:column;padding:0;border:0;background:none;font:inherit;color:var(--gh-ink);text-align:left;cursor:zoom-in}
.gh-poster-card img{display:block;height:340px;width:auto;border-radius:14px;border:1px solid var(--gh-line);background:#fff;box-shadow:0 10px 24px rgba(20,42,66,.10);transition:transform .25s ease,box-shadow .25s ease}
.gh-poster-card:hover img{transform:translateY(-4px);box-shadow:0 16px 32px rgba(20,42,66,.16)}
.gh-poster-card:focus-visible{outline:none}.gh-poster-card:focus-visible img{outline:3px solid var(--gh-blue);outline-offset:3px}
.gh-poster-card span{display:block;width:0;min-width:100%;margin-top:12px;font-size:14px;line-height:1.45;font-weight:700}
.gh-poster-nav{display:none}
@media(min-width:768px){
 .gh-poster-row{gap:24px}.gh-poster-card img{height:420px}
 .gh-poster-nav{display:flex;align-items:center;justify-content:center;position:absolute;top:190px;z-index:2;width:46px;height:46px;border-radius:50%;border:1px solid var(--gh-line);background:#fff;color:var(--gh-ink);box-shadow:0 8px 20px rgba(20,42,66,.14);cursor:pointer;transition:opacity .2s}
 .gh-poster-prev{left:-18px}.gh-poster-next{right:-18px}
 .gh-poster-nav:disabled{opacity:0;pointer-events:none}
 .gh-poster-nav:focus-visible{outline:2px solid var(--gh-blue);outline-offset:3px}
}
.gh-poster-lb{padding:0;border:0;margin:0;width:100vw;height:100vh;height:100dvh;max-width:none;max-height:none;background:transparent}
.gh-poster-lb::backdrop{background:rgba(9,19,31,.88)}
.gh-poster-lb-in{position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:center;padding:56px 16px 20px;box-sizing:border-box}
.gh-poster-lb figure{margin:0;display:flex;flex-direction:column;align-items:center;max-width:100%;max-height:100%}
.gh-poster-lb img{display:block;max-width:100%;max-height:calc(100dvh - 120px);width:auto;height:auto;border-radius:10px;background:#fff}
.gh-poster-lb figcaption{margin-top:12px;color:#fff;font-size:14px;font-weight:700;text-align:center}
.gh-poster-lb-x,.gh-poster-lb-nav{position:absolute;display:flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:50%;border:0;background:rgba(255,255,255,.14);color:#fff;cursor:pointer}
.gh-poster-lb-x:hover,.gh-poster-lb-nav:hover{background:rgba(255,255,255,.26)}
.gh-poster-lb-x{top:8px;right:12px}
.gh-poster-lb-nav{top:50%;margin-top:-23px}.gh-poster-lb-prev{left:12px}.gh-poster-lb-next{right:12px}
@media(max-width:767px){.gh-poster-lb-nav{top:auto;bottom:14px;margin-top:0}.gh-poster-lb-in{padding-bottom:72px}.gh-poster-lb img{max-height:calc(100dvh - 160px)}}
</style>
<script>
(function () {
    var row = document.querySelector('[data-poster-row]'), lb = document.querySelector('[data-poster-lb]');
    if (!row || !lb) return;
    var kartu = Array.prototype.slice.call(row.querySelectorAll('.gh-poster-card')), sekarang = 0;
    var prev = document.querySelector('.gh-poster-prev'), next = document.querySelector('.gh-poster-next');
    function cekPanah() {
        prev.disabled = row.scrollLeft < 8;
        next.disabled = row.scrollLeft + row.clientWidth > row.scrollWidth - 8;
    }
    document.querySelectorAll('[data-poster-geser]').forEach(function (b) {
        b.addEventListener('click', function () { row.scrollBy({ left: +b.dataset.posterGeser * row.clientWidth * 0.8, behavior: 'smooth' }); });
    });
    row.addEventListener('scroll', cekPanah, { passive: true }); window.addEventListener('resize', cekPanah); cekPanah();

    var img = lb.querySelector('[data-poster-img]'), cap = lb.querySelector('[data-poster-cap]');
    function tampil(i) {
        sekarang = (i + kartu.length) % kartu.length;
        var k = kartu[sekarang], t = k.querySelector('img').alt;
        var kecil = k.querySelector('img'), penuh = k.dataset.posterFull, pra = new Image();
        img.src = kecil.currentSrc || kecil.src; img.alt = t;
        pra.onload = function () { if (kartu[sekarang] === k) img.src = penuh; }; pra.src = penuh; cap.textContent = t + ' · ' + (sekarang + 1) + '/' + kartu.length;
    }
    kartu.forEach(function (k, i) {
        k.addEventListener('click', function () { tampil(i); if (lb.showModal) lb.showModal(); else window.open(k.dataset.posterFull, '_blank'); });
    });
    lb.querySelectorAll('[data-poster-lompat]').forEach(function (b) {
        b.addEventListener('click', function (e) { e.stopPropagation(); tampil(sekarang + +b.dataset.posterLompat); });
    });
    lb.querySelector('[data-poster-tutup]').addEventListener('click', function () { lb.close(); });
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('gh-poster-lb-in')) lb.close(); });
    lb.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') tampil(sekarang - 1);
        if (e.key === 'ArrowRight') tampil(sekarang + 1);
    });
    lb.addEventListener('close', function () { kartu[sekarang].focus({ preventScroll: true }); });
})();
</script>

    <section class="gh-home-block gh-home-instructors" aria-labelledby="home-instructors-title" data-home-reveal>
        <div class="gh-home-section-head" data-home-reveal-item>
            <p class="gh-kicker">{{ __('team_kicker') }}</p>
            <h2 id="home-instructors-title">{{ __('home2_instructors_title') }}</h2>
            <p class="gh-home-section-description">{{ __('home2_instructors_sub') }}</p>
        </div>
        <ul class="gh-home-instructor-points" data-home-reveal-item>
            @foreach(['team_c6','team_c4','team_c5'] as $credential)
                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4 10-10"/></svg>{{ __($credential) }}</li>
            @endforeach
        </ul>
        <a class="gh-home-text-link" href="{{ gh_url('/tentang') }}">{{ __('home2_instructors_link') }} →</a>
    </section>

    @include('gallery.home-preview')

    <section id="lokasi-kelas" class="gh-home-block gh-home-location" aria-labelledby="home-location-title" data-home-reveal>
        <div class="gh-home-section-head" data-home-reveal-item>
            <p class="gh-kicker">{{ __('home2_location_kicker') }}</p>
            <h2 id="home-location-title">{{ __('home_class_map_label') }}</h2>
            <p class="gh-home-section-description">{{ __('home_class_map_note') }}</p>
        </div>
        <div class="gh-home-map-container" data-home-reveal-item>
            <iframe class="gh-home-map" src="https://maps.google.com/maps?q=0.000000,0.000000&z=16&hl={{ app()->getLocale() }}&output=embed" title="{{ __('alt_peta_classroom') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <div class="gh-home-map-address"><address>{{ __('home_class_location') }}</address><a class="gh-home-map-directions" href="https://maps.google.com/" target="_blank" rel="noopener">{{ __('home2_directions') }} <span aria-hidden="true">↗</span></a></div>
        </div>
    </section>

    <section class="gh-home-block gh-home-faq" aria-labelledby="home-faq-title" data-home-reveal>
        <div class="gh-home-section-head" data-home-reveal-item>
            <p class="gh-kicker">{{ __('home2_faq_kicker') }}</p>
            <h2 id="home-faq-title">{{ __('home2_faq_title') }}</h2>
        </div>
        <div class="gh-home-faq-list" data-home-reveal-item>
            @foreach(['program','sessions','trial','progress'] as $question)
                <details><summary>{{ __('home2_faq_'.$question.'_q') }}</summary><p>{{ __('home2_faq_'.$question.'_a') }}</p></details>
            @endforeach
        </div>
        <a class="gh-home-text-link" href="{{ gh_url('/faq') }}">{{ __('home2_faq_link') }} →</a>
    </section>

    <section class="gh-home-block gh-home-signup" aria-labelledby="home-signup-title" data-home-reveal>
        <div data-home-reveal-item>
            <h2 id="home-signup-title">{{ __('home2_signup_title') }}</h2>
            <p class="gh-home-section-description">{{ __('home2_signup_sub') }}</p>
            <a class="gh-btn-green" href="{{ gh_url('/daftar') }}">{{ __('book_trial') }}</a>
        </div>
    </section>
    </div>

<style>
    /* Video hero: transparan sampai benar-benar berjalan, lalu memudar masuk.
       Selama itu gambar di bawahnya yang terlihat. */
    .gh-home-hero-video{opacity:0;transition:opacity .8s ease;pointer-events:none}
    .gh-home-hero-video.is-ready{opacity:1}
    @media (max-width:1023px), (prefers-reduced-motion: reduce){
        .gh-home-hero-video{display:none}
    }
    /* Navy hero at every size; keep the white home logo and copy readable. */
    .gh-home-hero{background:#0b1f3a;color:#fff;--gh-hero-judul:#fff}
    .gh-home-hero .gh-home-intro-2{color:#fff!important}
    .gh-home-hero .gh-home-intro-3 a{color:#fff}
    .gh-home-hero .gh-home-intro-3 a.gh-pill{color:#fff;border-color:rgba(255,255,255,.45);background:rgba(255,255,255,.08)}
    .gh-home-hero .gh-home-intro-3 a.gh-pill:hover{color:#fff;background:rgba(255,255,255,.16)}
    .gh-home-public-header .gh-blog-search-toggle,
    .gh-home-public-header .gh-blog-mobile-menu summary,
    .gh-home-public-header .gh-public-lang{background:transparent;border-color:rgba(255,255,255,.35);color:#fff}
    /* Phones/tablets use the navy background without downloading hero media. */
    @media (max-width: 1023px){
        .gh-home-hero-image,.gh-home-hero-shade{display:none}
        .gh-home-hero h1{filter:none}
    }
    .gh-hero-art{display:none;position:absolute;inset:0;overflow:hidden;pointer-events:none}
    .gh-art-bola{position:absolute;border-radius:50%;will-change:transform}
    .gh-art-hijau{width:115vw;height:115vw;left:35%;top:-30%;background:radial-gradient(circle,rgba(56,101,158,.16) 0%,rgba(56,101,158,0) 62%);animation:gh-art-hanyut1 22s ease-in-out infinite alternate}
    .gh-art-biru{width:105vw;height:105vw;left:-45%;top:30%;background:radial-gradient(circle,rgba(42,94,154,.18) 0%,rgba(42,94,154,0) 62%);animation:gh-art-hanyut2 26s ease-in-out infinite alternate}
    .gh-art-kuning{width:85vw;height:85vw;left:45%;top:58%;background:radial-gradient(circle,rgba(68,101,155,.12) 0%,rgba(68,101,155,0) 62%);animation:gh-art-hanyut3 19s ease-in-out infinite alternate}
    @keyframes gh-art-hanyut1{from{transform:translate(0,0) scale(1)}to{transform:translate(-18vw,12vh) scale(1.15)}}
    @keyframes gh-art-hanyut2{from{transform:translate(0,0) scale(1.05)}to{transform:translate(22vw,-10vh) scale(.92)}}
    @keyframes gh-art-hanyut3{from{transform:translate(0,0) scale(.92)}to{transform:translate(-24vw,-16vh) scale(1.12)}}
    @media (prefers-reduced-motion: reduce){
        .gh-art-bola{animation:none}
    }
    /* Harus SETELAH aturan dasar .gh-hero-art di atas, kalau tidak display:none yang menang. */
    @media (max-width: 1023px){ .gh-hero-art{display:block} }
</style>
<script>
(function(){
    var v = document.getElementById('gh-hero-video');
    if (!v || !v.dataset.src) return;
    var mobile = window.matchMedia('(max-width: 1023px)');
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var connection = navigator.connection;
    var loaded = false, started = false, pending = null, cycle = 0;
    var limit = 0, seeking = false;
    var MIN_BUFFER = 30, MARGIN = 0.5;

    function allowed(){
        return !mobile.matches && !reduced.matches && !(connection &&
            (connection.saveData || /^(slow-2g|2g|3g)$/.test(connection.effectiveType || '')));
    }
    function cancelPending(){
        if (pending === null) return;
        if ('cancelIdleCallback' in window) window.cancelIdleCallback(pending);
        else window.clearTimeout(pending);
        pending = null;
    }
    function stop(){
        cancelPending();
        cycle++;
        started = false;
        loaded = false;
        limit = 0;
        seeking = false;
        v.classList.remove('is-ready');
        v.pause();
        v.preload = 'none';
        if (v.hasAttribute('src')) {
            v.removeAttribute('src');
            v.load(); // Release the desktop source and cancel its download.
        }
    }
    function updateLimit(){
        var buffered = 0;
        try {
            for (var i = 0; i < v.buffered.length; i++) {
                if (v.buffered.start(i) <= 0.5) { buffered = v.buffered.end(i); break; }
            }
        } catch (e) {}
        var duration = isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
        limit = Math.max(limit, duration && buffered >= duration - MARGIN
            ? duration : Math.max(0, buffered - MARGIN));
    }
    function play(){
        if (!allowed() || !loaded || started) return;
        started = true;
        var generation = cycle;
        var promise = v.play();
        if (promise && promise.catch) promise.catch(function(){
            if (generation !== cycle) return;
            started = false;
            v.classList.remove('is-ready');
        });
    }
    function start(){
        pending = null;
        if (!allowed() || loaded) return;
        loaded = true;
        cycle++;
        v.muted = true;
        v.preload = 'auto';
        v.src = v.dataset.src;
        v.load();
    }
    function sync(){
        if (!allowed()) { stop(); return; }
        if (document.readyState !== 'complete' || loaded || pending !== null) return;
        pending = 'requestIdleCallback' in window
            ? window.requestIdleCallback(start, {timeout:4000})
            : window.setTimeout(start, 2500);
    }
    // Install playback handlers once, even after repeated changes in viewport size.
    v.addEventListener('progress', function(){
        if (!allowed() || !loaded) return;
        updateLimit();
        if (limit >= MIN_BUFFER) play();
    });
    v.addEventListener('canplaythrough', function(){
        if (!allowed() || !loaded) return;
        updateLimit();
        play();
    });
    v.addEventListener('timeupdate', function(){
        if (!allowed() || !loaded || !limit || seeking) return;
        if (v.currentTime >= limit - 0.15) {
            seeking = true;
            updateLimit();
            try { v.currentTime = 0; } catch (e) {}
        }
    });
    v.addEventListener('seeked', function(){ seeking = false; });
    v.addEventListener('playing', function(){
        if (allowed() && loaded) v.classList.add('is-ready');
        else stop();
    });
    ['waiting','stalled','error'].forEach(function(event){
        v.addEventListener(event, function(){ v.classList.remove('is-ready'); });
    });
    [mobile, reduced].forEach(function(query){
        if (query.addEventListener) query.addEventListener('change', sync);
        else query.addListener(sync);
    });
    if (connection && connection.addEventListener) connection.addEventListener('change', sync);
    window.addEventListener('load', sync, {once:true});
    sync();
})();
</script>
<style>

/* Keep the opening copy below the absolute header, including short screens. */
.gh-home-hero-frame{min-height:100svh}
.gh-home-hero-content{min-height:100svh;padding-top:120px;padding-bottom:56px;box-sizing:border-box}
.gh-home-hero .gh-home-hero-title{font-size:clamp(30px,3.4vw,48px);line-height:1.18;letter-spacing:-.025em;margin:0;overflow-wrap:break-word}
.gh-home-hero .gh-home-intro-2{font-size:16px;line-height:1.75;margin-top:20px}
.gh-home-hero .gh-home-intro-3{margin-top:24px}
@media(max-width:639px){.gh-home-hero-content{padding-top:112px;padding-bottom:40px}.gh-home-hero .gh-home-intro-3 a{font-size:14px;padding:12px 20px}}

.gh-home-hero-kicker{font-size:12px;line-height:1.6;font-weight:700;margin-bottom:14px}.gh-progsec,.gh-home-block{scroll-margin-top:96px}.gh-home-block{max-width:80rem;margin:0 auto;padding:64px 16px;color:var(--gh-ink)}.gh-home-block h2{font-size:clamp(26px,3vw,36px);line-height:1.25;margin:12px 0 0}.gh-home-section-description{font-size:15px;line-height:1.75;color:var(--gh-muted);margin:14px 0 0;max-width:680px}.gh-home-section-head{text-align:center;max-width:680px;margin:0 auto 28px}.gh-home-section-head .gh-home-section-description{margin-left:auto;margin-right:auto}.gh-home-learning-layout{display:grid;grid-template-columns:minmax(0,1fr);align-items:center;gap:32px}.gh-home-app-preview{text-align:center;background:transparent;padding:0;min-width:0}.gh-home-app-preview img{display:block;width:100%;max-width:260px;height:auto;margin:0 auto}.gh-home-app-preview p{font-size:11px;color:var(--gh-muted);margin:12px 0 0}.gh-home-learning-steps{list-style:none;padding:0;margin:26px 0 0}.gh-home-learning-steps li{display:flex;align-items:flex-start;gap:14px;padding:18px 0;border-bottom:1px solid var(--gh-line)}.gh-home-learning-steps li:last-child{border-bottom:0}.gh-home-learning-steps li>span{width:30px;height:30px;display:flex;align-items:center;justify-content:center;flex:none;border-radius:50%;background:var(--gh-mint);color:var(--gh-green-dark);font-size:13px;font-weight:700}.gh-home-learning-steps h3{margin:2px 0 5px;font-size:17px;line-height:1.4}.gh-home-learning-steps p{margin:0;font-size:14px;line-height:1.75;color:var(--gh-body)}.gh-home-instructor-points{display:grid;grid-template-columns:minmax(0,1fr);list-style:none;margin:28px auto 24px;padding:0;max-width:960px}.gh-home-instructor-points li{display:flex;align-items:center;gap:10px;padding:16px 0;font-size:15px;font-weight:600;border-bottom:1px solid var(--gh-line)}.gh-home-instructor-points svg{color:var(--gh-green-dark);flex:none}.gh-home-text-link{display:table;margin:22px auto 0;color:var(--gh-green-dark);font-size:14px;font-weight:700;text-decoration:none}.gh-home-text-link:hover{text-decoration:underline}.gh-home-location-link{font-size:13px;color:var(--gh-green-dark);font-weight:600;margin:-4px 0 20px;align-self:flex-start;text-decoration:none}.gh-home-map-container{width:100%;border:1px solid var(--gh-line);border-radius:20px;overflow:hidden;background:#f4f8f5}.gh-home-map{width:100%;height:320px;display:block;border:0}.gh-home-map-address{display:flex;flex-direction:column;gap:16px;padding:20px}.gh-home-map-address address{font-style:normal;font-size:14px;line-height:1.7;max-width:680px}.gh-home-map-directions{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 16px;border:1px solid var(--gh-line);border-radius:9px;background:#fff;color:var(--gh-ink);font-size:13px;font-weight:700;text-decoration:none;flex:none}.gh-home-faq{max-width:60rem}.gh-home-faq-list details{border-bottom:1px solid var(--gh-line)}.gh-home-faq-list summary{list-style:none;cursor:pointer;padding:20px 0;display:flex;align-items:center;justify-content:space-between;gap:16px;font-size:15px;line-height:1.55;font-weight:700}.gh-home-faq-list summary::-webkit-details-marker{display:none}.gh-home-faq-list summary::after{content:"+";font-size:23px;font-weight:400;color:var(--gh-green-dark);flex:none}.gh-home-faq-list details[open]>summary::after{content:"−"}.gh-home-faq-list details>p{margin:0;padding:0 28px 20px 0;font-size:14px;line-height:1.8;color:var(--gh-body)}.gh-home-signup{text-align:center;padding-top:40px;padding-bottom:80px}.gh-home-signup>div{background:#eff8ec;border-radius:20px;padding:36px 24px}.gh-home-signup h2{margin-top:0}.gh-home-signup p{margin:14px auto 24px}.gh-home-signup .gh-btn-green{display:inline-flex;align-items:center;justify-content:center;padding:14px 24px;font-size:15px}.gh-home-faq-list summary:focus-visible,.gh-home-text-link:focus-visible,.gh-home-location-link:focus-visible,.gh-home-map-directions:focus-visible{outline:2px solid var(--gh-blue);outline-offset:4px}
@media(max-width:899px){.gh-home-app-preview{order:2}.gh-home-learning-layout>div:last-child{order:1}}
.gh-progsec .pcard.green .manfaat{border-top:0;padding-top:0}
@media(min-width:640px){.gh-home-block{padding-left:24px;padding-right:24px}.gh-home-map-address{padding:24px;flex-direction:row;align-items:center;justify-content:space-between;gap:24px}.gh-home-map{height:420px}.gh-home-instructor-points{grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}.gh-home-instructor-points li{justify-content:center;font-size:14px}}
@media(min-width:900px){.gh-home-learning-layout{grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:64px}.gh-home-app-preview{padding:32px}.gh-home-app-preview img{max-width:290px}}
@media(min-width:1024px){.gh-home-block{padding-left:32px;padding-right:32px}.gh-home-map{height:460px}}


/* Shared spacing for landing content, header and footer. */
.gh-home .gh-progsec,.gh-home .gh-home-block,.gh-home .gh-home-hero-content,.home-shell .gh-home-public-header>nav,.home-shell>footer>div.grid{width:calc(100% - 32px);max-width:none;margin-left:auto;margin-right:auto;padding-left:0;padding-right:0;box-sizing:border-box}
.gh-home .gh-home-hero-content>div{min-width:0;max-width:100%}
.gh-home .gh-progsec .logo{max-width:100%}
.gh-home .gh-progsec .tier-top{flex-wrap:wrap}
.gh-home .gh-progsec .tier-name{overflow-wrap:break-word}
.gh-home .gh-progsec .cta{max-width:100%;white-space:normal}
.gh-home .gh-home-learning-layout>div{min-width:0}
@media(min-width:768px){
 .gh-home .gh-progsec,.gh-home .gh-home-block,.gh-home .gh-home-hero-content,.home-shell .gh-home-public-header>nav,.home-shell>footer>div.grid{width:88%}
}
</style>
<style>
.gh-home-lms-video{margin:40px auto 0;width:100%;max-width:1080px;min-width:0;text-align:center}.gh-home-lms-video h3{margin:0;font-size:clamp(22px,3vw,30px);line-height:1.3;color:var(--gh-ink)}.gh-home-lms-video>p{margin:10px 0 22px;font-size:14px;line-height:1.7;color:var(--gh-muted)}.gh-home-lms-video-frame{width:100%;max-width:100%;aspect-ratio:16/9;overflow:hidden;border:1px solid var(--gh-line);border-radius:20px;background:#142a42}.gh-home-lms-video-frame video{display:block;width:100%;height:100%;object-fit:contain}@media(max-width:767px){.gh-home-lms-video{margin-top:28px}.gh-home-lms-video-frame{border-radius:14px}.gh-home-lms-video>p{font-size:13px;margin-bottom:16px}}
</style>
</x-layouts.app>
