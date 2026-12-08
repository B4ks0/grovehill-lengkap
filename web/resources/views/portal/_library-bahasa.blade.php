{{-- Pemilih bahasa isi Pustaka. Pilihan diingat di sesi (lihat
     grovehill_bahasa_pustaka), jadi tautan rak/topik tidak perlu membawa
     parameter apa pun. CATATAN: jangan menulis nama direktif Blade di dalam
     komentar ini — Blade tetap mengompilasinya dan komentarnya pecah. --}}
@php
    $ghBhs = grovehill_bahasa_pustaka();
@endphp
<div class="lib-bahasa" role="group" aria-label="Bahasa materi">
    <a href="{{ request()->fullUrlWithQuery(['bahasa' => 'id']) }}"
       class="{{ $ghBhs === 'id' ? 'aktif' : '' }}">Indonesia</a>
    <a href="{{ request()->fullUrlWithQuery(['bahasa' => 'en']) }}"
       class="{{ $ghBhs === 'en' ? 'aktif' : '' }}">English</a>
</div>
