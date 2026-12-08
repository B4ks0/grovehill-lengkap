<?php
namespace App\Support;
final class BloomLanguage
{
    public static function text(string $text, string $language): string
    {
        if ($language !== 'id') return $text === 'Applying' ? 'Apply' : $text;
        return [
            'CEFR level'=>'Tingkat CEFR','skills'=>'kemampuan','rated at'=>'dinilai pada','achieved or mastered'=>'tercapai atau dikuasai','average stars'=>'rata-rata bintang','Search'=>'Cari','Search skills…'=>'Cari kemampuan…','Bloom process'=>'Proses Bloom','All processes'=>'Semua proses','Language area'=>'Bidang bahasa','All areas'=>'Semua bidang','Topic'=>'Topik','Topics'=>'Topik','All topics'=>'Semua topik','Status'=>'Status','All statuses'=>'Semua status','Not rated yet'=>'Belum dinilai','In progress'=>'Dalam perkembangan','Achieved'=>'Tercapai','Mastered'=>'Dikuasai','Developing'=>'Sedang berkembang','Needs practice'=>'Perlu latihan','Apply'=>'Terapkan','found · page'=>'ditemukan · halaman','of'=>'dari','summary'=>'ringkasan','Skills list'=>'Daftar kemampuan','No skills match these filters.'=>'Tidak ada kemampuan yang sesuai dengan filter ini.','Pages'=>'Halaman','Previous page'=>'Halaman sebelumnya','Next page'=>'Halaman berikutnya','Back to skills list'=>'Kembali ke daftar kemampuan','out of 5 stars'=>'dari 5 bintang','Rated'=>'Dinilai','Not rated by your instructor yet. This is not 0 stars.'=>'Belum dinilai oleh instruktur. Ini bukan nilai 0 bintang.','Assessment criteria'=>'Kriteria penilaian','Example at'=>'Contoh pada','level'=>'tingkat',"Instructor's evidence"=>'Bukti penilaian instruktur','Follow-up note'=>'Catatan tindak lanjut',
            'Applying'=>'Menerapkan','Remember'=>'Mengingat','Understand'=>'Memahami','Analyse'=>'Menganalisis','Evaluate'=>'Mengevaluasi','Create'=>'Mencipta','Vocabulary'=>'Kosakata','Grammar'=>'Tata bahasa','Reading'=>'Membaca','Listening'=>'Menyimak','Speaking'=>'Berbicara','Writing'=>'Menulis','Pragmatics'=>'Komunikasi sesuai situasi','Mediation'=>'Menjelaskan ulang informasi',
            '"Not rated yet" means your instructor has not rated this skill yet — it is not 0 stars. Each skill is a Grovehill rubric based on Bloom\'s thinking processes and English tasks at your CEFR level.'=>'“Belum dinilai” berarti instruktur belum menilai kemampuan ini, bukan nilai 0 bintang. Setiap kemampuan memakai rubrik Grovehill berdasarkan proses berpikir Bloom dan tugas bahasa Inggris sesuai tingkat CEFR.',
        ][$text] ?? $text;
    }
}
