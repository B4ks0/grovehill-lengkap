<x-layouts.app :parent-dashboard="true" title="Laporan - Grovehill LMS">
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

    <style>
        .report-table-page{max-width:640px;margin:auto;padding:16px 16px calc(150px + env(safe-area-inset-bottom,0px))}
        .monthly-report-table{width:100%;table-layout:fixed;border-collapse:collapse;font-size:14px;color:var(--gh-ink)}
        .monthly-report-table th{padding:8px 0;text-align:left;font-size:11px;font-weight:700;color:var(--gh-muted);border-bottom:1px solid var(--gh-line,#e5e7eb)}
        .monthly-report-table td{padding:0;height:48px;border-bottom:1px solid var(--gh-line,#e5e7eb);overflow-wrap:anywhere}
        .monthly-report-table th:first-child,.monthly-report-table td:first-child{width:98px;text-align:left;font-size:11px;font-variant-numeric:tabular-nums}
        .monthly-report-table th:last-child,.monthly-report-table td:last-child{width:76px;text-align:right}
        .monthly-report-table a{display:inline-flex;align-items:center;justify-content:flex-end;min-height:44px;min-width:64px;color:var(--gh-green-dark);font-size:13px;font-weight:700;text-decoration:underline;text-underline-offset:3px}
        .report-table-empty{padding:24px 0!important;line-height:1.7;color:var(--gh-muted);font-size:13px;text-align:left!important}
        .gh-monthly-report-pages{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:16px;font-size:12px;color:var(--gh-muted)}
        .gh-monthly-report-pages a,.gh-monthly-report-pages [aria-disabled]{display:grid;place-items:center;width:36px;height:36px;border:1px solid var(--gh-line,#e5e7eb);border-radius:10px;color:var(--gh-ink);font-size:20px;text-decoration:none}
        .gh-monthly-report-pages [aria-disabled]{opacity:.35}
        @media(max-height:600px){.monthly-report-table td{height:44px}.report-table-page{padding-top:12px}.gh-monthly-report-pages{margin-top:12px}}
    </style>
    <section class="report-table-page">
        <table class="monthly-report-table" data-monthly-reports aria-label="Laporan belajar bulanan">
            <thead><tr><th scope="col">Kode referensi</th><th scope="col">Bulan</th><th scope="col">Laporan</th></tr></thead>
            <tbody>
                @forelse ($monthlyReports as $report)
                    <tr data-monthly-report="{{ $report['period'] }}">
                        <td>GH-{{ $student->id }}-{{ str_replace('-', '', $report['period']) }}</td>
                        <td>{{ $report['label'] }}</td>
                        <td><a class="report-open-link" href="{{ route('parent.wrapped.print', ['month'=>$report['period'], 'from'=>'reports','report_page'=>$monthlyReports->currentPage()]) }}" aria-label="Buka PDF laporan {{ $report['label'] }}">PDF ↗</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="report-table-empty">Belum ada laporan bulanan. Laporan akan tampil setelah rekap bulan yang sudah selesai tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($monthlyReports->hasPages())
            <nav class="gh-monthly-report-pages" aria-label="Halaman laporan">
                @if($monthlyReports->onFirstPage())<span aria-disabled="true">‹</span>@else<a class="report-open-link" href="{{ $monthlyReports->previousPageUrl() }}" aria-label="Halaman sebelumnya">‹</a>@endif
                <span>{{ $monthlyReports->currentPage() }} / {{ $monthlyReports->lastPage() }}</span>
                @if($monthlyReports->hasMorePages())<a class="report-open-link" href="{{ $monthlyReports->nextPageUrl() }}" aria-label="Halaman berikutnya">›</a>@else<span aria-disabled="true">›</span>@endif
            </nav>
        @endif
    </section>

    <script>
        (() => {
            const loader = document.getElementById('report-route-loading');
            const links  = document.querySelectorAll('.report-open-link');
            let loading  = false;
            window.addEventListener('pageshow',()=>{loading=false;loader.classList.remove('is-visible');});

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
    @include('parent.back-ball')
</x-layouts.app>
