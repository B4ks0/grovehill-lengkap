{{-- Satu baris isi Pustaka. Dipakai halaman rak maupun halaman topik. --}}
@php
    $ghBhs = grovehill_bahasa_pustaka();
    $ghAda = $item->bahasaTersedia($ghBhs);
@endphp
<a href="{{ route('portal.library.show', $item->id) }}" class="lib-row">
    {{-- Ikon hanya untuk konten bermedia (video/audio/pdf). Artikel sengaja
         tanpa emoji: sederet simbol berbeda dalam satu daftar justru
         mengganggu, bukan membantu. --}}
    @if ($item->cover_emoji)<span class="lib-ricon">{{ $item->cover_emoji }}</span>@endif
    <span class="min-w-0 flex-1">
        <span class="block truncate text-sm font-black text-[color:var(--gh-ink)]">{{ $item->judulBahasa($ghBhs) }}</span>
        @if ($item->ringkasBahasa($ghBhs))<span class="mt-0.5 block text-xs leading-snug text-[color:var(--gh-body)] lib-clamp">{{ $item->ringkasBahasa($ghBhs) }}</span>@endif
        <span class="mt-1 flex flex-wrap items-center gap-1.5">
            <span class="gh-pill inline-flex bg-[var(--gh-cream)] px-2 py-0.5 text-[10px] font-black uppercase text-[color:var(--gh-muted)]">{{ $item->kind }}</span>
            @if ($item->level)<span class="gh-pill inline-flex bg-[var(--gh-mint)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-green-dark)]">{{ $item->level }}</span>@endif
            @if ($item->kind === 'artikel')<span class="text-[10px] font-black uppercase text-[color:var(--gh-muted)]">{{ $item->reading_minutes }} mnt baca</span>@endif
            @unless ($ghAda)<span class="lib-belum">{{ $ghBhs === 'en' ? 'EN belum ada' : 'ID belum ada' }}</span>@endunless
        </span>
    </span>
    <span class="shrink-0 text-xs font-black text-[color:var(--gh-green-dark)]">Buka →</span>
</a>
