{{--
    Halaman hub /paket. Alasan halaman ini ada terpisah dari beranda:
    orang mencari "biaya les bahasa inggris", dan Google butuh satu halaman
    yang jelas-jelas membahas itu, bukan satu bagian di tengah beranda.

    Semua teks lewat __() atau gh_t() supaya /paket dan /en/paket memakai
    struktur yang sama persis, hanya berbeda bahasa.
--}}
<x-layouts.app :title="__('seo_title_paket')">
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <p class="gh-kicker">{{ __('packages_kicker') }}</p>
        <h1 class="mt-3 text-3xl md:text-4xl">{{ __('pg_paket_h1') }}</h1>
        <p class="mt-3 max-w-2xl text-lg leading-8 text-[color:var(--gh-body)]">{{ __('pg_paket_intro') }}</p>

        <div class="mt-8 grid gap-5 md:grid-cols-3">
            @foreach (config('grovehill_paket') as $slug => $p)
                <article class="gh-card flex flex-col items-center border-t-4 {{ $p['garis'] }} p-7 text-center">
                    <img class="h-20 w-20 object-contain" src="{{ asset('grovehill/'.$p['ikon']) }}"
                         width="80" height="80" loading="lazy" decoding="async" alt="{{ gh_t($p['nama']) }}">
                    <p class="mt-4 text-xs font-black uppercase tracking-wide {{ $p['teks'] }}">{{ gh_t($p['level']) }}</p>
                    <h2 class="mt-2 text-2xl">{{ gh_t($p['nama']) }}</h2>
                    <p class="mt-1 text-2xl font-black {{ $p['teks'] }}">{{ $p['label'] }}<span class="text-sm font-semibold text-[color:var(--gh-muted)]">{{ __('pg_per_bulan') }}</span></p>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--gh-muted)]">{{ gh_t($p['ringkas']) }}</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        @foreach (gh_t($p['materi']) as $m)
                            <span class="gh-pill {{ $p['latar'] }} px-3 py-1 text-xs font-bold {{ $p['teks'] }}">{{ $m }}</span>
                        @endforeach
                    </div>
                    <a class="gh-btn-green mt-5 px-5 py-3 text-sm" href="{{ gh_url('/paket/'.$slug) }}">{{ __('pg_lihat_detail') }} {{ gh_t($p['nama']) }}</a>
                </article>
            @endforeach
        </div>

        @php $cls = config('grovehill_info.classroom'); @endphp
        <h2 class="mt-10 text-3xl md:text-4xl">{{ __('program_classroom_label') }}</h2>
        <p class="mt-3 max-w-2xl text-[color:var(--gh-body)]">{{ gh_t($cls['ringkas']) }}</p>
        <article class="gh-card mt-5 p-7">
            <p class="text-2xl font-black text-[color:var(--gh-blue-dark)]">{{ $cls['harga'] }}<span class="text-sm font-semibold text-[color:var(--gh-muted)]"> {{ gh_t($cls['satuan']) }}</span></p>
            <ul class="mt-4 space-y-2 text-sm leading-6 text-[color:var(--gh-muted)]">
                @foreach (gh_t($cls['manfaat']) as $m)
                    <li>{{ $m }}</li>
                @endforeach
            </ul>
            <p class="mt-4 text-sm leading-6 text-[color:var(--gh-muted)]">
                {{ __('pg_tatap_muka_di') }}
                <a href="{{ $cls['peta'] }}" target="_blank" rel="noopener">{{ $cls['lokasi'] }}</a>
                ({{ __('pg_koordinat') }} {{ $cls['koordinat'] }}).
            </p>
        </article>

        <div class="mt-10 text-[color:var(--gh-body)]">
            <p>{!! __('pg_paket_ajakan') !!}</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a class="gh-btn-green px-6 py-4 text-base" href="{{ gh_url('/daftar') }}">{{ __('pg_daftar_sekarang') }}</a>
                <a class="gh-pill border border-[var(--gh-line)] bg-white px-6 py-4 text-base font-semibold text-[color:var(--gh-ink)]" href="{{ gh_url('/faq') }}">{{ __('pg_pertanyaan_umum') }}</a>
            </div>
        </div>
    </section>
</x-layouts.app>
