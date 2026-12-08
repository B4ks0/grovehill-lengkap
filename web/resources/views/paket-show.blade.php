{{--
    Halaman detail satu paket, /paket/{slug}. Isinya sengaja lebih dalam
    daripada kartu di beranda: level, apa yang dilatih, apa yang orang tua
    dapat di LMS, dan langkah mendaftar. Halaman tipislah yang tidak diranking.
--}}
<x-layouts.app :title="gh_t($p['judul_seo'])" :seo-description="gh_t($p['desk_seo'])">
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <p class="gh-kicker"><a href="{{ gh_url('/paket') }}">{{ __('packages_kicker') }}</a></p>
        <h1 class="mt-3 text-3xl md:text-4xl">{{ gh_t($p['judul_h1']) }}</h1>
        <p class="mt-2 text-xs font-black uppercase tracking-wide {{ $p['teks'] }}">{{ gh_t($p['level']) }}</p>
        <p class="mt-3 text-3xl font-black {{ $p['teks'] }}">{{ $p['label'] }}<span class="text-sm font-semibold text-[color:var(--gh-muted)]">{{ __('pg_per_bulan') }}</span></p>
        <p class="mt-5 max-w-2xl text-lg leading-8 text-[color:var(--gh-body)]">{{ gh_t($p['ringkas']) }}</p>

        <div class="mt-10 grid gap-5 md:grid-cols-3">
            <article class="gh-card p-7">
                <h2 class="text-2xl">{{ __('pg_yang_dilatih') }}</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach (gh_t($p['materi']) as $m)
                        <span class="gh-pill {{ $p['latar'] }} px-3 py-1 text-xs font-bold {{ $p['teks'] }}">{{ $m }}</span>
                    @endforeach
                </div>
                <p class="mt-4 text-sm leading-6 text-[color:var(--gh-muted)]">{{ __('pg_dilatih_desc') }}</p>
            </article>
            <article class="gh-card p-7">
                <h2 class="text-2xl">{{ __('home_manfaat_label') }}</h2>
                <ul class="mt-4 space-y-2 text-sm leading-6 text-[color:var(--gh-muted)]">
                    @foreach (gh_t(config('grovehill_info.manfaat_privat')) as $m)
                        <li>{{ $m }}</li>
                    @endforeach
                </ul>
            </article>
            <article class="gh-card p-7">
                <h2 class="text-2xl">{{ __('pg_cara_memulai') }}</h2>
                <p class="mt-4 text-sm leading-6 text-[color:var(--gh-muted)]">{{ __('pg_cara_memulai_desc') }}</p>
                <a class="gh-btn-green mt-5 inline-block px-5 py-3 text-sm" href="{{ gh_url('/daftar') }}">{{ __('pg_daftar_sekarang') }}</a>
            </article>
        </div>

        <h2 class="mt-10 text-2xl">{{ __('pg_paket_lainnya') }}</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            @foreach ($lainnya as $s => $l)
                <a class="gh-pill border border-[var(--gh-line)] bg-white px-5 py-3 text-sm font-semibold text-[color:var(--gh-ink)]"
                   href="{{ gh_url('/paket/'.$s) }}">{{ gh_t($l['nama']) }} — {{ $l['label'] }}{{ __('pg_per_bulan') }}</a>
            @endforeach
            <a class="gh-pill border border-[var(--gh-line)] bg-white px-5 py-3 text-sm font-semibold text-[color:var(--gh-ink)]" href="{{ gh_url('/faq') }}">{{ __('pg_pertanyaan_umum') }}</a>
        </div>
    </section>

    @php
        $ld = [
            '@context'         => 'https://schema.org',
            '@type'            => 'Course',
            'name'             => gh_t($p['nama_ld']),
            'description'      => gh_t($p['ringkas']),
            'url'              => 'https://grovehill.co.id/paket/'.$slug,
            'educationalLevel' => gh_t($p['level']),
            'inLanguage'       => app()->getLocale() === 'en' ? 'en' : 'id-ID',
            'provider'         => ['@id' => 'https://grovehill.co.id/#organisasi'],
            'offers'           => [
                '@type'         => 'Offer',
                'price'         => $p['harga'],
                'priceCurrency' => 'IDR',
                'category'      => 'Paket bulanan',
                'url'           => 'https://grovehill.co.id/paket/'.$slug,
            ],
        ];
    @endphp
    <script type="application/ld+json">
        @json($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    </script>
</x-layouts.app>
