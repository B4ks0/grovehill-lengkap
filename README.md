# Grovehill & Co — kode lengkap (versi disensor)

Kode lengkap platform kursus bahasa Inggris **Grovehill & Co**, disalin dari server produksi pada 8 Desember 2026.

| Folder | Isi |
|---|---|
| `web/` | Situs publik + LMS murid/orang tua (Laravel 13, PHP 8.4, Tailwind/Vite; `public/build` sudah ter-build) |
| `panel/` | Panel admin internal (Django 6) yang menulis ke tabel `report_card_app_*`; LMS membacanya lewat view database |

## Yang disensor

Nama dan logo **Grovehill & Co** dibiarkan. Semua data lain yang bisa mengenali orang sudah diganti:

- **Data anak dan orang tua.** Nama murid di tes, seeder, dan contoh diganti nama fiktif ("Murid Contoh", "Dika", ...). Tidak ada data murid dari database.
- **Foto.** Foto kelas berisi anak, foto hero remaja, dan tanda tangan diganti gambar abu-abu "Gambar disensor (privasi)" dengan nama file yang sama.
- **Kontak dan lokasi.** Alamat, kelurahan/kecamatan/kota, koordinat, tautan Google Maps, nomor WhatsApp/telepon, dan email diganti placeholder (`[Alamat disensor]`, `6280000000000`, `info@example.com`).
- **Pendiri.** Nama, biodata, pendidikan, prestasi, dan publikasi diganti `[Nama Pendiri]` / `[Disensor demi privasi]`.
- **Rahasia teknis.** Host database, nama database/pengguna hosting, IP server, sandi bawaan, token, dan kunci API dihapus. Semua konfigurasi dibaca dari environment (lihat `web/.env.example` dan `panel/.env.example`).

## Yang sengaja TIDAK disertakan

Ini tidak dimasukkan ke repo:

- `.env` dan semua kredensial.
- Dump/cadangan SQL.
- Log.
- File `*.bak` dan folder cadangan.
- `storage/` berisi unggahan (foto, PDF, audio murid).
- Skrip seed/migrasi satu kali yang memuat data murid asli.
- Skrip deploy/watchdog yang berisi kredensial server.
- `vendor/`, `node_modules/`.

Kredit fotografer di `web/resources/views/funtime/data.json` (Unsplash/Wikimedia Commons) tetap ada karena merupakan kewajiban lisensi publik.

## Menjalankan

```bash
# web
cd web && cp .env.example .env && composer install && php artisan key:generate
# panel
cd panel && pip install -r requirements.txt && export $(grep -v '^#' .env.example | xargs) && python manage.py runserver
```

Database harus berisi skema yang sama dengan produksi (tabel `report_card_app_*` + view jembatan). Skema tidak disertakan dalam bentuk dump karena dump produksi memuat data murid.

Repo ini publik; jangan pernah commit `.env`, dump SQL, atau data murid.
