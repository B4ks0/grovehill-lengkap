<x-layouts.app title="Pencarian Pustaka — Grovehill LMS">
    @include('portal._library-style')
    @php
        $language = grovehill_bahasa_pustaka();
    @endphp
    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px">
            <p style="font-size:13px;color:var(--gh-muted);line-height:1.6"><strong style="color:var(--gh-ink)">{{ $results->total() }} konten</strong> untuk “{{ $search }}”</p>
            <a href="{{ route('portal.library') }}" class="lib-back" style="flex:none">Semua rak</a>
        </div>
        @if ($results->isEmpty())
            <div class="lib-empty-kecil"><p class="text-sm font-black text-[color:var(--gh-ink)]">Konten belum ditemukan</p><p class="mt-1 text-xs text-[color:var(--gh-muted)]">Coba kata yang lebih singkat, nama topik, atau istilah bahasa Inggris.</p></div>
        @else
            <div class="gh-card overflow-hidden" style="padding:0 12px">
                @foreach ($results as $item)
                    <a class="lib-row" href="{{ route('portal.library.show', ['item' => $item->id, 'dari_pencarian' => $search, 'halaman_pencarian' => $results->currentPage()]) }}">
                        @if($item->cover_emoji)<span class="lib-ricon">{{ $item->cover_emoji }}</span>@endif
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-black text-[color:var(--gh-ink)]">{{ $language === 'en' && filled($item->title_en) ? $item->title_en : $item->title }}</span>
                            @php
                                $summary = $language === 'en' && filled($item->summary_en) ? $item->summary_en : $item->summary;
                            @endphp
                            @if($summary)<span class="mt-0.5 block text-xs leading-snug text-[color:var(--gh-body)] lib-clamp">{{ $summary }}</span>@endif
                            <span class="mt-1 block text-[10px] font-black text-[color:var(--gh-muted)]">{{ $item->category }}@if($item->subcategory) · {{ $item->subcategory }}@endif @if($item->level) · {{ $item->level }}@endif · {{ $item->kind }}</span>
                        </span>
                        <span class="shrink-0 text-xs font-black text-[color:var(--gh-green-dark)]">Buka →</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-4">{{ $results->links() }}</div>
        @endif
    </section>
</x-layouts.app>
