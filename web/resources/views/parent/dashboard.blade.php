<x-layouts.app title="Ruang Orang Tua / Wali - Grovehill LMS" :parent-dashboard="true">
    <style>.gh-parent-dashboard,.gh-parent-dashboard [id]{scroll-margin-top:90px}.gh-parent-dashboard .gh-card{overflow-wrap:anywhere}</style>
    <section class="gh-parent-dashboard mx-auto max-w-7xl gh-portal-boxed px-3 py-5 sm:px-6 sm:py-10 lg:px-8" id="ringkasan">
        <section class="gh-band-blue relative overflow-hidden rounded-[24px] p-5 sm:p-8"><span class="gh-confetti green right-8 top-8 h-7 w-7 rotate-12" aria-hidden="true"></span><span class="gh-confetti yellow bottom-8 right-24 h-5 w-5 -rotate-12" aria-hidden="true"></span><div><p class="gh-kicker text-[color:var(--gh-blue-dark)]">Ruang Orang Tua / Wali</p><h1 class="mt-2 text-3xl leading-tight sm:text-4xl xl:text-5xl break-words">{{ $student->name }}</h1><p class="mt-2 text-sm text-[color:var(--gh-body)]">Selamat datang{{ $student->guardian_name ? ', '.$student->guardian_name : '' }}. Ikuti kemampuan yang berkembang dan langkah belajar berikutnya di sini.</p><div class="mt-3 flex flex-wrap gap-2"><span class="gh-pill bg-white px-3 py-1 text-xs font-black text-[color:var(--gh-blue-dark)]">{{ $student->program === 'classroom' ? 'Les Classroom' : ($student->program === 'privat' ? 'Les Privat' : 'Program belum tercatat') }}</span>@if($student->package)<span class="gh-pill bg-white px-3 py-1 text-xs font-black text-[color:var(--gh-blue-dark)]">{{ $student->package }}</span>@endif<span class="gh-pill bg-white px-3 py-1 text-xs font-black text-[color:var(--gh-blue-dark)]">{{ $cefr ? 'CEFR '.$cefr : 'CEFR belum dinilai' }}</span></div><button type="button" class="gh-btn-green gh-story-launch px-5 py-3 text-sm" data-story-launch hidden>Lihat rekap {{ $recapLabel }} ↗</button></div></section>
        <section class="mt-4 grid grid-cols-3 gap-2 sm:gap-3" aria-label="Administrasi belajar">
            @foreach([['parent.plan','Rencana belajar'],['parent.billing','Pembayaran'],['parent.reports','Laporan']] as [$routeName,$label])
                <a class="gh-card flex items-center justify-center gap-2 p-3 text-center text-xs sm:text-sm font-black text-[color:var(--gh-green-dark)]" href="{{ route($routeName) }}"><span class="min-w-0 break-words">{{ $label }}</span><span class="hidden sm:inline" aria-hidden="true">→</span></a>
            @endforeach
        </section>
        @php
            $selectedRecapMonth = $recapPeriod->format('Y-m');
            $previousRecapMonth = collect(array_keys($recapOptions))->filter(fn($month)=>$month < $selectedRecapMonth)->sort()->last();
            $nextRecapMonth = collect(array_keys($recapOptions))->filter(fn($month)=>$month > $selectedRecapMonth)->sort()->first();
        @endphp
        <nav class="gh-recap-month-picker" aria-label="Pilih bulan rekap" data-recap-month-picker>
            @if($previousRecapMonth)
                <a href="{{ route('parent.dashboard',['month'=>$previousRecapMonth]) }}#ringkasan" aria-label="Rekap sebelumnya: {{ $recapOptions[$previousRecapMonth] }}" data-recap-month-previous><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14 6-6 6 6 6"/></svg></a>
            @else
                <button type="button" disabled aria-label="Tidak ada bulan rekap sebelumnya"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14 6-6 6 6 6"/></svg></button>
            @endif
            <span class="gh-recap-month-label" aria-live="polite">{{ $recapLabel }}</span>
            @if($nextRecapMonth)
                <a href="{{ route('parent.dashboard',['month'=>$nextRecapMonth]) }}#ringkasan" aria-label="Rekap berikutnya: {{ $recapOptions[$nextRecapMonth] }}" data-recap-month-next><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m10 6 6 6-6 6"/></svg></a>
            @else
                <button type="button" disabled aria-label="Tidak ada bulan rekap berikutnya"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m10 6 6 6-6 6"/></svg></button>
            @endif
        </nav>
        <style>.gh-recap-month-picker{display:grid;grid-template-columns:44px minmax(0,1fr) 44px;align-items:center;gap:8px;width:100%;max-width:340px;margin:16px auto 0}.gh-recap-month-picker a,.gh-recap-month-picker button{display:grid;place-items:center;width:44px;height:44px;border:0;border-radius:50%;background:transparent;color:var(--gh-green-dark);cursor:pointer}.gh-recap-month-picker a:hover{background:var(--gh-mint)}.gh-recap-month-picker button:disabled{opacity:.3;cursor:default}.gh-recap-month-picker a:focus-visible{outline:2px solid var(--gh-green);outline-offset:2px}.gh-recap-month-label{min-width:0;text-align:center;color:var(--gh-ink);font:800 15px/1.4 Nunito,sans-serif}</style>
        @include('parent.story', $monthlyStory)
        <p class="my-4 text-xs leading-5 text-[color:var(--gh-muted)]">Slide menampilkan rekap {{ $recapLabel }}. Ringkasan dashboard di bawah memakai catatan terkini. Tanda — berarti belum ada data penilaian, bukan nilai nol.</p>
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <section class="gh-card p-4 sm:p-5"><h2 class="text-xs font-black text-[color:var(--gh-muted)]">Level CEFR</h2><strong class="mt-2 block text-2xl font-black text-[color:var(--gh-ink)]">{{ $cefr ?? '—' }}</strong><small class="mt-2 block text-xs text-[color:var(--gh-muted)]">{{ $cefrSource ?? 'Menunggu penilaian instruktur' }}</small></section>
            <section class="gh-card p-4 sm:p-5"><h2 class="text-xs font-black text-[color:var(--gh-muted)]">Perkiraan kosakata</h2><strong class="mt-2 block text-2xl font-black text-[color:var(--gh-ink)]">{{ isset($profile->vocabulary_estimate) ? number_format($profile->vocabulary_estimate, 0, ',', '.').(($profile->vocabulary_is_lower_bound ?? false) ? '+' : '') : '—' }}</strong><small class="mt-2 block text-xs text-[color:var(--gh-muted)]">{{ isset($profile->vocabulary_estimate) ? 'Kata · berdasarkan penilaian instruktur' : 'Jumlah kata belum dinilai' }}@if($profile->vocabulary_assessed_on ?? null)<br>{{ \Carbon\Carbon::parse($profile->vocabulary_assessed_on)->translatedFormat('d M Y') }}@endif</small></section>
            <section class="gh-card p-4 sm:p-5"><h2 class="text-xs font-black text-[color:var(--gh-muted)]">Lama belajar tercatat</h2><strong class="mt-2 block text-xl font-black text-[color:var(--gh-ink)]">{{ $duration ?? '—' }}</strong><small class="mt-2 block text-xs text-[color:var(--gh-muted)]">{{ $startedOn ? $startSource.' · '.$startedOn->translatedFormat('d M Y') : 'Tanggal mulai belum tercatat' }}</small></section>
            <section class="gh-card p-4 sm:p-5"><h2 class="text-xs font-black text-[color:var(--gh-muted)]">Sesi berstatus selesai</h2><strong class="mt-2 block text-2xl font-black text-[color:var(--gh-ink)]">{{ $completedCount ?? '—' }}</strong><small class="mt-2 block text-xs text-[color:var(--gh-muted)]">{{ $completedCount !== null ? 'Sesuai status sesi yang tercatat' : 'Belum ada catatan sesi' }}</small></section>
        </div>
        @include('parent.learning-history')
        @if($profile->summary ?? null)<section class="gh-card mt-4 min-w-0 p-4 sm:p-5"><h3 class="mb-3 text-base leading-tight sm:text-lg">Ringkasan instruktur</h3><p class="whitespace-pre-line break-words text-sm leading-6 text-[color:var(--gh-body)]">{{ $profile->summary }}</p></section>@endif
        <section class="mt-6" id="profil"><div class="mb-4 flex items-start justify-between gap-3"><div><h2 class="text-xl leading-tight">Profil anak</h2><p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">Informasi yang tercatat pada akun belajar.</p></div></div><div class="grid gap-4 xl:grid-cols-2"><div class="gh-card min-w-0 p-4 sm:p-5"><dl class="grid grid-cols-2 gap-4">
            @foreach(['Nama lengkap' => $student->name, 'Nama panggilan' => $student->nickname, 'Orang tua / wali' => $student->guardian_name, 'Usia' => $student->age ? $student->age.' tahun' : null, 'Email akun' => $student->email, 'Domisili' => $student->domicile, 'Program / kelas' => $student->package, 'Instruktur' => $student->instructor_name] as $label => $value)<div><dt class="text-xs text-[color:var(--gh-muted)]">{{ $label }}</dt><dd class="mt-1 break-words text-sm font-black text-[color:var(--gh-ink)]">{{ filled($value) ? $value : 'Belum tercatat' }}</dd></div>@endforeach
        </dl></div><div class="gh-card min-w-0 p-4 sm:p-5"><h3 class="mb-3 text-base leading-tight sm:text-lg">Mendampingi proses belajar</h3><p class="mt-2 text-sm text-[color:var(--gh-muted)]">Ada perkembangan yang ingin dibahas atau data anak yang perlu diperbarui? Hubungi instruktur untuk meninjaunya bersama.</p><a class="gh-btn-green inline-flex items-center justify-center px-5 py-3 text-sm " style="margin-top:20px" href="{{ $contact['url'] }}" target="_blank" rel="noopener">Hubungi {{ $contact['name'] ?: 'instruktur' }} ↗</a><div class="mt-4 rounded-[16px] bg-[var(--gh-mint)] p-4 text-sm text-[color:var(--gh-green-dark)]">Halaman ini khusus untuk memantau perkembangan dan laporan belajar anak.</div></div></div></section>
    </section>
    <style>
        /* Sama seperti halaman baca Pustaka: header dan menu bawah menyingkir saat
           menggulir ke bawah, kembali saat menggulir ke atas. Foxy ikut berjalan keluar
           karena membaca kelas gh-reading-down pada body. */
        body.gh-article-reader > header.gh-nav,
        body.gh-article-reader .gh-bottom-nav {
            transition:transform .24s cubic-bezier(.22,.61,.36,1), visibility 0s;
            will-change:transform;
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
        @media (prefers-reduced-motion:reduce) {
            body.gh-article-reader > header.gh-nav,
            body.gh-article-reader .gh-bottom-nav { transition:none !important; }
        }
    </style>
    <script>
    (() => {
        const body = document.body;
        const main = document.querySelector('body > main');
        const page = document.scrollingElement || document.documentElement;
        // Dipasang langsung (bukan menunggu DOMContentLoaded) supaya Foxy, yang dimuat
        // dengan defer, sudah melihat kelas ini saat menentukan mode jalannya.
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
            // Abaikan gulir di dalam dialog rekap, dropdown, atau tabel yang bisa digeser.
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
            if (event.target.closest('header.gh-nav, .gh-bottom-nav')) showControls();
        });
    })();
    </script>
</x-layouts.app>
