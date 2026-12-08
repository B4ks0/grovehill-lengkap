<x-layouts.app title="Perpustakaan - Grovehill LMS">
    @include('portal._library-style')

    @php
        // Tab yang terbuka bisa ditentukan dari luar, dipakai tombol kembali
        // dari halaman rak supaya murid tidak dilempar balik ke tab pertama.
        $jenisAktif = request('jenis');
        if (! isset($pohon[$jenisAktif])) {
            $jenisAktif = array_key_first($pohon);
        }
    @endphp

    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">

        {{-- ===== Unggulan: item yang dicentang "Tampilkan sebagai unggulan" di panel ===== --}}
        @php
            $unggulan = \App\Models\LibraryItem::query()
                ->where('status', 'published')->where('is_featured', 1)
                ->orderBy('sort_order')->orderByDesc('id')->limit(6)
                ->get(['id', 'kind', 'title', 'title_en', 'category', 'subcategory', 'reading_minutes']);
            $bahasaUnggulan = function_exists('grovehill_bahasa_pustaka') ? grovehill_bahasa_pustaka() : 'id';
        @endphp
        @if ($unggulan->isNotEmpty())
            <div class="lib-featured mb-5">
                <p class="text-xs font-black uppercase tracking-wide text-[color:var(--gh-muted)]">⭐ Unggulan</p>
                <div class="lib-featured-row mt-2">
                    @foreach ($unggulan as $u)
                        <a class="lib-featured-card" href="{{ route('portal.library.show', ['item' => $u->id]) }}">
                            <span class="lib-featured-kind">{{ $u->kind }}</span>
                            <span class="lib-featured-title">{{ ($bahasaUnggulan === 'en' && $u->title_en) ? $u->title_en : $u->title }}</span>
                            <span class="lib-featured-meta">{{ $u->category }}@if($u->subcategory) · {{ $u->subcategory }}@endif @if($u->kind === 'artikel' && $u->reading_minutes) · {{ $u->reading_minutes }} menit @endif</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <style>
                .lib-featured-row{display:flex;gap:10px;overflow-x:auto;padding-bottom:4px;scroll-snap-type:x mandatory}
                .lib-featured-card{flex:0 0 min(240px,78%);scroll-snap-align:start;display:flex;flex-direction:column;gap:4px;padding:12px 14px;border-radius:14px;border:1px solid var(--gh-line,#e5e7eb);background:var(--gh-card,#fff);text-decoration:none;color:var(--gh-ink,#111)}
                .lib-featured-card:hover{border-color:var(--gh-blue,#2a78d6)}
                .lib-featured-kind{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--gh-muted,#6b7280)}
                .lib-featured-title{font-size:14px;font-weight:800;line-height:1.3}
                .lib-featured-meta{font-size:11px;color:var(--gh-muted,#6b7280)}
            </style>
        @endif

        {{-- ===== Pilihan jenis konten ===== --}}
        <div class="lib-tabs">
            @foreach ($pohon as $slug => $jenis)
                <button type="button" class="lib-tab {{ $slug === $jenisAktif ? 'is-on' : '' }}"
                        data-type="{{ $slug }}">{{ $jenis['emoji'] }} {{ $jenis['label'] }}</button>
            @endforeach
        </div>

        {{-- ===== Satu section per jenis: hanya daftar rak ===== --}}
        @foreach ($pohon as $slug => $jenis)
            <div class="lib-typesec mt-4" data-type="{{ $slug }}" {{ $slug === $jenisAktif ? '' : 'hidden' }}>
                @if ($jenis['rak']->isEmpty())
                    <div class="lib-empty">
                        <p class="text-3xl">{{ $jenis['emoji'] }}</p>
                        <p class="mt-2 text-sm font-black text-[color:var(--gh-ink)]">Belum ada konten {{ $jenis['label'] }}</p>
                        <p class="mt-1 text-xs text-[color:var(--gh-muted)]">Akan segera hadir. Cek lagi nanti, ya!</p>
                    </div>
                @else
                    <div class="lib-grid">
                        @foreach ($jenis['rak'] as $rak)
                            <a class="lib-tile"
                               href="{{ route('portal.library.rack', ['jenis' => $slug, 'rak' => $rak['slug']]) }}">
                                <span class="lib-tico">{{ $rak['emoji'] }}</span>
                                <span class="lib-tname">{{ $rak['nama'] }}</span>
                                <span class="lib-tcount">{{ $rak['jumlah'] }} konten</span>
                                @if ($rak['topik']->count() >= 2)
                                    <span class="lib-tsub">{{ $rak['topik']->count() }} topik</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </section>

    <script>
        // Tab jenis konten tetap satu halaman: ia penyaring, bukan tingkatan.
        // Tingkatan rak dan topik sudah punya halamannya sendiri.
        (function () {
            var tabs = document.querySelectorAll('.lib-tab'),
                secs = document.querySelectorAll('.lib-typesec');

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var jenis = tab.getAttribute('data-type');
                    tabs.forEach(function (t) { t.classList.toggle('is-on', t === tab); });
                    secs.forEach(function (s) { s.hidden = s.getAttribute('data-type') !== jenis; });
                    // simpan pilihan di alamat, supaya muat ulang tidak melompat balik
                    if (window.history.replaceState) {
                        window.history.replaceState(null, '', '?jenis=' + jenis);
                    }
                });
            });
        })();
    </script>
</x-layouts.app>
