<x-layouts.app title="Lesson Calendar - Grovehill LMS">
    <section class="mx-auto max-w-4xl px-3 py-4 sm:px-6 sm:py-8 lg:px-8">
        @php
            $monthlyTarget = 8;
            $completedThisMonth = $monthSessions->filter(fn ($s) => $s->status === 'completed')->count();
            $displayCompleted = min($completedThisMonth, $monthlyTarget);
            $monthStatus = match (true) {
                $completedThisMonth === 0 => 'Belum mulai',
                $completedThisMonth < 5   => 'Sedang berjalan',
                $completedThisMonth < $monthlyTarget => 'Hampir selesai',
                default => 'Selesai',
            };
            $monthStatusClass = match ($monthStatus) {
                'Belum mulai'     => 'bg-[var(--gh-cream)] text-[color:var(--gh-body)]',
                'Sedang berjalan' => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
                'Hampir selesai'  => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
                default           => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
            };
        @endphp
        <p class="gh-kicker">Lesson calendar</p>
        <h1 class="mt-2 text-2xl leading-tight sm:text-3xl">Daftar sesi les {{ $student->nickname ?? $student->name }}</h1>

        <nav class="gh-card mt-4 flex items-center justify-between gap-3 p-2 sm:p-3" aria-label="Navigasi bulan sesi">
            <a class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-cream)] text-lg font-black text-[color:var(--gh-green-dark)]" href="{{ route('portal.calendar', ['month' => $previousMonth->format('Y-m')]) }}" aria-label="Bulan sebelumnya">&lt;</a>
            <div class="min-w-0 text-center">
                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Bulan</p>
                <h2 class="truncate text-lg font-black leading-tight text-[color:var(--gh-ink)] sm:text-xl">{{ $selectedMonth->format('F Y') }}</h2>
            </div>
            <a class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-cream)] text-lg font-black text-[color:var(--gh-green-dark)]" href="{{ route('portal.calendar', ['month' => $nextMonth->format('Y-m')]) }}" aria-label="Bulan berikutnya">&gt;</a>
        </nav>

        <div class="gh-card mt-4 grid grid-cols-2 divide-x divide-[var(--gh-line)] overflow-hidden">
            <div class="p-3">
                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Total bulan ini</p>
                <p class="mt-1 text-sm font-black leading-tight text-[color:var(--gh-ink)] sm:text-lg">{{ $displayCompleted }}/{{ $monthlyTarget }} Pertemuan</p>
            </div>
            <div class="p-3">
                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Status</p>
                <span class="gh-pill mt-1 inline-flex px-3 py-1 text-xs font-black {{ $monthStatusClass }}">{{ $monthStatus }}</span>
            </div>
        </div>

        <section class="mt-5">
            <div>
            <div class="mt-3 space-y-2">
            @forelse ($monthSessions as $session)
                <a href="{{ route('portal.sessions.show', $session->session_number) }}" class="gh-card block p-3 transition hover:border-[var(--gh-green)]">
                    <p class="truncate text-sm font-black leading-snug text-[color:var(--gh-ink)] sm:text-base">{{ $session->focus }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">{{ $session->scheduled_at->locale('id')->translatedFormat('l') }} · {{ $session->scheduled_at->format('d M Y') }}</span>
                        @if ($session->mode)
                            @php
                                $modeLabel = strtolower($session->mode);
                                $isOnline = str_contains($modeLabel, 'online') || str_contains($modeLabel, 'zoom');
                            @endphp
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-black uppercase
                                {{ $isOnline ? 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]' : 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]' }}">
                                <span class="inline-block h-1.5 w-1.5 rounded-full {{ $isOnline ? 'bg-[var(--gh-blue)]' : 'bg-[var(--gh-green)]' }}"></span>
                                {{ $isOnline ? $session->mode : 'Kunjungan' }}
                            </span>
                        @endif
                    </div>
                </a>
            @empty
                <article class="gh-card p-5">
                    <h3 class="text-xl">Belum ada sesi bulan ini</h3>
                    <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">Pakai tombol bulan sebelumnya atau berikutnya untuk melihat histori les yang sudah tercatat.</p>
                </article>
            @endforelse
            </div>
        </section>
    </section>
</x-layouts.app>
