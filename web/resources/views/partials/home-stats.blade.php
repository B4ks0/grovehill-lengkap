    {{-- Grovehill dalam angka: angka LIVE dari database (cache 10 menit), dianimasikan naik saat terlihat.
         Murid pernah bergabung = baris murid sekarang (tanpa akun demo) + murid yang datanya sudah dihapus permanen
         ($muridArsip: jumlah murid yang sudah dihapus permanen). Tambah angka ini bila ada penghapusan lagi.
         Instruktur = 4 (identitas sengaja tidak ditampilkan). --}}
    @php
        $muridArsip = 3;
        $instruktur = 4;
        $ghStats = rescue(fn () => \Illuminate\Support\Facades\Cache::remember('gh_home_stats_v2', 600, function () use ($muridArsip) {
            return [
                'total'   => DB::table('report_card_app_student')->where('nama_lengkap', 'not like', '%(Demo)%')->count() + $muridArsip,
                'sesi'    => DB::table('report_card_app_lessonsession')->whereDate('tanggal', '<=', now()->toDateString())->count(),
                'pustaka' => DB::table('report_card_app_libraryitem')->where('status', 'published')->count(),
            ];
        }), null, false);
    @endphp
    @if ($ghStats && $ghStats['total'] > 0)
    <section id="dalam-angka" class="gh-stats" aria-labelledby="home-stats-title" data-home-reveal>
        <h2 id="home-stats-title" class="gh-stats-kicker" data-home-reveal-item>{{ __('home2_stats_kicker') }}</h2>
        <ul class="gh-stats-grid" data-home-reveal-item>
            <li class="gh-stat gh-stat-big">
                <span class="gh-stat-num"><span data-hitung="{{ $ghStats['total'] }}">{{ $ghStats['total'] }}</span></span>
                <span class="gh-stat-label">{{ __('home2_stats_total') }}</span>
            </li>
            <li class="gh-stat">
                <span class="gh-stat-num"><span data-hitung="{{ $ghStats['sesi'] }}">{{ $ghStats['sesi'] }}</span></span>
                <span class="gh-stat-label">{{ __('home2_stats_sesi') }}</span>
            </li>
            <li class="gh-stat">
                <span class="gh-stat-num"><span data-hitung="{{ $ghStats['pustaka'] }}">{{ $ghStats['pustaka'] }}</span></span>
                <span class="gh-stat-label">{{ __('home2_stats_pustaka') }}</span>
            </li>
            <li class="gh-stat">
                <span class="gh-stat-num"><span data-hitung="{{ $instruktur }}">{{ $instruktur }}</span></span>
                <span class="gh-stat-label">{{ __('home2_stats_instruktur') }}</span>
            </li>
        </ul>
    </section>
<style>
.gh-stats{max-width:80rem;margin:0 auto;padding:3.5rem 1rem 0;text-align:center}
.gh-stats-kicker{margin:0 0 28px;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--gh-green-dark)}
.gh-stats-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));row-gap:28px;list-style:none;margin:0;padding:0}
.gh-stat{display:flex;flex-direction:column;align-items:center;gap:6px;padding:0 8px}
.gh-stat-big{grid-column:1/-1}
.gh-stat-num{font-size:clamp(28px,7vw,44px);line-height:1;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums;color:var(--gh-ink)}
.gh-stat-big .gh-stat-num{font-size:clamp(56px,13vw,72px);color:var(--gh-green-dark)}
.gh-stat-label{font-size:13px;font-weight:600;line-height:1.35;color:var(--gh-muted)}
@media(min-width:768px){
 .gh-stats{padding:4.5rem 1.5rem 0}
 .gh-stats-grid{grid-template-columns:repeat(4,minmax(0,1fr));align-items:end}
 .gh-stat-big{grid-column:auto}
 .gh-stat+.gh-stat{border-left:1px solid var(--gh-line)}
}
</style>
<script>
(function () {
    var angka = document.querySelectorAll('#dalam-angka [data-hitung]');
    if (!angka.length || !('IntersectionObserver' in window)) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var fmt = new Intl.NumberFormat(document.documentElement.lang === 'en' ? 'en-US' : 'id-ID');
    function jalan(el) {
        var akhir = parseInt(el.getAttribute('data-hitung'), 10) || 0, mulai = null, lama = 1600 + Math.min(akhir, 400) * 2;
        function langkah(t) {
            if (mulai === null) mulai = t;
            var p = Math.min((t - mulai) / lama, 1), e = 1 - Math.pow(1 - p, 3);
            el.textContent = fmt.format(Math.round(akhir * e));
            if (p < 1) requestAnimationFrame(langkah);
        }
        requestAnimationFrame(langkah);
    }
    var io = new IntersectionObserver(function (entri) {
        entri.forEach(function (x) {
            if (x.isIntersecting) { io.unobserve(x.target); jalan(x.target); }
        });
    }, { threshold: 0.4 });
    angka.forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.top < window.innerHeight && r.bottom > 0) return; // sudah terlihat saat dimuat: biarkan angka akhir
        el.textContent = '0';
        io.observe(el);
    });
})();
</script>
    @endif
