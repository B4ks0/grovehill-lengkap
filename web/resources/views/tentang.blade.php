{{--
    Halaman /tentang. Alasannya ada: mesin pencari menimbang siapa yang berdiri
    di balik sebuah situs, terutama untuk jasa yang menyangkut anak. Seluruh isi
    di sini disalin dari bagian yang sudah tampil di beranda — tidak ada klaim
    baru, tidak ada nama instruktur yang dikarang.
--}}
<x-layouts.app :title="__('seo_title_tentang')">
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <p class="gh-kicker">{{ __('about_kicker') }}</p>
        <h1 class="mt-3 text-3xl md:text-4xl">{{ __('pg_tentang_h1') }}</h1>
        <div class="mt-5 max-w-3xl space-y-4 text-lg leading-8 text-[color:var(--gh-body)]">
            <p>{!! __('about_p1') !!}</p>
            <p>{{ __('about_p2') }}</p>
        </div>

        @include('partials.about-founder')

        <h2 class="mt-10 text-3xl md:text-4xl">{{ __('team_heading') }}</h2>
        <p class="mt-3 max-w-3xl text-[color:var(--gh-body)]">{{ __('team_sub') }}</p>
        <div class="mt-5 flex flex-wrap gap-2">
            @foreach (['team_c1','team_c2','team_c3','team_c4','team_c5','team_c6','team_c7','team_c8'] as $k)
                <span class="gh-pill bg-[var(--gh-mint)] px-3 py-1 text-xs font-bold text-[color:var(--gh-green-dark)]">{{ __($k) }}</span>
            @endforeach
        </div>

        <h2 class="mt-10 text-3xl md:text-4xl">{{ __('learning_heading') }}</h2>
        <p class="mt-3 max-w-3xl text-[color:var(--gh-body)]">{{ __('learning_sub') }}</p>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
            @foreach ([['step_learn','step_learn_desc'],['step_try','step_try_desc'],['step_apply','step_apply_desc']] as $i => [$judul, $isi])
                <article class="gh-card p-7">
                    <p class="text-xs font-black uppercase tracking-wide text-[color:var(--gh-muted)]">{{ __('pg_langkah') }} {{ $i + 1 }}</p>
                    <h3 class="mt-2 text-2xl">{{ __($judul) }}</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--gh-muted)]">{{ __($isi) }}</p>
                </article>
            @endforeach
        </div>

        <h2 class="mt-10 text-3xl md:text-4xl">{{ __('pg_aplikasi_heading') }}</h2>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
            @foreach ([['allinone_learning_title','allinone_learning_desc'],['allinone_session_title','allinone_session_desc'],['allinone_parent_title','allinone_parent_desc']] as [$judul, $isi])
                <article class="gh-card p-7">
                    <h3 class="text-2xl">{{ __($judul) }}</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--gh-muted)]">{{ __($isi) }}</p>
                </article>
            @endforeach
        </div>

        @php $cls = config('grovehill_info.classroom'); @endphp
        <h2 class="mt-10 text-3xl md:text-4xl">{{ __('pg_cara_tempat') }}</h2>
        <div class="mt-5 grid gap-5 md:grid-cols-2">
            <article class="gh-card p-7">
                <h3 class="text-2xl">{{ __('program_privat_label') }}</h3>
                <p class="mt-3 text-sm leading-6 text-[color:var(--gh-muted)]">{{ __('pg_privat_desc') }}</p>
                <a class="gh-btn-green mt-5 inline-block px-5 py-3 text-sm" href="{{ gh_url('/paket') }}">{{ __('pg_lihat_paket') }}</a>
            </article>
            <article class="gh-card p-7">
                <h3 class="text-2xl">{{ __('program_classroom_label') }}</h3>
                <p class="mt-3 text-sm leading-6 text-[color:var(--gh-muted)]">
                    {{ __('pg_class_desc') }}
                    <a href="{{ $cls['peta'] }}" target="_blank" rel="noopener">{{ $cls['lokasi'] }}</a>.
                </p>
                <a class="gh-btn-green mt-5 inline-block px-5 py-3 text-sm" href="{{ gh_url('/daftar') }}">{{ __('pg_daftar_sekarang') }}</a>
            </article>
        </div>

        <div class="mt-10 flex flex-wrap gap-3">
            <a class="gh-pill border border-[var(--gh-line)] bg-white px-6 py-4 text-base font-semibold text-[color:var(--gh-ink)]" href="{{ gh_url('/faq') }}">{{ __('pg_pertanyaan_umum') }}</a>
            <a class="gh-pill border border-[var(--gh-line)] bg-white px-6 py-4 text-base font-semibold text-[color:var(--gh-ink)]" href="{{ gh_url('/paket') }}">{{ __('pg_paket_biaya') }}</a>
        </div>
    </section>
</x-layouts.app>
