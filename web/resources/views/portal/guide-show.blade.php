<x-layouts.app :title="$guide['title'].' - Panduan Grovehill LMS'">
    @php
        $otherGuides = collect($guides)->reject(fn ($item) => $item['slug'] === $guide['slug'])->take(3);
        $toneClasses = [
            'blue' => [
                'badge' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
                'border' => 'border-t-[var(--gh-blue)]',
                'button' => 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]',
            ],
            'green' => [
                'badge' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
                'border' => 'border-t-[var(--gh-green)]',
                'button' => 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]',
            ],
            'yellow' => [
                'badge' => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
                'border' => 'border-t-[var(--gh-yellow)]',
                'button' => 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]',
            ],
        ];
        $tone = $toneClasses[$guide['tone']] ?? $toneClasses['blue'];
    @endphp

    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <a href="{{ route('portal.guide') }}"
           class="inline-flex items-center gap-2 rounded-full bg-[var(--gh-cream)] px-4 py-2 text-xs font-black text-[color:var(--gh-body)]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.3" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Semua panduan
        </a>

        <article class="gh-card mt-4 border-t-4 {{ $tone['border'] }} p-5">
            <span class="gh-pill {{ $tone['badge'] }} px-2.5 py-1 text-[10px] font-black">{{ $guide['label'] }}</span>
            <h1 class="mt-3 text-2xl leading-tight sm:text-3xl">{{ $guide['title'] }}</h1>
            <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">{{ $guide['summary'] }}</p>
        </article>

        <div class="mt-4 space-y-3">
            @foreach ($guide['sections'] as $index => $section)
                <article class="gh-card p-4">
                    <div class="flex gap-3">
                        <span class="{{ $tone['button'] }} flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-black">{{ $index + 1 }}</span>
                        <div class="min-w-0">
                            <h2 class="text-base font-black leading-tight text-[color:var(--gh-ink)]">{{ $section['heading'] }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[color:var(--gh-body)]">{{ $section['body'] }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="mt-5">
            <p class="mb-3 text-xs font-black uppercase tracking-widest text-[color:var(--gh-muted)]">Panduan lain</p>
            <div class="grid gap-2">
                @foreach ($otherGuides as $item)
                    <a href="{{ route('portal.guide.show', $item['slug']) }}"
                       class="flex items-center justify-between gap-3 rounded-[8px] border border-[var(--gh-line)] bg-white px-4 py-3 text-sm font-black text-[color:var(--gh-ink)]">
                        <span>{{ $item['title'] }}</span>
                        <svg class="h-4 w-4 shrink-0 text-[color:var(--gh-muted)]" fill="none" viewBox="0 0 24 24" stroke-width="2.3" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @endforeach
            </div>
        </section>
    </section>
</x-layouts.app>
