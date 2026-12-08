<x-layouts.app title="{{ $topik['nama'] }} - {{ $rak['nama'] }} - Perpustakaan Grovehill">
    @include('portal._library-style')

    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <a class="lib-back"
           href="{{ route('portal.library.rack', ['jenis' => $jenis['slug'], 'rak' => $rak['slug']]) }}">← Semua topik</a>

        <p class="lib-crumb mt-2">
            <a href="{{ route('portal.library', ['jenis' => $jenis['slug']]) }}">{{ $jenis['label'] }}</a>
            <span class="sep">›</span>
            <a href="{{ route('portal.library.rack', ['jenis' => $jenis['slug'], 'rak' => $rak['slug']]) }}">{{ $rak['nama'] }}</a>
        </p>

        <div class="mt-3 flex items-center gap-2">
            <span class="lib-ricon">{{ $topik['emoji'] ?: ($topik['isi']->isEmpty() ? '🗂' : (optional($topik['isi']->first())->cover_emoji ?: '📚')) }}</span>
            <div>
                <h1 class="text-lg font-black leading-tight text-[color:var(--gh-ink)]" style="font-family:Fredoka">{{ $topik['nama'] }}</h1>
                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">
                    {{ $topik['isi']->isEmpty() ? 'Segera hadir' : $topik['isi']->count().' konten' }}
                </p>
            </div>
        </div>

        @if ($topik['isi']->isEmpty())
            <div class="lib-empty-kecil mt-4">
                <p class="text-2xl">🗂</p>
                <p class="mt-1 text-sm font-black text-[color:var(--gh-ink)]">Isinya sedang disiapkan</p>
                <p class="mt-1 text-xs text-[color:var(--gh-muted)]">Topik ini sudah ada di rak, kontennya menyusul.</p>
            </div>
        @else
            <div class="gh-card mt-4 overflow-hidden">
                @foreach ($topik['isi'] as $item)
                    @include('portal._library-row', ['item' => $item])
                @endforeach
            </div>
        @endif
    </section>

    @include('portal._library-balik', [
        'ghBalikUrl'   => route('portal.library.rack', ['jenis' => $jenis['slug'], 'rak' => $rak['slug']]),
        'ghBalikLabel' => $rak['nama'],
    ])
</x-layouts.app>
