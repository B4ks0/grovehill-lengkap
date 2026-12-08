<?php

// Info tambahan halaman publik yang BUKAN data paket.
//
// Kenapa berupa berkas config biasa yang mengembalikan array, bukan `const`:
// dengan `config:cache` aktif, berkas config tidak pernah di-require lagi —
// Laravel membaca array hasil cache. Konstanta yang didefinisikan di dalam
// berkas config karena itu tidak akan pernah terdefinisi, dan halaman yang
// memakainya langsung fatal error.
//
// Teks dwibahasa memakai bentuk ['id' => ..., 'en' => ...] dan diambil lewat
// gh_t(). Semua isi di bawah disalin apa adanya dari beranda grovehill.co.id.
return [

    // Kop & kaki surat untuk CETAKAN artikel Pustaka (tombol Cetak / Simpan PDF).
    // SATU sumber kebenaran — jangan menulis ulang alamat/telepon di Blade.
    // Alamat di sini WAJIB persis sama dengan yang dipakai di seo.blade.php
    // (JSON-LD) dan di beranda; kalau berbeda, SEO lokal justru dirugikan.
    'cetak' => [
        'nama'      => 'Grovehill & Co',
        'tagline'   => 'English Course — [Kota], Sulawesi Utara',
        'situs'     => 'grovehill.co.id',
        'lokasi'    => '[Alamat disensor], [Kelurahan], Kec. [Kecamatan], Kota [Kota], Sulawesi Utara',
        'telepon'   => '6280000000000',
        'email'     => 'info@example.com',
        'hak_cipta' => 'Materi ini milik Grovehill & Co dan disediakan untuk murid Grovehill. Boleh dicetak dan diperbanyak untuk keperluan belajar sendiri, tidak untuk diperjualbelikan.',
    ],

    // Blok "Manfaat" pada kartu Les Privat.
    'manfaat_privat' => [
        'id' => [
            '8× pertemuan online & kunjungan rumah / bulan',
            'Tugas & latihan mingguan (kertas fisik + Aplikasi)',
            'Sesi bimbingan personal via online/offline',
            'Rencana belajar personal (target level & fokus skill)',
            'Akses semua materi, tugas & profil siswa di Aplikasi Grovehill',
            'Rapor CEFR tiap bulan + catatan can-do',
        ],
        'en' => [
            '8 online sessions & home visits per month',
            'Weekly assignments & practice (printed sheets + the app)',
            'Personal guidance sessions, online or in person',
            'Personal study plan (target level & skill focus)',
            'Access to all materials, assignments & student profile in the Grovehill app',
            'Monthly CEFR report with can-do notes',
        ],
    ],

    // Kartu Les Classroom. Classroom tidak memakai sistem paket.
    'classroom' => [
        'harga'     => 'Rp 150.000',
        'satuan'    => ['id' => 'per 8 kali pertemuan', 'en' => 'per 8 sessions'],
        'ringkas'   => [
            'id' => 'Belajar seru dalam kelas kecil — suasana interaktif, ada teman belajar, dan bimbingan langsung instruktur.',
            'en' => 'Lively learning in a small class — interactive, with classmates, and direct guidance from an instructor.',
        ],
        'lokasi'    => '[Alamat disensor], [Kelurahan], Kec. [Kecamatan], Kota [Kota], Sulawesi Utara',
        'koordinat' => '0.000000, 0.000000',
        // Tautan resmi ke listing Google Maps Grovehill and Co.
        // Dipakai juga sebagai `hasMap` di JSON-LD.
        'peta'      => 'https://maps.google.com/',
        'manfaat'   => [
            'id' => [
                '8× pertemuan kelas / bulan',
                'Tugas & latihan mingguan (kertas fisik + Aplikasi)',
                'Bimbingan personal & diskusi bersama saat kelas',
                'Rencana belajar personal (target level & fokus skill)',
                'Akses semua materi, tugas & profil siswa di Aplikasi Grovehill',
                'Rapor CEFR tiap bulan + catatan can-do',
            ],
            'en' => [
                '8 class sessions per month',
                'Weekly assignments & practice (printed sheets + the app)',
                'Personal guidance & group discussion during class',
                'Personal study plan (target level & skill focus)',
                'Access to all materials, assignments & student profile in the Grovehill app',
                'Monthly CEFR report with can-do notes',
            ],
        ],
    ],
];
