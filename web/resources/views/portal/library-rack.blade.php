<x-layouts.app title="{{ $rak['nama'] }} - Perpustakaan Grovehill">
    @include('portal._library-style')

    @php($bertopik = $rak['topik']->count() >= 2 || ($jenis['slug'] === 'video' && $rak['topik']->isNotEmpty()))

    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <a class="lib-back"
           href="{{ route('portal.library', ['jenis' => $jenis['slug']]) }}">← Semua rak</a>

        <div class="mt-3 flex items-center gap-2">
            <span class="lib-ricon">{{ $rak['emoji'] }}</span>
            <div>
                <h1 class="text-lg font-black leading-tight text-[color:var(--gh-ink)]" style="font-family:Fredoka">{{ $rak['nama'] }}</h1>
                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">
                    {{ $bertopik ? 'Pilih topik · '.$rak['topik']->count().' topik' : $rak['jumlah'].' konten' }}
                </p>
            </div>
        </div>

        @if ($bertopik)
            {{-- Rak bertopik: tampilkan kartu topik, tiap kartu punya halamannya sendiri. --}}
            <div class="lib-grid mt-4">
                @foreach ($rak['topik'] as $topik)
                    <a class="lib-tile {{ $topik['isi']->isEmpty() ? 'is-kosong' : '' }}"
                       href="{{ route('portal.library.topic', ['jenis' => $jenis['slug'], 'rak' => $rak['slug'], 'topik' => $topik['slug']]) }}">
                        <span class="lib-tico">{{ $topik['emoji'] ?: ($topik['isi']->isEmpty() ? '🗂' : (optional($topik['isi']->first())->cover_emoji ?: '📚')) }}</span>
                        <span class="lib-tname">{{ $topik['nama'] }}</span>
                        <span class="lib-tcount">{{ $topik['isi']->isEmpty() ? 'Segera hadir' : $topik['isi']->count().' konten' }}</span>
                    </a>
                @endforeach
            </div>
        @else
            {{-- Rak tanpa topik (atau hanya satu): langsung daftar isinya, supaya
                 murid tidak melewati satu halaman yang isinya cuma satu kartu. --}}
            @php($isi = $rak['topik']->count() === 1 ? $rak['topik']->first()['isi'] : $rak['isiPolos'])
            @if ($isi->isEmpty())
                <div class="lib-empty-kecil mt-4">
                    <p class="text-2xl">🗂</p>
                    <p class="mt-1 text-sm font-black text-[color:var(--gh-ink)]">Isinya sedang disiapkan</p>
                    <p class="mt-1 text-xs text-[color:var(--gh-muted)]">Rak ini sudah ada, kontennya menyusul.</p>
                </div>
            @else
                <div class="gh-card mt-4 overflow-hidden">
                    @foreach ($isi as $item)
                        @include('portal._library-row', ['item' => $item])
                    @endforeach
                </div>
            @endif
        @endif
    </section>

    @include('portal._library-balik', [
        'ghBalikUrl'   => route('portal.library', ['jenis' => $jenis['slug']]),
        'ghBalikLabel' => $jenis['label'],
    ])
</x-layouts.app>
