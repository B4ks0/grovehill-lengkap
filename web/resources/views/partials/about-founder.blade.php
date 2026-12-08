{{-- Bagian Founder & Owner di /tentang. Data dari pemilik (2026-11-20) + prestasi resmi
     https://example.com + profil https://example.com.
     Hanya kelas yang sudah ada di build Tailwind + CSS lokal di bawah (tanpa bentuk bulat). --}}
@php
    $ghFounderPrestasi = ['founder_p1', 'founder_p2', 'founder_p3', 'founder_p4'];
    $ghFounderPublikasi = [
        ['founder_pub1', 'https://jutif.if.unsoed.ac.id/index.php/jurnal/issue/view/25'],
        ['founder_pub2', 'https://doi.org/10.23887/jst-undiksha.v14i3.102412'],
    ];
@endphp
<section class="gh-founder" aria-labelledby="gh-founder-nama">
    <div class="gh-founder-id">
        <p class="gh-kicker">{{ __('founder_kicker') }}</p>
        <h2 id="gh-founder-nama" class="mt-3 text-3xl md:text-4xl">[Nama Pendiri]</h2>
        <p class="gh-founder-role">{{ __('founder_role') }}</p>
        <p class="gh-founder-intro">{{ __('founder_intro') }}</p>
        <p class="gh-founder-stat"><b>5</b><span>{{ __('founder_stat_tahun') }}</span></p>
    </div>
    <div class="gh-founder-grid">
        <article class="gh-card gh-founder-card">
            <h3>{{ __('founder_pendidikan') }}</h3>
            <ul>
                <li>{{ __('founder_edu1') }}</li>
                <li>{{ __('founder_edu2') }}</li>
            </ul>
        </article>
        <article class="gh-card gh-founder-card">
            <h3>{{ __('founder_prestasi') }}</h3>
            <ul>
                @foreach ($ghFounderPrestasi as $k)
                    <li>{{ __($k) }}</li>
                @endforeach
            </ul>
            <a class="gh-founder-src" href="https://example.com" target="_blank" rel="noopener">{{ __('founder_sumber_prestasi') }} ↗</a>
        </article>
        <article class="gh-card gh-founder-card">
            <h3>{{ __('founder_publikasi') }}</h3>
            <ul>
                @foreach ($ghFounderPublikasi as [$k, $url])
                    <li><a href="{{ $url }}" target="_blank" rel="noopener">{{ __($k) }}</a></li>
                @endforeach
            </ul>
        </article>
    </div>
</section>
<style>
.gh-founder{margin-top:3rem;padding-top:2.5rem;border-top:1px solid var(--gh-line);display:grid;gap:2rem}
.gh-founder-role{margin-top:.6rem;font-weight:800;color:var(--gh-green-dark)}
.gh-founder-intro{margin-top:1rem;max-width:36rem;font-size:1.05rem;line-height:1.75;color:var(--gh-body)}
.gh-founder-stat{display:flex;align-items:baseline;gap:.6rem;margin-top:1.25rem;color:var(--gh-ink)}
.gh-founder-stat b{font-size:3rem;line-height:1;font-weight:900;color:var(--gh-green-dark)}
.gh-founder-stat span{font-weight:800}
.gh-founder-grid{display:grid;gap:1rem}
.gh-founder-card{padding:1.5rem}
.gh-founder-card h3{font-size:1.15rem}
.gh-founder-card ul{margin:.75rem 0 0;padding:0;list-style:none}
.gh-founder-card li{position:relative;padding-left:1.1rem;margin-top:.55rem;font-size:.92rem;line-height:1.5;color:var(--gh-body)}
.gh-founder-card li::before{content:"";position:absolute;left:0;top:.55em;width:.45rem;height:.45rem;background:var(--gh-green)}
.gh-founder-card li a{color:var(--gh-ink);text-decoration:underline;text-decoration-color:var(--gh-line);text-underline-offset:3px}
.gh-founder-src{display:inline-block;margin-top:.9rem;font-size:.8rem;font-weight:700;color:var(--gh-blue-dark)}
@media(min-width:900px){.gh-founder{grid-template-columns:minmax(0,5fr) minmax(0,7fr);align-items:start}.gh-founder-grid{grid-template-columns:1fr 1fr}.gh-founder-grid>article:nth-child(2){grid-row:span 2}}
</style>
