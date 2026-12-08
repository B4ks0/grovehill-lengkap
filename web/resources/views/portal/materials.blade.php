<x-layouts.app title="Sesi - Grovehill LMS">
    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <p class="gh-kicker">Personal materials</p>
        <h1 class="mt-2 text-2xl leading-tight sm:text-3xl">Sesi {{ $student->nickname ?? $student->name }}</h1>

        {{-- Month nav --}}
        <nav class="gh-card mt-4 flex items-center justify-between gap-3 p-2 sm:p-3">
            <a class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-cream)] text-lg font-black text-[color:var(--gh-green-dark)]"
               href="{{ route('portal.materials', ['month' => $previousMonth->format('Y-m')]) }}"
               onclick="return ghNavigateWithLoader(event, '{{ route('portal.materials', ['month' => $previousMonth->format('Y-m')]) }}')">&lt;</a>
            <div class="text-center">
                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Bulan</p>
                <p class="text-lg font-black text-[color:var(--gh-ink)]">{{ $selectedMonth->locale('id')->translatedFormat('F Y') }}</p>
            </div>
            <a class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[var(--gh-cream)] text-lg font-black text-[color:var(--gh-green-dark)]"
               href="{{ route('portal.materials', ['month' => $nextMonth->format('Y-m')]) }}"
               onclick="return ghNavigateWithLoader(event, '{{ route('portal.materials', ['month' => $nextMonth->format('Y-m')]) }}')">&gt;</a>
        </nav>

        <div class="mt-4 space-y-4">
            @forelse ($materials as $material)
                <article class="gh-card overflow-hidden p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="gh-pill bg-[var(--gh-mint)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-green-dark)]">
                            {{ $material->skill_focus }}
                        </span>
                        <span class="text-xs text-[color:var(--gh-muted)]">{{ $material->estimated_minutes }} menit</span>
                    </div>
                    <h2 class="mt-2 text-lg font-black text-[color:var(--gh-ink)]">{{ $material->title }}</h2>
                    @if ($material->instructor_name)
                        <p class="mt-1 text-xs text-[color:var(--gh-muted)]">dari {{ $material->instructor_name }}</p>
                    @endif
                    <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">{{ $material->summary }}</p>

                    <a href="{{ route('portal.materials.show', $material) }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.materials.show', $material) }}')"
                       class="gh-btn-green mt-3 inline-flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm">
                        Cek sesi
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </article>
            @empty
                <div class="py-10 text-center">
                    <p class="text-2xl">📚</p>
                    <p class="mt-2 font-black text-[color:var(--gh-ink)]">Belum ada sesi bulan ini</p>
                    <p class="mt-1 text-sm text-[color:var(--gh-muted)]">Coba bulan lain atau tunggu teacher publish sesi baru.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.app>
