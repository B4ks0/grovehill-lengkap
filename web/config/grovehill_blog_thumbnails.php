<?php

// Temporary Unsplash thumbnails. All future articles receive a topic fallback.
$photos = [
    'ai' => [
        'url' => 'https://images.unsplash.com/photo-1758626042818-b05e9c91b84a',
        'page' => 'https://unsplash.com/photos/person-using-laptop-with-ai-integration-logo-displayed-U48gtf_qhVM',
        'photographer' => 'Jo Lin',
        'alt_id' => 'Penggunaan laptop untuk bekerja dengan teknologi AI',
        'alt_en' => 'A laptop used for working with AI technology',
    ],
    'work' => [
        'url' => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4',
        'page' => 'https://unsplash.com/photos/person-gesturing-during-meeting-with-laptop-5QgIuuBxKwM',
        'photographer' => 'Headway',
        'alt_id' => 'Diskusi tim di meja kerja dengan laptop',
        'alt_en' => 'A team discussion around a desk with laptops',
    ],
    'study' => [
        'url' => 'https://images.unsplash.com/photo-1683178861337-ca70ef8c0db3',
        'page' => 'https://unsplash.com/photos/a-long-row-of-books-in-a-library-xYyJAC0IdyI',
        'photographer' => 'Zetong Li',
        'alt_id' => 'Rak buku di perpustakaan sebagai tempat belajar',
        'alt_en' => 'Library bookshelves in a study environment',
    ],
];

return [
    'articles' => [
        'bahasa-inggris-di-era-ai-peluang-karier' => $photos['ai'],
        'bahasa-inggris-untuk-kerja-empat-keterampilan' => $photos['work'],
        'cefr-untuk-rencana-belajar-dan-peluang-pendidikan' => $photos['study'],
    ],
    'categories' => ['karier' => $photos['work'], 'pendidikan' => $photos['study'], 'belajar' => $photos['study']],
    'default' => $photos['study'],
];
