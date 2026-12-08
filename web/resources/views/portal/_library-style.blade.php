{{-- Gaya bersama empat halaman Pustaka. Ditaruh terpisah supaya tidak ada
     salinan CSS yang berbeda-beda antar halaman. --}}
<style>
    /* ===== Pilihan tipe (atas) ===== */
    .lib-tabs { display:flex; gap:.5rem; overflow-x:auto; padding-bottom:.25rem; -webkit-overflow-scrolling:touch; }
    .lib-tab { display:inline-flex; align-items:center; gap:.35rem; padding:.55rem 1rem; border-radius:999px;
        font-family:'Fredoka',sans-serif; font-size:.82rem; font-weight:800; white-space:nowrap;
        border:1px solid var(--gh-line); background:#fff; color:var(--gh-muted); cursor:pointer; transition:all .15s; }
    .lib-tab.is-on { background:var(--gh-green); border-color:var(--gh-green); color:#fff; }
    /* ===== Grid kartu (rak dan topik memakai grid yang sama) ===== */
    .lib-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
    @media (min-width:640px){ .lib-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    .lib-tile { display:flex; flex-direction:column; align-items:flex-start; gap:.35rem;
        padding:1.05rem 1rem; border:1px solid var(--gh-line); border-radius:1.15rem; background:#fff;
        text-align:left; cursor:pointer; transition:transform .12s, background .15s; min-height:118px;
        text-decoration:none; color:inherit; }
    .lib-tile:active { transform:scale(.96); background:var(--gh-cream); }
    .lib-tile .lib-tico { width:2.9rem; height:2.9rem; display:flex; align-items:center; justify-content:center;
        border-radius:.9rem; background:var(--gh-mint); font-size:1.55rem; }
    .lib-tile .lib-tname { margin-top:.15rem; font-family:'Fredoka',sans-serif; font-weight:800;
        font-size:.92rem; line-height:1.15; color:var(--gh-ink); }
    .lib-tile .lib-tcount { font-size:.7rem; font-weight:800; color:var(--gh-muted); }
    .lib-tsub { font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.02em;
        color:var(--gh-green-dark); }
    /* topik yang isinya belum ada — dibedakan, tapi tetap bisa dibuka */
    .lib-tile.is-kosong { background:var(--gh-cream); border-style:dashed; }
    .lib-tile.is-kosong .lib-tico { background:#fff; opacity:.7; }
    .lib-tile.is-kosong .lib-tname { color:var(--gh-muted); }
    /* ===== Daftar isi ===== */
    .lib-back { display:inline-flex; align-items:center; gap:.3rem; font-size:.78rem; font-weight:800;
        color:var(--gh-green-dark); background:none; border:none; cursor:pointer; padding:.2rem 0;
        text-decoration:none; }
    .lib-crumb { display:flex; flex-wrap:wrap; align-items:center; gap:.3rem; font-size:.7rem; font-weight:800;
        text-transform:uppercase; letter-spacing:.02em; color:var(--gh-muted); }
    .lib-crumb a { color:var(--gh-green-dark); text-decoration:none; }
    .lib-crumb a:hover { text-decoration:underline; }
    .lib-crumb span.sep { color:var(--gh-line); }
    .lib-row { display:flex; gap:.85rem; align-items:center; padding:.85rem .5rem; border-bottom:1px solid var(--gh-line); }
    .lib-row:last-child { border-bottom:0; }
    .lib-row:active { background:var(--gh-cream); }
    .lib-ricon { flex:0 0 auto; width:2.7rem; height:2.7rem; display:flex; align-items:center; justify-content:center;
        border-radius:.8rem; background:var(--gh-cream); font-size:1.35rem; }
    .lib-clamp { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
    .lib-empty { border:1px dashed var(--gh-line); border-radius:1rem; padding:2rem 1rem; text-align:center; }
    .lib-empty-kecil { border:1px dashed var(--gh-line); border-radius:1rem; padding:1.25rem 1rem; text-align:center; }
    .lib-subhead { margin-top:1rem; font-family:'Fredoka',sans-serif; font-weight:800; font-size:.8rem;
        text-transform:uppercase; letter-spacing:.03em; color:var(--gh-muted); }
    /* Pemilih bahasa isi Pustaka. */
    .lib-bahasa { display:inline-flex; gap:.2rem; padding:.2rem; border-radius:999px;
        background:var(--gh-cream); border:1px solid var(--gh-line); }
    .lib-bahasa a { padding:.3rem .8rem; border-radius:999px; font-size:.68rem; font-weight:800;
        color:var(--gh-muted); text-decoration:none; white-space:nowrap; }
    .lib-bahasa a.aktif { background:var(--gh-green-dark); color:#fff; }
    /* Penanda artikel yang belum punya versi bahasa terpilih. */
    .lib-belum { display:inline-flex; align-items:center; padding:.12rem .5rem; border-radius:999px;
        background:var(--gh-yellow-bg); border:1px solid var(--gh-yellow-dark);
        font-size:.6rem; font-weight:800; color:var(--gh-yellow-dark); white-space:nowrap; }

    /* Tombol KEMBALI melayang — bulat, pojok kanan bawah, duduk di atas bottom
       nav (68px + safe area) dan di bawah lapisan laci menu (z-40/50). Halaman
       rak dan topik tidak punya tombol cetak, jadi ia yang paling bawah. */
    .gh-balik { position:fixed; right:16px;
        bottom:calc(68px + env(safe-area-inset-bottom, 0px) + 14px); z-index:35;
        width:56px; height:56px; border-radius:999px;
        display:inline-flex; align-items:center; justify-content:center;
        background:var(--gh-green-dark); color:#fff; text-decoration:none;
        box-shadow:0 10px 24px rgba(0,0,0,.22); transition:transform .12s ease; }
    .gh-balik:active { transform:scale(.94); }
    .gh-balik svg { width:24px; height:24px; }
    @media (prefers-reduced-motion: reduce) { .gh-balik { transition:none; } }
    @media print { .gh-balik { display:none !important; } }
</style>
