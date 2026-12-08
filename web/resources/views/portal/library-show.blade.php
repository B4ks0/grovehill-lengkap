<x-layouts.app title="{{ $item->title }} - Grovehill LMS">
    <style>
        .gh-reading { max-width: 42rem; margin-inline: auto; }
        .gh-reading .gh-back { display:inline-flex; align-items:center; gap:.25rem;
            font-size:.75rem; font-weight:800; color:var(--gh-green-dark); }
        .gh-reading .gh-head { margin-top:0; padding-bottom:1.25rem; border-bottom:1px solid var(--gh-line); }
        .gh-reading .gh-head h1 { margin-top:.85rem; font-size:1.6rem; line-height:1.25;
            font-weight:900; color:var(--gh-ink); letter-spacing:-.01em; }
        .gh-reading .gh-meta { margin-top:.6rem; font-size:.7rem; font-weight:800;
            text-transform:uppercase; letter-spacing:.05em; color:var(--gh-muted); }
        .gh-article { overflow-wrap:anywhere; margin-top:1.5rem; font-size:15.5px; line-height:1.8; color:var(--gh-body); }
        .gh-article > :first-child { margin-top:0; }
        .gh-article h2 { margin-top:2.1rem; font-size:1.28rem; line-height:1.3; font-weight:900;
            color:var(--gh-ink); letter-spacing:-.01em; }
        .gh-article h3 { margin-top:1.7rem; font-size:.72rem; font-weight:800; text-transform:uppercase;
            letter-spacing:.09em; color:var(--gh-green-dark); }
        .gh-article p { margin-top:.9rem; }
        .gh-article ul { margin-top:.9rem; padding-left:1.25rem; list-style:disc; }
        .gh-article li { margin-top:.4rem; padding-left:.15rem; }
        .gh-article li::marker { color:var(--gh-green); }
        .gh-article .gh-quote { margin-top:1.3rem; padding:1rem 1.15rem; border-left:4px solid var(--gh-green);
            background:var(--gh-cream); border-radius:0 .85rem .85rem 0; color:var(--gh-ink); }
        .gh-article .gh-quote p { margin-top:0; font-style:italic; }
        .gh-article .gh-quote .gh-src { margin-top:.55rem; font-size:.78rem; font-weight:800; font-style:normal; color:var(--gh-muted); }
        .gh-article .gh-ref { font-style:italic; font-weight:600; }
        /* Tautan sisipan ke materi terkait di dalam paragraf. */
        .gh-article .gh-tautan { color:var(--gh-green-dark); font-weight:800;
            text-decoration:underline; text-underline-offset:2px; }
        .gh-article .gh-tautan:active { opacity:.7; }
        /* Tombol kembali MELAYANG — muncul hanya kalau murid mampir lewat tautan sisipan.
           Duduk di atas bottom nav (68px + safe area), di bawah lapisan drawer (z-40/50). */
        .gh-balik { position:fixed; right:16px;
            bottom:calc(68px + env(safe-area-inset-bottom, 0px) + 82px); z-index:35;
            width:56px; height:56px; border-radius:999px;
            display:inline-flex; align-items:center; justify-content:center;
            background:var(--gh-green-dark); color:#fff; text-decoration:none;
            box-shadow:0 10px 24px rgba(0,0,0,.22); transition:transform .12s ease; }
        .gh-balik:active { transform:scale(.94); }
        .gh-balik svg { width:24px; height:24px; }
        @media (prefers-reduced-motion: reduce) { .gh-balik { transition:none; } }
        /* Tombol CETAK — selalu ada, jadi ia yang jadi jangkar paling bawah.
           Tombol kembali menumpuk di atasnya hanya kalau ada riwayat mampir. */
        .gh-cetak { position:fixed; right:16px;
            bottom:calc(68px + env(safe-area-inset-bottom, 0px) + 14px); z-index:35;
            width:56px; height:56px; border-radius:999px; border:0; cursor:pointer;
            display:inline-flex; align-items:center; justify-content:center;
            background:var(--gh-ink); color:#fff;
            box-shadow:0 10px 24px rgba(0,0,0,.22); transition:transform .12s ease; }
        .gh-cetak:active { transform:scale(.94); }
        .gh-cetak svg { width:24px; height:24px; }
        @media (prefers-reduced-motion: reduce) { .gh-cetak { transition:none; } }

        .gh-praktik{position:fixed;right:16px;bottom:calc(68px + env(safe-area-inset-bottom,0px) + 150px);z-index:35;width:56px;height:56px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--gh-paper,#fff);color:var(--gh-ink);border:1px solid var(--gh-line);box-shadow:0 10px 24px rgba(0,0,0,.22);text-decoration:none}.gh-praktik:active{transform:scale(.94)}.gh-praktik:focus-visible{outline:3px solid var(--gh-blue);outline-offset:3px}
        /* Reading controls slide away without moving the article layout. */
        body.gh-article-reader > header.gh-nav,
        body.gh-article-reader .gh-bottom-nav {
            transition:transform .24s cubic-bezier(.22,.61,.36,1), visibility 0s;
            will-change:transform;
        }
        body.gh-article-reader .gh-balik,
        body.gh-article-reader .gh-cetak,
        body.gh-article-reader .gh-praktik {
            transition:opacity .20s ease, transform .20s ease, visibility 0s;
        }
        body.gh-article-reader.gh-reading-down > header.gh-nav {
            transform:translateY(-100%);
            visibility:hidden;
            transition-delay:0s,.24s;
        }
        body.gh-article-reader.gh-reading-down .gh-bottom-nav {
            transform:translateY(100%);
            visibility:hidden;
            transition-delay:0s,.24s;
        }
        body.gh-article-reader.gh-reading-down .gh-balik,
        body.gh-article-reader.gh-reading-down .gh-cetak,
        body.gh-article-reader.gh-reading-down .gh-praktik {
            opacity:0;
            pointer-events:none;
            visibility:hidden;
            transition-delay:0s,0s,.20s;
        }
        @media (prefers-reduced-motion:reduce) {
            body.gh-article-reader > header.gh-nav,
            body.gh-article-reader .gh-bottom-nav,
            body.gh-article-reader .gh-balik,
            body.gh-article-reader .gh-cetak,
        body.gh-article-reader .gh-praktik {
                transition:none !important;
            }
        }

        /* Blok yang HANYA muncul di kertas, tidak pernah di layar. */
        .gh-kertas { display:none; }

        /* ==================== CETAK / SIMPAN PDF ====================
           Tidak memakai pustaka PDF di server. Dialog cetak bawaan peramban
           sudah punya "Simpan sebagai PDF", dan artikel panjang otomatis
           mengalir ke beberapa halaman DALAM SATU berkas. */
        @media print {
            @page { size: A4; margin: 15mm 14mm 16mm; }

            /* PERABOT LAYAR TIDAK IKUT TERCETAK.
               Aturan berbasis POSISI, bukan daftar nama: setiap elemen yang
               melayang (fixed/sticky) adalah kerangka aplikasi, bukan isi materi.
               Dengan begini perabot melayang yang ditambahkan nanti pun otomatis
               ikut tersembunyi. Ini memperbaiki laci "Menu Lainnya" dan header
               yang sempat ikut tercetak dan menimpa isi artikel. */
            [class~="fixed"], [class~="sticky"],
            [style*="position:fixed"], [style*="position: fixed"],
            .gh-nav, .gh-bottom-nav, .gh-nav-item, #gh-instant-loader,
            .gh-balik, .gh-cetak, .gh-praktik,
            .gh-back, .lib-crumb, .gh-navigasi-layar { display:none !important; }


            html, body { background:#fff !important; margin:0 !important; color:#000; }
            body.student-shell { padding-bottom:0 !important; }
            article { max-width:none !important; margin:0 !important; padding:0 !important; }
            .gh-reading { max-width:none !important; }

            .gh-kertas { display:block !important; }

            /* Kop surat, halaman pertama. */
            .gh-kop { border-bottom:2px solid #111; padding-bottom:7pt; margin-bottom:13pt; }
            .gh-kop .nama { font-size:15pt; font-weight:900; letter-spacing:-.01em; }
            .gh-kop .tagline { margin-top:1pt; font-size:8pt; font-weight:700;
                text-transform:uppercase; letter-spacing:.07em; }
            .gh-kop .alamat { margin-top:5pt; font-size:8pt; line-height:1.45; }

            /* Isi artikel. Warna dibuat hitam supaya hemat tinta & tetap terbaca. */
            .gh-reading .gh-head { border-bottom:1px solid #999; padding-bottom:8pt; }
            .gh-reading .gh-head h1 { font-size:17pt; margin-top:6pt; color:#000; }
            .gh-reading .gh-meta { color:#333; }
            .gh-article { margin-top:12pt; font-size:11.5pt; line-height:1.62; color:#000; }
            .gh-article h2 { font-size:13pt; color:#000; }
            .gh-article h3 { font-size:9.5pt; color:#333; }
            .gh-article .gh-quote { background:#f4f4f4 !important; border-left:3px solid #666;
                -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .gh-article .gh-think { background:#f7f7f7 !important;
                border:1px solid #bbb; color:#000;
                -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .gh-article .gh-think p { color:#000; }
            .gh-article li::marker { color:#000; }
            /* Tautan rujukan silang tidak bisa diklik di kertas — cukup tercetak tegas. */
            .gh-article .gh-tautan { color:#000; text-decoration:underline; font-weight:700; }

            /* Aturan pemenggalan halaman: jangan memotong di tempat yang merusak. */
            h1, h2, h3 { break-after:avoid-page; page-break-after:avoid; }
            li, .gh-quote, .gh-think, .gh-kop, .gh-kaki { break-inside:avoid; page-break-inside:avoid; }
            .gh-article p { orphans:3; widows:3; }

            /* Kaki surat, tercetak setelah isi berakhir. */
            .gh-kaki { margin-top:16pt; padding-top:7pt; border-top:1px solid #999;
                font-size:8pt; line-height:1.55; color:#222; }
            .gh-kaki .judul { font-weight:900; text-transform:uppercase; letter-spacing:.06em; font-size:7.5pt; }
            .gh-kaki .baris { margin-top:2pt; }
            .gh-kaki .hak { margin-top:6pt; font-style:italic; color:#444; }
        }
        .gh-article .gh-think { margin-top:1.3rem; padding:.95rem 1.1rem; background:var(--gh-yellow-bg);
            border:1px solid color-mix(in srgb, var(--gh-yellow-dark) 22%, transparent); border-radius:.9rem; }
        .gh-article .gh-think p { margin-top:0; font-size:.95rem; line-height:1.65; font-weight:700; color:var(--gh-yellow-dark); }
        .gh-media-frame { margin-top:1.5rem; position:relative; width:100%; padding-top:56.25%;
            border-radius:1rem; overflow:hidden; background:#000; }
        .gh-media-frame iframe { position:absolute; inset:0; width:100%; height:100%; border:0; }
        .gh-media-btn { margin-top:1.5rem; display:inline-flex; align-items:center; gap:.5rem;
            padding:.85rem 1.3rem; border-radius:999px; background:var(--gh-green); color:#fff;
            font-weight:900; font-size:.85rem; }
        .gh-desc { margin-top:1.3rem; font-size:15px; line-height:1.75; color:var(--gh-body); }
    .lib-crumb { display:flex; flex-wrap:wrap; align-items:center; gap:.3rem; font-size:.7rem; font-weight:800;
        text-transform:uppercase; letter-spacing:.02em; color:var(--gh-muted); }
    .lib-crumb a { color:var(--gh-green-dark); text-decoration:none; }
    .lib-crumb a:hover { text-decoration:underline; }
    .lib-crumb span.sep { color:var(--gh-line); }
    </style>

    @php
        /* Tombol kembali mengikuti jalur asal artikel: kalau topiknya diketahui,
           kembalinya ke halaman topik itu; kalau tidak, ke raknya; kalau raknya
           pun tidak ketemu, baru ke halaman depan Pustaka. */
        $kembali = route('portal.library');
        $kembaliLabel = 'Perpustakaan';
        $remah = null;

        if (! empty($jalur)) {
            $remah = $jalur;
            $kembali = route('portal.library.rack', [
                'jenis' => $jalur['jenis']['slug'],
                'rak'   => $jalur['rak']['slug'],
            ]);
            $kembaliLabel = $jalur['rak']['nama'];

            if (! empty($jalur['topik'])) {
                $kembali = route('portal.library.topic', [
                    'jenis' => $jalur['jenis']['slug'],
                    'rak'   => $jalur['rak']['slug'],
                    'topik' => $jalur['topik']['slug'],
                ]);
                $kembaliLabel = $jalur['topik']['nama'];
            }
        }

        $dariPencarian = null;
        $kataPencarian = request()->query('dari_pencarian');
        if (is_string($kataPencarian) && trim($kataPencarian) !== '' && mb_strlen($kataPencarian) <= 120) {
            $dariPencarian = [
                'url' => route('portal.library', ['q' => trim($kataPencarian), 'page' => max(1, min(100000, request()->integer('halaman_pencarian', 1)))]),
                'judul' => 'hasil pencarian',
            ];
            $kembali = $dariPencarian['url'];
            $kembaliLabel = $dariPencarian['judul'];
        }

        // Bahasa isi yang sedang dipilih murid. $blocks yang dikirim rute sengaja
        // DITIMPA di sini supaya logika bahasa terkumpul di satu tempat, dan
        // rute tidak perlu ikut diubah.
        $ghBhs = grovehill_bahasa_pustaka();
        $ghAda = $item->bahasaTersedia($ghBhs);
        $blocks = $item->blokBahasa($ghBhs);

        // Kop & kaki surat cetakan. Diambil dari config/grovehill_info.php supaya
        // alamat, telepon, dan email hanya ditulis di SATU tempat.
        $ghCetak = config('grovehill_info.cetak', []) + [
            'nama' => 'Grovehill & Co', 'tagline' => '', 'situs' => 'grovehill.co.id',
            'lokasi' => '', 'telepon' => '', 'email' => '', 'hak_cipta' => '',
        ];
    @endphp

    <article class="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-8">
        <div class="gh-reading">
            {{-- Kop surat: hanya tercetak di kertas / PDF, tidak pernah tampil di layar. --}}
            <div class="gh-kertas gh-kop">
                <div class="nama">{{ $ghCetak['nama'] }}</div>
                <div class="tagline">{{ $ghCetak['tagline'] }}</div>
                <div class="alamat">
                    {{ $ghCetak['lokasi'] }}<br>
                    {{ $ghCetak['telepon'] }} · {{ $ghCetak['email'] }} · {{ $ghCetak['situs'] }}
                </div>
            </div>

            <header class="gh-head">
                <div class="flex items-center gap-2">
                    {{-- Sampul artikel bila tersedia. --}}
                    @if ($item->cover_emoji)
                        <span class="flex h-11 w-11 items-center justify-center rounded-[14px] bg-[var(--gh-cream)] text-2xl">{{ $item->cover_emoji }}</span>
                    @endif
                </div>
                <h1>{{ $item->judulBahasa($ghBhs) }}</h1>
                <p class="gh-meta">
                    {{ $item->category }}
                    @if ($item->level) · {{ $item->level }}@endif
                    @if ($item->kind === 'artikel') · {{ $item->reading_minutes }} menit baca @endif
                </p>
                @if ($item->ringkasBahasa($ghBhs))
                    <p class="mt-3 text-sm leading-6 text-[color:var(--gh-body)]">{{ $item->ringkasBahasa($ghBhs) }}</p>
                @endif

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @unless ($ghAda)
                        <span class="lib-belum">{{ $ghBhs === 'en'
                            ? 'English version not available yet — showing the original'
                            : 'Versi Indonesia belum tersedia — menampilkan aslinya' }}</span>
                    @endunless
                </div>
            </header>

            @php
                $practiceGuide = $item->kind === 'artikel' ? \App\Models\LibraryGuide::where('library_item_id',$item->id)->where('status','published')->whereHas('steps')->first(['id']) : null;
            @endphp
            @if ($item->kind === 'artikel')
                <div class="gh-highlight-hint"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 3 6 6-9 9-6-6 9-9ZM6 12l-3 8 8-3M3 21h8"/></svg>Pilih teks untuk menyorot.</span><span id="gh-highlight-status" role="status" aria-live="polite"></span><button id="gh-highlight-retry" type="button" hidden>Coba lagi</button></div>
                <div class="gh-article" id="gh-highlight-article">
                    @php
                        // Sitasi [[lihat|N|teks]] TIDAK boleh dijadikan tautan di Pustaka:
                        // angka N adalah id materi pertemuan, BUKAN id artikel pustaka, jadi
                        // menautkannya akan menunjuk artikel yang keliru. Markup dibuang,
                        // teks rujukannya dipertahankan sebagai teks miring.
                        $ghIdIni = (int) $item->id;
                        $ghTeks = function ($s) use ($ghIdIni) {
                            $sitasi = '\[\[\s*lihat\s*\|\s*\d+\s*(?:\|\s*([^\]]*?))?\s*\]\]';
                            $span = function ($d) {
                                $d = trim($d);
                                return $d === '' ? '' : '<span class="gh-ref">'.$d.'</span>';
                            };
                            $t = e((string) $s);
                            // [[pustaka|N|teks]] — rujukan SILANG ke artikel Pustaka lain.
                            // Berbeda dari [[lihat|N|..]] warisan: N di sini benar-benar id
                            // artikel pustaka, jadi ia boleh jadi tautan. ?dari= dipakai tombol
                            // kembali melayang untuk membawa murid pulang ke artikel asal.
                            $t = preg_replace_callback(
                                '/\[\[\s*pustaka\s*\|\s*(\d+)\s*\|\s*([^\]]+?)\s*\]\]/u',
                                function ($m) use ($ghIdIni) {
                                    $tujuan = (int) $m[1];
                                    $teks = trim($m[2]);
                                    if ($tujuan <= 0 || $teks === '') {
                                        return $teks;
                                    }
                                    $url = route('portal.library.show', ['item' => $tujuan, 'dari' => $ghIdIni]);
                                    return '<a class="gh-tautan" data-gh-library-related href="'.e($url).'">'.$teks.'</a>';
                                },
                                $t
                            );
                            // Rujukan yang berdiri sendiri di antara dua kalimat diberi kurung
                            // "(lihat ...)" supaya tidak terbaca sebagai potongan yang menggantung.
                            $t = preg_replace_callback('/(^|[.!?:]\s+)'.$sitasi.'/u', function ($m) use ($span) {
                                $d = $span($m[2] ?? '');
                                return $m[1].($d === '' ? '' : '(lihat '.$d.')');
                            }, $t);
                            // Sisanya menyatu di dalam kalimat — cukup teks rujukannya saja.
                            return preg_replace_callback('/'.$sitasi.'/u', function ($m) use ($span) {
                                return $span($m[1] ?? '');
                            }, $t);
                        };
                    @endphp
                    @forelse ($blocks as $block)
                        @php($type = $block['type'] ?? 'paragraph')
                        @if ($type === 'heading')
                            <h2>{!! $ghTeks($block['text'] ?? '') !!}</h2>
                        @elseif ($type === 'subheading')
                            <h3>{!! $ghTeks($block['text'] ?? '') !!}</h3>
                        @elseif ($type === 'paragraph')
                            <p>{!! $ghTeks($block['text'] ?? '') !!}</p>
                        @elseif ($type === 'quote')
                            <blockquote class="gh-quote">
                                <p>{!! $ghTeks($block['text'] ?? '') !!}</p>
                                @if (! empty($block['source']))<div class="gh-src">— {!! $ghTeks($block['source']) !!}</div>@endif
                            </blockquote>
                        @elseif ($type === 'list')
                            <ul>@foreach (($block['items'] ?? []) as $li)<li>{!! $ghTeks($li) !!}</li>@endforeach</ul>
                        @elseif ($type === 'question')
                            <div class="gh-think"><p>💭 Pikirkan: <span style="font-weight:500;color:var(--gh-ink)">{!! $ghTeks($block['text'] ?? '') !!}</span></p></div>
                        @elseif ($type === 'image')
                            @if (! empty($block['url']))
                                @php($imgW = ['small' => '280px', 'medium' => '480px', 'large' => '760px', 'full' => '100%'][strtolower(trim($block['size'] ?? 'medium'))] ?? '480px')
                                @php($__w = strtolower(trim((string) ($block['width'] ?? ''))))
                                @php($imgW = preg_match('/^\d{1,4}(px|%)$/', $__w) ? $__w : (preg_match('/^\d{1,4}$/', $__w) ? $__w . 'px' : $imgW))
                                @php($__al = strtolower(trim($block['align'] ?? 'center')))
                                @php($imgMar = $__al === 'left' ? '1.5rem auto 1.5rem 0' : ($__al === 'right' ? '1.5rem 0 1.5rem auto' : '1.5rem auto'))
                                <figure style="width:{{ $imgW }};max-width:100%;margin:{{ $imgMar }}">
                                    <img src="{{ $block['url'] }}" alt="{{ $block['caption'] ?? '' }}" loading="lazy" style="width:100%;height:auto;border-radius:14px;display:block">
                                    @if (! empty($block['caption']))<figcaption style="margin-top:.5rem;font-size:.8rem;color:var(--gh-muted);font-weight:700;text-align:center">{{ $block['caption'] }}</figcaption>@endif
                                </figure>
                            @endif
                        @endif
                    @empty
                        <p>Konten sedang disiapkan.</p>
                    @endforelse
                </div>

            @elseif ($item->kind === 'video')
                @php($embed = $item->youtubeEmbed())
                @if ($embed)
                    <div class="gh-media-frame">
                        <iframe src="{{ $embed }}" title="{{ $item->title }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                    </div>
                @elseif ($item->media_url && preg_match('~\.(mp4|webm|ogv)(?:[?#].*)?$~i', $item->media_url))
                    <video controls playsinline preload="none" aria-label="{{ $item->title }}" style="display:block;width:100%;height:auto;max-height:75vh;border-radius:16px;background:#1b2538">
                        <source src="{{ $item->media_url }}" type="{{ preg_match('~\.webm(?:[?#].*)?$~i', $item->media_url) ? 'video/webm' : (preg_match('~\.ogv(?:[?#].*)?$~i', $item->media_url) ? 'video/ogg' : 'video/mp4') }}">
                        Browser tidak mendukung video. <a href="{{ $item->media_url }}">Buka video</a>.
                    </video>
                @elseif ($item->media_url)
                    <a href="{{ $item->media_url }}" target="_blank" rel="noopener noreferrer" class="gh-media-btn">🎬 Tonton video</a>
                @endif
                @if ($item->body)<div class="gh-desc">{{ $item->body }}</div>@endif

            @elseif ($item->kind === 'audio')
                @if ($item->media_url)
                    <audio controls preload="none" class="mt-6 w-full" src="{{ $item->media_url }}">Browser tidak mendukung pemutar audio.</audio>
                @endif
                @if ($item->body)<div class="gh-desc">{{ $item->body }}</div>@endif

            @elseif ($item->kind === 'pdf')
                @if ($item->media_url)
                    <div class="gh-media-frame" style="padding-top:130%; background:var(--gh-cream)">
                        <iframe src="{{ $item->media_url }}" title="{{ $item->title }}" loading="lazy"></iframe>
                    </div>
                    <a href="{{ $item->media_url }}" target="_blank" rel="noopener noreferrer" class="gh-media-btn">📄 Buka / unduh dokumen</a>
                @endif
                @if ($item->body)<div class="gh-desc">{{ $item->body }}</div>@endif
            @endif

            {{-- Kaki surat cetakan: keterangan sumber + hak cipta. --}}
            <div class="gh-kertas gh-kaki">
                <div class="judul">Sumber materi</div>
                <div class="baris">{{ $item->title }} — {{ $item->category }}@if ($item->subcategory) › {{ $item->subcategory }}@endif</div>
                <div class="baris">Dicetak dari Pustaka {{ $ghCetak['nama'] }} · {{ $ghCetak['situs'] }}/portal/perpustakaan/{{ $item->id }}</div>
                <div class="baris">{{ $ghCetak['lokasi'] }}</div>
                <div class="baris">{{ $ghCetak['telepon'] }} · {{ $ghCetak['email'] }}</div>
                <div class="hak">© {{ date('Y') }} {{ $ghCetak['nama'] }}. {{ $ghCetak['hak_cipta'] }}</div>
            </div>

        </div>
    </article>

    @if($item->kind === 'artikel')
        @include('portal._article-highlights')
    @endif

    {{-- Tombol kembali melayang mengikuti riwayat atau rak/topik asal. --}}
    {{-- Tombol CETAK / SIMPAN PDF. Selalu tampil di setiap artikel. --}}
    @if($practiceGuide)
    <a class="gh-praktik" href="{{ route('portal.library.guide',['item'=>$item->id,'bahasa'=>$ghBhs,'dari_sesi'=>request('dari_sesi'),'dari'=>request('dari')]) }}" aria-label="{{ $ghBhs==='en'?'Open practice guide':'Buka panduan praktik' }}" title="{{ $ghBhs==='en'?'Practice guide':'Panduan praktik' }}"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16 3 5 5M4 20l4-1 12-12a2.12 2.12 0 0 0-3-3L5 16l-1 4Z"/></svg></a>
    @endif
    <a id="gh-cetak" class="gh-cetak"
       href="{{ route('portal.library.print', $item->id) }}?auto=1"
       aria-label="Cetak atau simpan sebagai PDF" title="Cetak / Simpan PDF">
        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
        </svg>
    </a>

    <a id="gh-balik" class="gh-balik"
       href="{{ $dariSesi['url'] ?? $kembali }}"
       aria-label="Kembali ke {{ isset($dariSesi) && $dariSesi ? 'Pembelajaran '.$dariSesi['no'] : $kembaliLabel }}"
       title="Kembali ke {{ isset($dariSesi) && $dariSesi ? 'Pembelajaran '.$dariSesi['no'] : $kembaliLabel }}">
        <svg fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
        </svg>
    </a>

    <script>
    (function () {
        var KUNCI    = 'ghPustakaRiwayat_{{ (int) $student->id }}';
        var iniId    = {{ (int) $item->id }};
        var dari     = @json($dari ?? null);
        var dariSesi = @json($dariSesi ?? null);
        var dariPencarian = @json($dariPencarian ?? null);
        var basis    = @json(url('/portal/perpustakaan'));

        function baca() {
            try {
                var t = JSON.parse(sessionStorage.getItem(KUNCI) || '[]');
                if (!Array.isArray(t)) return [];
                return t.filter(function (x) {
                    if (!x || typeof x.judul !== 'string') return false;
                    return typeof x.url === 'string' || parseInt(x.id, 10) > 0;
                }).map(function (x) {
                    return typeof x.url === 'string'
                        ? { url: x.url, judul: x.judul }
                        : { id: parseInt(x.id, 10), judul: x.judul };
                });
            } catch (e) { return []; }
        }
        function tulis(t) {
            try { sessionStorage.setItem(KUNCI, JSON.stringify(t.slice(-12))); } catch (e) {}
        }

        var tumpuk = baca();

        if (dariSesi) {
            // Masuk dari halaman materi pertemuan: rantai BARU, akarnya pertemuan itu.
            // Sesudah menelusuri tautan sisipan sejauh apa pun, tombol akan runtut
            // membawa murid balik sampai ke pertemuan asalnya.
            tumpuk = [{ url: String(dariSesi.url), judul: 'Pembelajaran ' + dariSesi.no }];
        } else if (dariPencarian) {
            tumpuk = [{ url: String(dariPencarian.url), judul: String(dariPencarian.judul) }];
        } else if (tumpuk.length && tumpuk[tumpuk.length - 1].id === iniId) {
            // Puncak tumpukan == artikel ini berarti murid baru saja KEMBALI ke sini.
            tumpuk.pop();
        } else if (!dari) {
            // Masuk segar lewat menu Pustaka, bukan lewat tautan sisipan maupun
            // pertemuan. Rantai lama sudah tidak nyambung, jadi dibuang supaya
            // tombol tidak melempar murid ke halaman yang tak ada hubungannya.
            tumpuk = [];
        }

        // Datang lewat tautan sisipan -> catat artikel asalnya.
        if (dari && dari.id !== iniId &&
            (!tumpuk.length || tumpuk[tumpuk.length - 1].id !== dari.id)) {
            tumpuk.push({ id: parseInt(dari.id, 10), judul: String(dari.judul) });
        }

        tulis(tumpuk);

        // Kalau ada riwayat mampir, tombol mengikuti riwayat itu. Kalau tidak,
        // href bawaan dari server sudah menunjuk satu tingkat ke atas
        // (topik, lalu rak, lalu Pustaka) — jadi tombol SELALU ada gunanya.
        var tombol = document.getElementById('gh-balik');
        if (tombol && tumpuk.length) {
            var atas = tumpuk[tumpuk.length - 1];
            tombol.href = atas.url ? atas.url : (basis + '/' + atas.id);
            tombol.setAttribute('aria-label', 'Kembali ke ' + atas.judul);
            tombol.setAttribute('title', 'Kembali ke ' + atas.judul);
        }
    })();
    </script>
    <script>
    (() => {
        function enableReadingControls() {
            const body = document.body;
            const main = document.querySelector('body > main');
            const page = document.scrollingElement || document.documentElement;
            body.classList.add('gh-article-reader');
            let lastY = Math.max(0, window.scrollY);
            let travel = 0;
            let frame = 0;
            let nextY = lastY;

            function showControls() {
                body.classList.remove('gh-reading-down');
                travel = 0;
            }
            function update() {
                frame = 0;
                const delta = nextY - lastY;
                lastY = nextY;
                if (nextY <= 24) {
                    showControls();
                    return;
                }
                if (!delta) return;
                if (Math.sign(delta) !== Math.sign(travel)) travel = 0;
                travel += delta;
                if (Math.abs(travel) < 8) return;
                body.classList.toggle('gh-reading-down', travel > 0);
                travel = 0;
            }
            document.addEventListener('scroll', (event) => {
                // Ignore scrolling dropdowns or dialogs inside the article.
                if (event.target !== document && event.target !== page && event.target !== main) return;
                const scroller = event.target === main ? main : page;
                const y = event.target === main ? main.scrollTop : window.scrollY;
                const maxY = Math.max(0, scroller.scrollHeight - scroller.clientHeight);
                nextY = Math.max(0, Math.min(y, maxY));
                if (!frame) frame = requestAnimationFrame(update);
            }, {passive:true, capture:true});
            window.addEventListener('pageshow', () => {
                lastY = Math.max(0, window.scrollY);
                showControls();
            });
            document.addEventListener('focusin', (event) => {
                if (event.target.closest('header.gh-nav, .gh-bottom-nav, .gh-balik, .gh-cetak, .gh-praktik')) showControls();
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', enableReadingControls, {once:true});
        } else {
            enableReadingControls();
        }
    })();
    </script>
</x-layouts.app>
