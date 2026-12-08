{{--
    Halaman FAQ. Pertanyaan dan jawaban disimpan sebagai kunci bahasa
    faq_q1..faq_q17 / faq_a1..faq_a17, lalu dipakai DUA kali: untuk isi yang
    terlihat pembaca, dan untuk markup FAQPage.

    Sengaja begitu — Google melarang menandai FAQ yang tidak tampak di halaman,
    dan cara paling aman menjamin keduanya sama adalah tidak menulisnya dua kali.
--}}
@php
    $faq = [];
    foreach (range(1, 17) as $i) {
        $faq[] = [__('faq_q'.$i), __('faq_a'.$i)];
    }

    // Grovehill Coaching Hour: dikelompokkan per topik. Jawaban boleh berupa teks,
    // daftar poin, langkah bernomor, atau tabel kuota; semuanya juga diratakan jadi
    // teks polos untuk FAQPage supaya markup sama dengan yang terlihat.
    $kuota = [
        ['ch_t_r1', 'ch_t_4sesi', 'ch_t_30'],
        ['ch_t_r2', 'ch_t_4sesi', 'ch_t_30'],
        ['ch_t_r3', 'ch_t_4sesi', 'ch_t_15'],
    ];
    $coaching = [
        'ch_g1' => [['q' => 'ch_q1', 'a' => 'ch_a1'], ['q' => 'ch_q2', 'a' => 'ch_a2'], ['q' => 'ch_q3', 'a' => 'ch_a3']],
        'ch_g2' => [['q' => 'ch_q4', 'a' => 'ch_a4', 'poin' => ['ch_l1', 'ch_l2', 'ch_l3', 'ch_l4']], ['q' => 'ch_q5', 'a' => 'ch_a5']],
        'ch_g3' => [['q' => 'ch_q6', 'a' => 'ch_a6', 'tabel' => true], ['q' => 'ch_q7', 'a' => 'ch_a7'], ['q' => 'ch_q8', 'a' => 'ch_a8']],
        'ch_g4' => [['q' => 'ch_q9', 'a' => 'ch_a9'], ['q' => 'ch_q10', 'a' => 'ch_a10'], ['q' => 'ch_q11', 'langkah' => ['ch_s1', 'ch_s2', 'ch_s3', 'ch_s4']], ['q' => 'ch_q12', 'a' => 'ch_a12']],
        'ch_g5' => [['q' => 'ch_q13', 'a' => 'ch_a13'], ['q' => 'ch_q14', 'a' => 'ch_a14'], ['q' => 'ch_q15', 'a' => 'ch_a15']],
        'ch_g6' => [['q' => 'ch_q16', 'a' => 'ch_a16'], ['q' => 'ch_q17', 'a' => 'ch_a17'], ['q' => 'ch_q18', 'a' => 'ch_a18']],
        'ch_g7' => [['q' => 'ch_q19', 'a' => 'ch_a19'], ['q' => 'ch_q20', 'a' => 'ch_a20'], ['q' => 'ch_q21', 'a' => 'ch_a21']],
    ];
    // Ikon panah daftar lipat. Sengaja didefinisikan di blok ini, bukan dengan
    // bentuk php satu baris di tengah template: Blade akan salah memasangkannya
    // dengan penutup blok berikutnya dan menelan isi di antaranya.
    $ghPanah = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';
    $faqLd = $faq;
    foreach ($coaching as $butir) {
        foreach ($butir as $f) {
            $teks = isset($f['a']) ? __($f['a']) : '';
            if (! empty($f['poin'])) $teks .= ' '.implode('; ', array_map('__', $f['poin'])).'.';
            if (! empty($f['langkah'])) $teks = implode(' ', array_map(fn ($k, $n) => ($n + 1).'. '.__($k), $f['langkah'], array_keys($f['langkah'])));
            if (! empty($f['tabel'])) $teks .= ' '.implode('; ', array_map(fn ($r) => __($r[0]).': '.__($r[1]).', '.__($r[2]), $kuota)).'.';
            $faqLd[] = [__($f['q']), trim($teks)];
        }
    }
