@php
    $asPembelajaran = fn ($text) => str_replace(
        ['PERTEMUAN', 'Pertemuan', 'pertemuan'],
        ['PEMBELAJARAN', 'Pembelajaran', 'pembelajaran'],
        (string) $text
    );
@endphp
<x-layouts.app title="Sesi - Grovehill LMS">
    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">


        {{-- Navigator bulan + roller picker --}}
        @include('portal.partials.month-wheel', ['routeName' => 'portal.sessions'])

        <div class="mt-5">
            @if ($sessions->isNotEmpty())
                @php($quizSessionIds = \App\Models\BackendSession::query()->whereIn('id', $sessions->pluck('id'))->where('materi', 'like', '%"quiz"%')->pluck('id')->all())
                <article class="gh-card overflow-hidden">
                    <div class="divide-y divide-[var(--gh-line)]">
                        @foreach ($sessions as $i => $session)
                            <a class="flex items-center gap-3 p-3 transition hover:bg-[var(--gh-cream)]" href="{{ route('portal.sessions.show', $session->session_number) }}">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black {{ $session->status === 'completed' ? 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]' : 'bg-[var(--gh-cream)] text-[color:var(--gh-muted)]' }}">
                                    {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-black text-[color:var(--gh-ink)]">{{ $asPembelajaran($session->focus) }}</span>
                                    <span class="mt-0.5 flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">{{ $session->scheduled_at->format('d M Y') }}</span>
                                        @if ($session->library_items_count > 0)
                                            <span class="gh-pill inline-flex bg-[var(--gh-blue-bg)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-blue-dark)]">📚 {{ $session->library_items_count }} materi Pustaka</span>
                                        @else
                                            <span class="gh-pill inline-flex bg-[var(--gh-cream)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-muted)]">Materi lama</span>
                                        @endif
                                        @if (in_array($session->id, $quizSessionIds))
                                            <span class="gh-pill inline-flex px-2 py-0.5 text-[10px] font-black" style="background:#fff4cc;color:#8a5a00">⚡ Live Quiz</span>
                                        @endif
                                        @if ($session->status === 'completed')
                                            <span class="gh-pill inline-flex bg-[var(--gh-mint)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-green-dark)]">Selesai</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="shrink-0 text-xs font-black text-[color:var(--gh-green-dark)]">Baca &rarr;</span>
                            </a>
                        @endforeach
                    </div>
                </article>
            @else
                <article class="gh-card p-5">
                    <h2 class="text-xl">Belum ada sesi</h2>
                    <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">Belum ada sesi untuk {{ $selectedMonth->locale('id')->translatedFormat('F Y') }}. Coba pilih bulan lain lewat panah di atas.</p>
                </article>
            @endif
        </div>
    </section>
    @include('portal.partials.session-print-picker')
</x-layouts.app>
