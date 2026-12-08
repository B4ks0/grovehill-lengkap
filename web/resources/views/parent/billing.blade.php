<x-layouts.app :parent-dashboard="true" title="Pembayaran - Grovehill LMS">
    <style>
        .billing-table-page{max-width:640px;margin:auto;padding:16px 16px calc(150px + env(safe-area-inset-bottom,0px))}
        .monthly-billing-table{width:100%;table-layout:fixed;border-collapse:collapse;font-size:12px;color:var(--gh-ink)}
        .monthly-billing-table th{padding:8px 0;text-align:left;font-size:11px;font-weight:700;color:var(--gh-muted);border-bottom:1px solid var(--gh-line,#e5e7eb)}
        .monthly-billing-table td{padding:0;height:48px;border-bottom:1px solid var(--gh-line,#e5e7eb);overflow-wrap:anywhere}
        .monthly-billing-table th:first-child,.monthly-billing-table td:first-child{width:64px;text-align:left;font-size:11px;padding:0 3px;font-variant-numeric:tabular-nums}
        .monthly-billing-table th:nth-child(3),.monthly-billing-table td:nth-child(3){width:88px;text-align:right;white-space:normal;padding-right:6px;font-size:12px;font-variant-numeric:tabular-nums}
        .monthly-billing-table th:last-child,.monthly-billing-table td:last-child{width:52px;text-align:right}
        .monthly-billing-table a{display:inline-flex;align-items:center;justify-content:flex-end;min-height:44px;min-width:48px;color:var(--gh-green-dark);font-size:12px;font-weight:700;text-decoration:underline;text-underline-offset:3px}
        .billing-table-empty{padding:24px 0!important;line-height:1.7;color:var(--gh-muted);font-size:13px;text-align:left!important;white-space:normal!important}
        .billing-table-pages{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:16px;font-size:12px;color:var(--gh-muted)}
        .billing-table-pages a,.billing-table-pages [aria-disabled]{display:grid;place-items:center;width:36px;height:36px;border:1px solid var(--gh-line,#e5e7eb);border-radius:10px;color:var(--gh-ink);font-size:20px;text-decoration:none}
        .billing-table-pages [aria-disabled]{opacity:.35}
        @media(max-height:600px){.monthly-billing-table td{height:44px}.billing-table-page{padding-top:12px}.billing-table-pages{margin-top:12px}}
    </style>
    <section class="billing-table-page">
        <p style="font-size:12px;line-height:1.6;color:var(--gh-muted);margin:0 0 12px">Pembayaran mengikuti paket pertemuan yang dimulai dari sesi belajar. Sisa jatah tetap berlaku saat bulan berganti.</p>
        <table class="monthly-billing-table" aria-label="Paket dan pembayaran">
            <thead><tr><th scope="col">Referensi</th><th scope="col">Paket / mulai</th><th scope="col">Biaya</th><th scope="col">Detail</th></tr></thead>
            <tbody>
                @forelse($billingRows as $row)
                    <tr data-package-id="{{ $row->package_id }}">
                        <td>{{ $row->reference }}</td>
                        <td><strong>{{ $row->display_title }}</strong><br><span style="font-size:11px;color:var(--gh-muted)">{{ $row->period_label }}</span></td>
                        <td>@if($row->free_label){{ $row->free_label }}@else Rp {{ number_format($row->amount,0,',','.') }}@endif</td>
                        <td><a href="{{ $row->invoice_id && !$row->free_label ? route('parent.billing.show',$row->invoice_id) : route('parent.billing',['package'=>$row->package_id]) }}" aria-label="Detail {{ $row->display_title }}">Detail ↗</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="billing-table-empty">Paket akan muncul setelah sesi belajar pertama dijadwalkan. Kuota dan biaya mengikuti pengaturan instruktur.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($billingRows->hasPages())
            <nav class="billing-table-pages" aria-label="Halaman pembayaran">
                @if($billingRows->onFirstPage())<span aria-disabled="true">‹</span>@else<a href="{{ $billingRows->previousPageUrl() }}" aria-label="Sebelumnya">‹</a>@endif
                <span>{{ $billingRows->currentPage() }} / {{ $billingRows->lastPage() }}</span>
                @if($billingRows->hasMorePages())<a href="{{ $billingRows->nextPageUrl() }}" aria-label="Berikutnya">›</a>@else<span aria-disabled="true">›</span>@endif
            </nav>
        @endif
    </section>
    @include('parent.back-ball')
</x-layouts.app>
