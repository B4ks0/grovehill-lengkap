<x-layouts.app title="Latihan - Grovehill LMS">
    @include('portal._activity-style')

    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8">

        <div class="space-y-2">
            @foreach ($levels as $level)
                @if ($level['total'] > 0)
                    <a class="act-level-card" href="{{ route('portal.activities.index', $level['slug']) }}">
                        <span class="act-level-badge" style="--level-color:{{ $level['color'] }}">{{ $level['short'] }}</span>
                        <span class="min-w-0 flex-1">
                            <strong class="font-heading text-base">{{ $level['label'] }}</strong>
                            <small class="mt-1 block text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-green-dark)]">{{ $level['track'] }}</small>
                            <small class="mt-1 block text-xs leading-5 text-[color:var(--gh-muted)]">{{ $level['description'] }}</small>
                            <small class="mt-2 block text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-green-dark)]">{{ $level['total'] }} latihan bertahap</small>
                        </span>
                        <span class="act-arrow">›</span>
                    </a>
                @else
                    <div class="act-level-card opacity-60" aria-disabled="true">
                        <span class="act-level-badge" style="--level-color:{{ $level['color'] }}">{{ $level['short'] }}</span>
                        <span class="min-w-0 flex-1">
                            <strong class="font-heading text-base">{{ $level['label'] }}</strong>
                            <small class="mt-1 block text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">{{ $level['track'] }}</small>
                            <small class="mt-1 block text-xs leading-5 text-[color:var(--gh-muted)]">{{ $level['description'] }}</small>
                            <small class="mt-2 block text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Segera hadir</small>
                        </span>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-7 rounded-2xl border border-[color:var(--gh-line)] bg-[color:var(--gh-cream)] p-4 text-xs leading-5 text-[color:var(--gh-body)]">
            <strong class="text-[color:var(--gh-ink)]">Peta CEFR & Cambridge:</strong>
            Pre-A1 dan A1 di sini memakai konteks remaja dan dewasa pemula. A2 Key, B1 Preliminary, B2 First, dan C1 Advanced menjadi referensi tingkat. Koleksi ini adalah latihan buatan Grovehill, bukan ujian resmi Cambridge atau bukti penguasaan seluruh keterampilan pada level tersebut.
        </div>
    </section>
</x-layouts.app>
