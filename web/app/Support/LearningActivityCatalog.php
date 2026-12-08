<?php

namespace App\Support;

class LearningActivityCatalog
{
    public const LEVELS = [
        'pre-a1' => ['label' => 'Pre-A1 · Foundations', 'short' => 'Pre-A1', 'track' => 'CEFR · Pemula usia 12+', 'description' => 'Mulai dari nol: nama, angka, barang sehari-hari, pesan singkat, dan instruksi pendek dengan bantuan pola kalimat.', 'color' => '#F4F0E8'],
        'a1' => ['label' => 'A1 · Beginner', 'short' => 'A1', 'track' => 'CEFR · Pemula usia 12+', 'description' => 'Bahasa dasar untuk diri sendiri, keluarga, sekolah, rumah, dan kebutuhan sehari-hari.', 'color' => '#DFF6E8'],
        'a2' => ['label' => 'A2 · Elementary / Key', 'short' => 'A2', 'track' => 'CEFR A2 · Acuan A2 Key', 'description' => 'Rutinitas, pengalaman sederhana, pemecahan masalah, dan percakapan umum.', 'color' => '#E7F2FF'],
        'b1' => ['label' => 'B1 · Preliminary', 'short' => 'B1', 'track' => 'Cambridge Preliminary', 'description' => 'Pendapat, cerita, dan komunikasi mandiri dalam situasi yang familiar.', 'color' => '#FFF2CC'],
        'b2' => ['label' => 'B2 · First', 'short' => 'B2', 'track' => 'Cambridge First', 'description' => 'Argumen terperinci, nuansa, dan pemahaman teks yang lebih kompleks.', 'color' => '#FCE3D8'],
        'c1' => ['label' => 'C1 · Advanced', 'short' => 'C1', 'track' => 'Cambridge Advanced', 'description' => 'Bahasa fleksibel, presisi, dan analisis kritis untuk konteks akademik maupun profesional.', 'color' => '#EEE6FF'],
    ];

    public static function level(string $slug): array
    {
        abort_unless(isset(self::LEVELS[$slug]), 404);

        return self::LEVELS[$slug];
    }

}
