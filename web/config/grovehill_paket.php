<?php

// Sumber data tunggal untuk halaman publik /paket dan /paket/{slug}.
// Angka, level, dan ringkasan disalin apa adanya dari kartu paket di beranda,
// supaya harga di beranda tidak pernah berbeda dengan halaman detail.
// Ubah di sini saja kalau harga berubah.
//
// Teks yang perlu diterjemahkan ditulis sebagai ['id' => ..., 'en' => ...].
// Ambil nilainya lewat gh_t() (didefinisikan di routes/web.php) supaya
// halaman /paket dan /en/paket memakai data yang sama tapi bahasa berbeda.
return [
    'starter' => [
        'judul_seo' => [
            'id' => 'Paket Starter — Les Bahasa Inggris Pemula | Grovehill',
            'en' => 'Starter Package — English for Beginners | Grovehill',
        ],
        'desk_seo'  => [
            'id' => 'Paket Starter Rp 500.000/bulan. Les privat bahasa Inggris untuk anak yang baru mulai: kosakata dasar, phonics, percakapan harian. Coba 2 sesi gratis.',
            'en' => 'Starter package, Rp 500,000/month. Private English tutoring for children just starting out: basic vocabulary, phonics, everyday conversation. Try 2 free sessions.',
        ],
        'nama'    => ['id' => 'Starter', 'en' => 'Starter'],
        'judul_h1' => ['id' => 'Paket Starter', 'en' => 'Starter Package'],
        'nama_ld'  => ['id' => 'Paket Starter — Les Bahasa Inggris Privat',
                       'en' => 'Starter Package — Private English Tutoring'],
        'level'   => ['id' => 'Pemula - A1 sampai A2', 'en' => 'Beginner - A1 to A2'],
        'harga'   => '500000',
        'label'   => 'Rp 500.000',
        'ringkas' => [
            'id' => 'Untuk anak yang baru mulai. Fokus ke kosakata dasar, pelafalan, dan percakapan harian.',
            'en' => 'For children just starting out. Focused on basic vocabulary, pronunciation, and everyday conversation.',
        ],
        'materi'  => [
            'id' => ['Kosakata dasar', 'Percakapan sehari-hari', 'Phonics'],
            'en' => ['Basic vocabulary', 'Everyday conversation', 'Phonics'],
        ],
        'ikon'    => 'icon-starter.png',
        'garis'   => 'border-[var(--gh-green)]',
        'teks'    => 'text-[color:var(--gh-green-dark)]',
        'latar'   => 'bg-[var(--gh-mint)]',
    ],
    'reguler' => [
        'judul_seo' => [
            'id' => 'Paket Reguler — Les Bahasa Inggris Menengah | Grovehill',
            'en' => 'Regular Package — Intermediate English | Grovehill',
        ],
        'desk_seo'  => [
            'id' => 'Paket Reguler Rp 800.000/bulan. Les privat bahasa Inggris tingkat menengah: tata bahasa, membaca, menulis, kelancaran berbicara. Coba 2 sesi gratis.',
            'en' => 'Regular package, Rp 800,000/month. Intermediate private English tutoring: grammar, reading, writing, speaking fluency. Try 2 free sessions.',
        ],
        'nama'    => ['id' => 'Reguler', 'en' => 'Regular'],
        'judul_h1' => ['id' => 'Paket Reguler', 'en' => 'Regular Package'],
        'nama_ld'  => ['id' => 'Paket Reguler — Les Bahasa Inggris Privat',
                       'en' => 'Regular Package — Private English Tutoring'],
        'level'   => ['id' => 'Menengah - B1 sampai B2', 'en' => 'Intermediate - B1 to B2'],
        'harga'   => '800000',
        'label'   => 'Rp 800.000',
        'ringkas' => [
            'id' => 'Untuk anak yang sudah punya dasar dan ingin latihan lebih rapi di grammar, reading, writing, dan speaking.',
            'en' => 'For children who already have the basics and want more structured practice in grammar, reading, writing, and speaking.',
        ],
        'materi'  => [
            'id' => ['Latihan tata bahasa', 'Membaca & menulis', 'Kelancaran berbicara'],
            'en' => ['Grammar practice', 'Reading & writing', 'Speaking fluency'],
        ],
        'ikon'    => 'icon-reguler.png',
        'garis'   => 'border-[var(--gh-blue)]',
        'teks'    => 'text-[color:var(--gh-blue-dark)]',
        'latar'   => 'bg-[var(--gh-blue-bg)]',
    ],
    'intensif' => [
        'judul_seo' => [
            'id' => 'Paket Intensif — Les Bahasa Inggris Lanjutan | Grovehill',
            'en' => 'Intensive Package — Advanced English | Grovehill',
        ],
        'desk_seo'  => [
            'id' => 'Paket Intensif Rp 1.200.000/bulan. Les privat bahasa Inggris lanjutan: akademik, presentasi, dan persiapan ujian. Coba 2 sesi gratis.',
            'en' => 'Intensive package, Rp 1,200,000/month. Advanced private English tutoring: academic English, presentation, and exam preparation. Try 2 free sessions.',
        ],
        'nama'    => ['id' => 'Intensif', 'en' => 'Intensive'],
        'judul_h1' => ['id' => 'Paket Intensif', 'en' => 'Intensive Package'],
        'nama_ld'  => ['id' => 'Paket Intensif — Les Bahasa Inggris Privat',
                       'en' => 'Intensive Package — Private English Tutoring'],
        'level'   => ['id' => 'Lanjutan - B2 sampai C1', 'en' => 'Advanced - B2 to C1'],
        'harga'   => '1200000',
        'label'   => 'Rp 1.200.000',
        'ringkas' => [
            'id' => 'Untuk target belajar yang lebih cepat: akademik, presentasi, debat ringan, dan persiapan ujian.',
            'en' => 'For faster-paced goals: academic English, presentation, light debate, and exam preparation.',
        ],
        'materi'  => [
            'id' => ['Bahasa Inggris akademik', 'Presentasi', 'Persiapan ujian'],
            'en' => ['Academic English', 'Presentation', 'Exam preparation'],
        ],
        'ikon'    => 'icon-intensif.png',
        'garis'   => 'border-[var(--gh-yellow)]',
        'teks'    => 'text-[color:var(--gh-yellow-dark)]',
        'latar'   => 'bg-[var(--gh-yellow-bg)]',
    ],
];
