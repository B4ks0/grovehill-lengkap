<x-layouts.app :parent-dashboard="true" title="Detail Tagihan - Grovehill LMS">
    @php
        $amount = (int) ($backendPayment->jumlah ?? $invoice->amount);
        $paidAmount = (int) ($backendPayment->jumlah_dibayar ?? $invoice->paid_amount);
        $balance = max(0, $amount - $paidAmount);
        $statusLabel = match($backendPayment->status ?? $invoice->status) {
            'lunas', 'paid' => 'Lunas',
            'sebagian', 'partial' => 'Sebagian',
            default => 'Belum lunas',
        };
        $statusClass = match($backendPayment->status ?? $invoice->status) {
            'lunas', 'paid' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
            'sebagian', 'partial' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
            default => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
        };
        $paidOn = $backendPayment->tanggal_bayar
            ? \Carbon\Carbon::parse($backendPayment->tanggal_bayar)->format('d M Y')
            : '-';
    @endphp

    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <a class="text-sm font-black text-[color:var(--gh-green-dark)]" href="{{ route('parent.billing') }}">&lt; Pembayaran</a>

        <div class="mt-4 flex items-start justify-between gap-3">
            <div>
                <p class="gh-kicker">{{ $invoice->invoice_number }}</p>
                <h1 class="mt-2 text-2xl leading-tight sm:text-3xl">{{ $invoice->package_label }}</h1>
            </div>
            <span class="gh-pill {{ $statusClass }} shrink-0 px-3 py-1 text-[11px] font-black">{{ $statusLabel }}</span>
        </div>

        @if($invoice->billing_package_id)
        <p style="margin-top:12px;font-size:13px;line-height:1.6">{{ $invoice->package_period }} · {{ $invoice->used_sessions }}/{{ $invoice->session_quota }} pertemuan terpakai. Sisa jatah tetap berlaku lintas bulan.
        <a style="color:var(--gh-green-dark);text-decoration:underline" href="{{ route('parent.billing',['package'=>$invoice->billing_package_id]) }}">Lihat sesi paket</a></p>
        @endif
        <article class="gh-card mt-4 overflow-hidden">
            <div class="grid grid-cols-3 border-b border-[var(--gh-line)] text-center text-sm">
                <div class="p-3">
                    <span class="block font-black text-[color:var(--gh-ink)]">Rp {{ number_format($amount, 0, ',', '.') }}</span>
                    <span class="text-xs text-[color:var(--gh-muted)]">Total</span>
                </div>
                <div class="border-x border-[var(--gh-line)] p-3">
                    <span class="block font-black text-[color:var(--gh-ink)]">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                    <span class="text-xs text-[color:var(--gh-muted)]">Dibayar</span>
                </div>
                <div class="p-3">
                    <span class="block font-black text-[color:var(--gh-ink)]">Rp {{ number_format($balance, 0, ',', '.') }}</span>
                    <span class="text-xs text-[color:var(--gh-muted)]">Sisa</span>
                </div>
            </div>

            <div class="space-y-3 p-4 text-sm">
                <div class="grid grid-cols-[120px_1fr] gap-3">
                    <span class="font-black text-[color:var(--gh-muted)]">Siswa</span>
                    <span class="font-bold text-[color:var(--gh-ink)]">{{ $backendPayment->backend_student_name ?? $student->name }}</span>
                </div>
                <div class="grid grid-cols-[120px_1fr] gap-3">
                    <span class="font-black text-[color:var(--gh-muted)]">Wali</span>
                    <span class="text-[color:var(--gh-body)]">{{ $backendPayment->backend_guardian_name ?: '-' }}</span>
                </div>
                <div class="grid grid-cols-[120px_1fr] gap-3">
                    <span class="font-black text-[color:var(--gh-muted)]">Tanggal bayar</span>
                    <span class="text-[color:var(--gh-body)]">{{ $paidOn }}</span>
                </div>
                <div class="grid grid-cols-[120px_1fr] gap-3">
                    <span class="font-black text-[color:var(--gh-muted)]">Metode</span>
                    <span class="text-[color:var(--gh-body)]">{{ $backendPayment->via ?: '-' }}</span>
                </div>
                <div class="grid grid-cols-[120px_1fr] gap-3">
                    <span class="font-black text-[color:var(--gh-muted)]">Pembayar</span>
                    <span class="text-[color:var(--gh-body)]">{{ $backendPayment->nama_pembayar ?: '-' }}</span>
                </div>
                <div class="grid grid-cols-[120px_1fr] gap-3">
                    <span class="font-black text-[color:var(--gh-muted)]">Transfer</span>
                    <span class="text-[color:var(--gh-body)]">{{ $backendPayment->bank_asal ?: '-' }} ke {{ $backendPayment->bank_tujuan ?: '-' }}</span>
                </div>
                @if ($backendPayment->catatan)
                    <div class="grid grid-cols-[120px_1fr] gap-3">
                        <span class="font-black text-[color:var(--gh-muted)]">Catatan</span>
                        <span class="text-[color:var(--gh-body)]">{{ $backendPayment->catatan }}</span>
                    </div>
                @endif
            </div>
        </article>

        <div class="mt-4 space-y-2">
            {{-- Invoice --}}
            <div class="flex gap-2">
                <a class="gh-btn-blue flex flex-1 items-center justify-center gap-2 px-4 py-3 text-sm"
                   href="{{ route('parent.billing.invoice.pdf', $invoice) }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Invoice PDF
                </a>
                <button onclick="ghShare('{{ route('parent.billing.invoice.pdf', $invoice) }}', 'Invoice {{ $invoice->package_label }}')"
                        class="flex items-center justify-center gap-1 rounded-full border border-[var(--gh-line)] px-4 py-3 text-sm font-black text-[color:var(--gh-body)]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z"/></svg>
                    Bagikan
                </button>
            </div>

            {{-- Bukti Pembayaran --}}
            @if ($paidAmount > 0)
            <div class="flex gap-2">
                <a class="gh-btn-green flex flex-1 items-center justify-center gap-2 px-4 py-3 text-sm"
                   href="{{ route('parent.billing.receipt.pdf', $invoice) }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Bukti Pembayaran PDF
                </a>
                <button onclick="ghShare('{{ route('parent.billing.receipt.pdf', $invoice) }}', 'Bukti Pembayaran {{ $invoice->package_label }}')"
                        class="flex items-center justify-center gap-1 rounded-full border border-[var(--gh-line)] px-4 py-3 text-sm font-black text-[color:var(--gh-body)]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z"/></svg>
                    Bagikan
                </button>
            </div>
            @endif
        </div>

        <script>
        async function ghShare(pdfUrl, title) {
            try {
                // Try sharing the actual PDF file
                const res = await fetch(pdfUrl);
                const blob = await res.blob();
                const file = new File([blob], title.replace(/\s+/g, '-') + '.pdf', { type: 'application/pdf' });

                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({ files: [file], title: title });
                } else if (navigator.share) {
                    // Fallback: share URL
                    await navigator.share({ title: title, url: pdfUrl });
                } else {
                    // Fallback: copy URL
                    await navigator.clipboard.writeText(pdfUrl);
                    alert('Link disalin ke clipboard!');
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    // Last fallback: open in new tab
                    window.open(pdfUrl, '_blank');
                }
            }
        }
        </script>

        @if ($backendReceiptUrl)
            <article class="gh-card mt-4 p-4">
                <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Bukti transfer</p>
                <a class="mt-3 inline-block" href="{{ $backendReceiptUrl }}" target="_blank">
                    <img src="{{ $backendReceiptUrl }}" alt="Bukti transfer" loading="lazy"
                         class="rounded-2xl border border-[var(--gh-line)]"
                         style="max-height:220px;max-width:100%;width:auto;object-fit:contain;">
                </a>
                <a class="mt-2 inline-block text-sm font-black text-[color:var(--gh-blue-dark)]" href="{{ $backendReceiptUrl }}" target="_blank">Buka bukti transfer</a>
            </article>
        @endif
    </section>
</x-layouts.app>
