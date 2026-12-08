<x-layouts.app title="{{ $levelMeta['label'] }} - Grovehill LMS">
    @include('portal._activity-style')
    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8">
        <a class="act-back" href="{{ route('portal.assignments') }}">← Semua tingkat latihan</a>
        <div class="mt-4 flex items-center gap-3">
            <span class="act-level-badge" style="--level-color:{{ $levelMeta['color'] }}">{{ $levelMeta['short'] }}</span>
            <div><p class="gh-kicker">Latihan bertahap</p><h1 class="mt-1 text-2xl sm:text-3xl">{{ $levelMeta['label'] }}</h1><p class="mt-1 text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-green-dark)]">{{ $levelMeta['track'] }}</p></div>
        </div>
        <p class="mt-3 text-sm leading-6 text-[color:var(--gh-body)]">{{ $levelMeta['description'] }}</p>

        <div class="mt-6 space-y-2">
            @forelse ($activities as $activity)
                <a class="act-item" href="{{ route('portal.activities.show', $activity) }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.activities.show', $activity) }}', true)">
                    <span class="act-item-status">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="min-w-0 flex-1">
                        <strong class="font-heading text-base leading-tight">{{ $activity->title }}</strong>
                        <span class="mt-1 block text-xs leading-5 text-[color:var(--gh-muted)]">{{ $activity->summary }}</span>
                        <span class="mt-2 flex flex-wrap gap-1.5">
                            <span class="act-pill">{{ $activity->estimated_minutes }} menit</span>
                            <span class="act-pill">{{ count($activity->questions ?? []) }} bagian</span>
                        </span>
                    </span>
                    <span class="act-arrow">›</span>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-[color:var(--gh-line)] p-7 text-center text-sm text-[color:var(--gh-muted)]">Latihan tingkat ini sedang disiapkan.</div>
            @endforelse
        </div>
    </section>
</x-layouts.app>
