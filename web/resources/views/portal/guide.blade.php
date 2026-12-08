<x-layouts.app title="Panduan Penggunaan - Grovehill LMS">
    @php
        $studentName = trim((string) ($student->nickname ?: $student->name));
        $toneClasses = [
            'blue' => [
                'badge' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
                'ring' => 'border-l-[var(--gh-blue)]',
                'arrow' => 'text-[color:var(--gh-blue-dark)]',
            ],
            'green' => [
                'badge' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
                'ring' => 'border-l-[var(--gh-green)]',
                'arrow' => 'text-[color:var(--gh-green-dark)]',
            ],
            'yellow' => [
                'badge' => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
                'ring' => 'border-l-[var(--gh-yellow)]',
                'arrow' => 'text-[color:var(--gh-yellow-dark)]',
            ],
        ];
    @endphp

    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">

        <div class="grid gap-3">
            @foreach ($guides as $item)
                @php $tone = $toneClasses[$item['tone']] ?? $toneClasses['blue']; @endphp

                <a href="{{ route('portal.guide.show', $item['slug']) }}"
                   class="gh-card block border-l-4 {{ $tone['ring'] }} p-4 transition hover:border-[var(--gh-green)] hover:bg-[var(--gh-cream)]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="gh-pill {{ $tone['badge'] }} px-2.5 py-1 text-[10px] font-black">{{ $item['label'] }}</span>
                            <h2 class="mt-2 text-base font-black leading-tight text-[color:var(--gh-ink)] sm:text-lg">{{ $item['title'] }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">{{ $item['summary'] }}</p>
                        </div>
                        <span class="{{ $tone['arrow'] }} mt-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/70">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.3" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-5 rounded-[8px] border border-[var(--gh-line)] bg-[var(--gh-cream)] p-4 text-center">
            <p class="text-sm font-black text-[color:var(--gh-ink)]">Butuh bantuan langsung?</p>
            <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">Hubungi instruktur saat sesi belajar atau saat Meet berlangsung.</p>
        </div>
    </section>
</x-layouts.app>
