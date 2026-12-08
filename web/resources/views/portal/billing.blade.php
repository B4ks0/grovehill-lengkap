<x-layouts.app title="Billing - Grovehill LMS">
    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">


        {{-- Info total --}}
        @if ($invoices->total() > 0)
            <p class="mt-3 text-xs text-[color:var(--gh-muted)]">
                {{ $invoices->total() }} tagihan
                @if ($invoices->lastPage() > 1)
                    · Halaman {{ $invoices->currentPage() }} dari {{ $invoices->lastPage() }}
                @endif
            </p>
        @endif

        <div class="mt-3 space-y-3">
            @forelse ($invoices as $invoice)
                @php
                    $statusLabel = match($invoice->status) {
                        'lunas', 'paid' => 'Lunas',
                        'sebagian', 'partial' => 'Sebagian',
                        default => 'Belum lunas',
                    };
                    $statusClass = match($invoice->status) {
                        'lunas', 'paid' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
                        'sebagian', 'partial' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
                        default => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
                    };
                @endphp

                <article class="gh-card p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">{{ $invoice->package_label }}</p>
                            <h2 class="mt-1 text-lg font-black text-[color:var(--gh-ink)]">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</h2>
                            <p class="mt-1 text-xs font-bold text-[color:var(--gh-muted)]">{{ $invoice->invoice_number }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <span class="gh-pill {{ $statusClass }} px-3 py-1 text-[11px] font-black">{{ $statusLabel }}</span>
                            <a class="gh-btn-blue px-3 py-2 text-xs" href="{{ route('portal.billing.show', $invoice) }}">Detail</a>
                        </div>
                    </div>
                </article>
            @empty
                <article class="gh-card p-5 text-center">
                    <h2 class="text-lg font-black text-[color:var(--gh-ink)]">Belum ada tagihan</h2>
                    <p class="mt-1 text-sm text-[color:var(--gh-muted)]">Tagihan akan muncul setelah admin menerbitkan informasi pembayaran.</p>
                </article>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($invoices->lastPage() > 1)
            <div class="mt-5 flex items-center justify-between gap-3">
                {{-- Prev --}}
                @if ($invoices->onFirstPage())
                    <span class="gh-pill cursor-not-allowed bg-[var(--gh-line)] px-4 py-2 text-xs font-black text-[color:var(--gh-muted)]">← Sebelumnya</span>
                @else
                    <a href="{{ $invoices->previousPageUrl() }}" class="gh-pill bg-[var(--gh-cream)] px-4 py-2 text-xs font-black text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]">← Sebelumnya</a>
                @endif

                {{-- Page numbers --}}
                <div class="flex items-center gap-1">
                    @for ($p = 1; $p <= $invoices->lastPage(); $p++)
                        @if ($p === $invoices->currentPage())
                            <span class="gh-pill bg-[var(--gh-green)] px-3 py-2 text-xs font-black text-white">{{ $p }}</span>
                        @else
                            <a href="{{ $invoices->url($p) }}" class="gh-pill bg-[var(--gh-cream)] px-3 py-2 text-xs font-black text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]">{{ $p }}</a>
                        @endif
                    @endfor
                </div>

                {{-- Next --}}
                @if ($invoices->hasMorePages())
                    <a href="{{ $invoices->nextPageUrl() }}" class="gh-pill bg-[var(--gh-cream)] px-4 py-2 text-xs font-black text-[color:var(--gh-ink)] hover:bg-[var(--gh-mint)]">Berikutnya →</a>
                @else
                    <span class="gh-pill cursor-not-allowed bg-[var(--gh-line)] px-4 py-2 text-xs font-black text-[color:var(--gh-muted)]">Berikutnya →</span>
                @endif
            </div>
        @endif
    </section>
</x-layouts.app>