@endphp
<x-layouts.app :title="__('seo_title_faq')">
    <style>
        /* FAQ ringkas: satu baris per pertanyaan, jawaban terbuka saat diketuk. */
        .gh-faq-cari{display:flex;align-items:center;gap:10px;margin-top:18px;height:52px;padding:0 14px;border:1px solid var(--gh-line);border-radius:14px;background:#fff;color:var(--gh-muted)}
        .gh-faq-cari:focus-within{border-color:var(--gh-green);box-shadow:0 0 0 3px rgba(84,185,72,.16)}
        .gh-faq-cari input{flex:1;min-width:0;height:100%;border:0;outline:0;background:transparent;color:var(--gh-ink);font:600 16px Nunito,sans-serif}
        .gh-faq-info{margin:10px 2px 0;min-height:1.2em;font-size:13px;font-weight:700;color:var(--gh-muted)}
        .gh-faq-kosong{margin-top:14px;padding:16px;border-radius:14px;background:var(--gh-cream);font-size:14px;line-height:1.6;color:var(--gh-body)}
        .gh-faq-h2{margin:30px 0 10px;font:600 22px/1.25 Fredoka,sans-serif;color:var(--gh-ink)}
        .gh-faq-h3{margin:20px 2px 8px;font:900 12px Nunito,sans-serif;letter-spacing:.07em;text-transform:uppercase;color:var(--gh-green-dark)}
        .gh-faq-list{overflow:hidden;border:1px solid var(--gh-line);border-radius:16px;background:#fff}
        .gh-faq-item+.gh-faq-item{border-top:1px solid var(--gh-line)}
        .gh-faq-item>summary{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;list-style:none;cursor:pointer;font:700 15px/1.45 Nunito,sans-serif;color:var(--gh-ink)}
        .gh-faq-item>summary::-webkit-details-marker{display:none}
        .gh-faq-item>summary:hover{background:var(--gh-cream)}
        .gh-faq-item>summary:focus-visible{outline:2px solid var(--gh-green);outline-offset:-2px}
        .gh-faq-item>summary svg{flex:none;color:var(--gh-muted);transition:transform .2s ease}
        .gh-faq-item[open]>summary{color:var(--gh-green-dark)}
        .gh-faq-item[open]>summary svg{transform:rotate(180deg);color:var(--gh-green-dark)}
        .gh-faq-jawab{padding:0 16px 16px;font-size:14px;line-height:1.65;color:var(--gh-body)}
        .gh-faq-jawab ul,.gh-faq-jawab ol{margin-top:8px;padding-left:1.25rem}
        .gh-faq-jawab ul{list-style:disc}.gh-faq-jawab ol{list-style:decimal}
        [data-faq-item][hidden],[data-faq-grup][hidden],[data-faq-blok][hidden]{display:none}
        @media (prefers-reduced-motion:reduce){.gh-faq-item>summary svg{transition:none}}
    </style>
    <section class="gh-faq mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-3xl md:text-4xl">{{ __('pg_pertanyaan_umum') }}</h1>

        <div class="gh-faq-cari" role="search">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path stroke-linecap="round" d="m16 16 5 5"/></svg>
            <label for="gh-faq-q" class="sr-only">{{ __('faq_cari_label') }}</label>
            <input id="gh-faq-q" type="search" autocomplete="off" enterkeyhint="search" placeholder="{{ __('faq_cari_placeholder') }}">
        </div>
        <p class="gh-faq-info" id="gh-faq-info" aria-live="polite" data-satu="{{ __('faq_cari_hasil_1') }}" data-banyak="{{ __('faq_cari_hasil') }}"></p>
        <p class="gh-faq-kosong" id="gh-faq-kosong" hidden>{{ __('faq_cari_kosong') }}</p>

        <div data-faq-blok>
            <div data-faq-grup>
                <h2 class="gh-faq-h2">{{ __('faq_grup_umum') }}</h2>
                <div class="gh-faq-list">
                    @foreach ($faq as $n => [$tanya, $jawab])
                        <details class="gh-faq-item" name="gh-faq" id="faq-{{ $n + 1 }}" data-faq-item>
                            <summary><span>{{ $tanya }}</span>{!! $ghPanah !!}</summary>
                            <div class="gh-faq-jawab"><p>{{ $jawab }}</p></div>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="coaching-hour" data-faq-blok>
            <h2 class="gh-faq-h2">{{ __('ch_judul') }}</h2>
            @foreach ($coaching as $grup => $butir)
                <div data-faq-grup>
                    <h3 class="gh-faq-h3">{{ __($grup) }}</h3>
                    <div class="gh-faq-list">
                        @foreach ($butir as $f)
                            <details class="gh-faq-item" name="gh-faq" id="coaching-{{ substr($f['q'], 3) }}" data-faq-item>
                                <summary><span>{{ __($f['q']) }}</span>{!! $ghPanah !!}</summary>
                                <div class="gh-faq-jawab">
                                    @isset($f['a'])<p>{{ __($f['a']) }}</p>@endisset
                                    @if (! empty($f['poin']))
                                        <ul>@foreach ($f['poin'] as $poin)<li>{{ __($poin) }}</li>@endforeach</ul>
                                    @endif
                                    @if (! empty($f['langkah']))
                                        <ol>@foreach ($f['langkah'] as $langkah)<li>{{ __($langkah) }}</li>@endforeach</ol>
                                    @endif
                                    @if (! empty($f['tabel']))
                                        <div class="mt-3 overflow-x-auto">
                                            <table class="w-full text-left text-sm">
                                                <thead><tr>
                                                    <th scope="col" class="bg-[var(--gh-cream)] p-3 text-xs font-black text-[color:var(--gh-muted)]">{{ __('ch_t_peserta') }}</th>
                                                    <th scope="col" class="bg-[var(--gh-cream)] p-3 text-xs font-black text-[color:var(--gh-muted)]">{{ __('ch_t_kuota') }}</th>
                                                    <th scope="col" class="bg-[var(--gh-cream)] p-3 text-xs font-black text-[color:var(--gh-muted)]">{{ __('ch_t_durasi') }}</th>
                                                </tr></thead>
                                                <tbody>
                                                    @foreach ($kuota as [$siapa, $jumlah, $lama])
                                                        <tr>
                                                            <th scope="row" class="border-b border-[var(--gh-line)] p-3 font-semibold text-[color:var(--gh-ink)]">{{ __($siapa) }}</th>
                                                            <td class="border-b border-[var(--gh-line)] p-3 text-[color:var(--gh-body)]">{{ __($jumlah) }}</td>
                                                            <td class="border-b border-[var(--gh-line)] p-3 text-[color:var(--gh-body)]">{{ __($lama) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-10 flex flex-wrap gap-3">
            <a class="gh-btn-green px-6 py-4 text-base" href="{{ gh_url('/daftar') }}">{{ __('pg_daftar_sekarang') }}</a>
            <a class="gh-pill border border-[var(--gh-line)] bg-white px-6 py-4 text-base font-semibold text-[color:var(--gh-ink)]" href="{{ gh_url('/paket') }}">{{ __('pg_lihat_paket') }}</a>
            <a class="gh-pill border border-[var(--gh-line)] bg-white px-6 py-4 text-base font-semibold text-[color:var(--gh-ink)]"
               href="{{ config('grovehill_info.classroom')['peta'] }}" target="_blank" rel="noopener">{{ __('pg_lihat_lokasi') }}</a>
        </div>
    </section>

    @php
        $ld = [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => [
                '@type'          => 'Question',
                'name'           => $f[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
            ], $faqLd),
        ];
    @endphp
    <script type="application/ld+json">
        @json($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    </script>
    <script>
    (() => {
        const input = document.getElementById('gh-faq-q');
        if (!input) return;
        const info = document.getElementById('gh-faq-info');
        const kosong = document.getElementById('gh-faq-kosong');
        const items = [...document.querySelectorAll('[data-faq-item]')];
        const grup = [...document.querySelectorAll('[data-faq-grup]')];
        const blok = [...document.querySelectorAll('[data-faq-blok]')];
        // Huruf besar-kecil dan tanda aksen diabaikan; tiap kata yang diketik harus ada.
        const rapikan = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ');
        const teks = new Map(items.map((el) => [el, rapikan(el.textContent)]));

        function saring() {
            const kata = rapikan(input.value).trim().split(' ').filter(Boolean);
            let cocok = 0, satu = null;
            items.forEach((el) => {
                const ok = !kata.length || kata.every((k) => teks.get(el).includes(k));
                el.hidden = !ok;
                if (ok) { cocok++; satu = el; }
            });
            grup.forEach((g) => { g.hidden = !g.querySelector('[data-faq-item]:not([hidden])'); });
            blok.forEach((b) => { b.hidden = !b.querySelector('[data-faq-item]:not([hidden])'); });
            kosong.hidden = cocok > 0;
            info.textContent = !kata.length || !cocok ? '' : (cocok === 1 ? info.dataset.satu : info.dataset.banyak.replace(':n', cocok));
            // Kalau tinggal satu yang cocok, langsung tampilkan jawabannya.
            if (kata.length && cocok === 1) satu.open = true;
        }
        input.addEventListener('input', saring);
        input.addEventListener('keydown', (e) => { if (e.key === 'Escape' && input.value) { input.value = ''; saring(); } });

        // Tautan langsung ke satu pertanyaan, misalnya /faq#faq-2 atau /faq#coaching-q6.
        function bukaDariAlamat() {
            const el = location.hash && document.getElementById(location.hash.slice(1));
            if (el && el.matches('[data-faq-item]')) { el.open = true; el.scrollIntoView({block: 'center'}); }
        }
        window.addEventListener('hashchange', bukaDariAlamat);
        bukaDariAlamat();
    })();
    </script>
</x-layouts.app>
