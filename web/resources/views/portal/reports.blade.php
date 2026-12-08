<x-layouts.app title="Laporan - Grovehill LMS">
    <style>
        .report-route-loading {
            position: fixed;
            inset: 0;
            z-index: 2147483647;
            display: grid;
            place-items: center;
            background: #fff;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity .32s ease, visibility 0s linear .32s;
        }
        .report-route-loading.is-visible {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transition: opacity .32s ease, visibility 0s;
        }
        .report-route-squircle {
            width: 54px;
            height: 54px;
            border-radius: 18px;
            background: #54b948;
            animation: report-route-spin .9s linear infinite, report-route-color 1.5s steps(1, end) infinite;
        }
        @keyframes report-route-spin {
            to { transform: rotate(360deg); }
        }
        @keyframes report-route-color {
            0%, 33% { background: #54b948; }
            34%, 66% { background: #29a9df; }
            67%, 100% { background: #f5b61e; }
        }
    </style>

    <div class="report-route-loading" id="report-route-loading" aria-hidden="true">
        <div class="report-route-squircle"></div>
    </div>
    {{-- Langsung tampilkan overlay jika datang dari back button report-view --}}
    <script>
        try {
            if (sessionStorage.getItem('ghReportBackLoading')) {
                document.getElementById('report-route-loading').classList.add('is-visible');
            }
        } catch(e) {}
    </script>

    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">


        <div class="space-y-3">
            @forelse ($reports as $report)
                <a href="{{ route('portal.reports.view', $report) }}"
                   class="report-open-link gh-card flex items-center justify-between gap-3 p-4 transition hover:border-[var(--gh-green)]">
                    <div class="min-w-0">
                        <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">{{ $report->period_month }} {{ $report->period_year }}</p>
                        <p class="mt-1 font-black text-[color:var(--gh-ink)]">{{ $report->title }}</p>
                        <div class="mt-1 flex flex-wrap gap-2 text-xs text-[color:var(--gh-muted)]">
                            <span>CEFR {{ $report->cefr_level }}</span>
                            @if ($report->target_level)
                                <span>→ Target {{ $report->target_level }}</span>
                            @endif
                            @if ($report->final_grade)
                                <span>· Grade {{ $report->final_grade }}</span>
                            @endif
                        </div>
                    </div>
                    <span class="gh-pill shrink-0 bg-[var(--gh-blue-bg)] px-3 py-2 text-xs font-black text-[color:var(--gh-blue-dark)]">Buka →</span>
                </a>
            @empty
                <div class="gh-card p-8 text-center">
                    <p class="text-2xl">📋</p>
                    <p class="mt-2 font-black text-[color:var(--gh-ink)]">Belum ada laporan</p>
                    <p class="mt-1 text-sm text-[color:var(--gh-muted)]">Laporan progress akan tampil setelah instruktur menerbitkan laporan.</p>
                </div>
            @endforelse
        </div>
    </section>

    <script>
        (() => {
            const loader = document.getElementById('report-route-loading');
            const links  = document.querySelectorAll('.report-open-link');
            let loading  = false;

            // ── Masuk dari back button report-view: fade in lalu fade out overlay ──
            (() => {
                let startedAt = null;
                try {
                    const raw = sessionStorage.getItem('ghReportBackLoading');
                    if (raw) { startedAt = parseInt(raw, 10); sessionStorage.removeItem('ghReportBackLoading'); }
                } catch (e) {}

                if (!startedAt) return;

                // Overlay sudah visible dari CSS (opacity:1 awal) → fade out setelah sedikit delay
                loader.classList.add('is-visible');
                const elapsed   = Date.now() - startedAt;
                const remaining = Math.max(150, 900 - elapsed);
                window.setTimeout(() => {
                    loader.classList.remove('is-visible');
                }, remaining);
            })();

            // ── Klik buka detail laporan: fade in overlay lalu navigasi ──
            links.forEach((link) => {
                link.addEventListener('click', (event) => {
                    if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                    event.preventDefault();
                    if (loading) return;

                    loading = true;
                    try { sessionStorage.setItem('ghReportEntryLoading', String(Date.now())); } catch (error) {}

                    loader.classList.add('is-visible');
                    window.setTimeout(() => { window.location.href = link.href; }, 320);
                });
            });
        })();
    </script>
</x-layouts.app>
