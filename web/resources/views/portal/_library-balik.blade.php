{{-- Tombol KEMBALI melayang, bulat, pojok kanan bawah.
     Naik SATU tingkat hierarki tiap ditekan: topik ke rak, rak ke Pustaka.
     Dipakai bersama halaman rak dan topik; halaman artikel punya versi sendiri
     yang juga memperhitungkan asal pertemuan dan tautan sisipan. --}}
@if (!empty($ghBalikUrl))
<a class="gh-balik" href="{{ $ghBalikUrl }}"
   aria-label="Kembali ke {{ $ghBalikLabel ?? 'halaman sebelumnya' }}"
   title="Kembali ke {{ $ghBalikLabel ?? 'halaman sebelumnya' }}">
    <svg fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
    </svg>
</a>
@endif
