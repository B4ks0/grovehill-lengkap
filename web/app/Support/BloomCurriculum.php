<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** Grovehill's CEFR-aligned teaching tasks, not official CEFR descriptors. */
final class BloomCurriculum
{
    public const CEFR = ['Pre-A1', 'A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    /** Teaching-topic labels. These can be edited per indicator in Django. */
    private const TOPICS = [
        'Pre-A1' => [
            'vocabulary'=>['Identitas','Keluarga','Benda kelas'],
            'grammar'=>['To be','Kata ganti','Kalimat pendek'],
            'reading'=>['Label','Teks bergambar','Informasi pribadi'],
            'listening'=>['Instruksi sederhana','Kata akrab','Angka'],
            'speaking'=>['Perkenalan','Jawaban singkat','Pengucapan'],
            'writing'=>['Ejaan','Informasi pribadi','Frasa pendek'],
            'pragmatics'=>['Salam','Ungkapan sopan','Meminta bantuan'],
            'mediation'=>['Angka','Nama dan tempat','Menyampaikan pesan'],
        ],
        'A1' => [
            'vocabulary'=>['Rutinitas','Waktu','Keluarga'],
            'grammar'=>['Simple Present','To be','Kalimat tanya'],
            'reading'=>['Jadwal','Pesan singkat','Informasi tersurat'],
            'listening'=>['Dialog sehari-hari','Waktu','Informasi utama'],
            'speaking'=>['Perkenalan','Hobi','Percakapan dasar'],
            'writing'=>['Pesan pribadi','Kalimat terhubung','Rencana'],
            'pragmatics'=>['Meminta izin','Undangan','Respons sopan'],
            'mediation'=>['Pesan singkat','Waktu dan tempat','Menjelaskan ulang'],
        ],
        'A2' => [
            'vocabulary'=>['Perjalanan','Kesehatan','Pekerjaan'],
            'grammar'=>['Past Simple','Future Plans','Perbandingan'],
            'reading'=>['Instruksi','Pengumuman','Surat pribadi'],
            'listening'=>['Pengumuman','Jadwal','Rincian penting'],
            'speaking'=>['Pengalaman','Alasan pilihan','Percakapan rutin'],
            'writing'=>['Paragraf','Balasan email','Topik familiar'],
            'pragmatics'=>['Formal dan santai','Layanan','Permintaan'],
            'mediation'=>['Petunjuk arah','Instruksi','Ringkasan sederhana'],
        ],
        'B1' => [
            'vocabulary'=>['Opini','Sebab-akibat','Topik sosial'],
            'grammar'=>['Present Perfect','Conditional','Klausa relatif'],
            'reading'=>['Artikel','Argumen','Gagasan utama'],
            'listening'=>['Wawancara','Sikap pembicara','Rincian'],
            'speaking'=>['Diskusi','Pendapat beralasan','Respons'],
            'writing'=>['Esai sederhana','Cerita','Struktur paragraf'],
            'pragmatics'=>['Giliran bicara','Klarifikasi','Nada'],
            'mediation'=>['Merangkum','Artikel','Makna penulis'],
        ],
        'B2' => [
            'vocabulary'=>['Kolokasi','Nuansa kata','Istilah abstrak'],
            'grammar'=>['Kalimat kompleks','Modalitas','Passive Voice'],
            'reading'=>['Argumen','Bukti','Perbandingan sumber'],
            'listening'=>['Sudut pandang','Diskusi','Penekanan'],
            'speaking'=>['Presentasi','Sanggahan','Argumen'],
            'writing'=>['Esai argumentatif','Laporan','Kohesi'],
            'pragmatics'=>['Register','Implikasi','Kritik sopan'],
            'mediation'=>['Sintesis','Dua sumber','Netralitas'],
        ],
        'C1' => [
            'vocabulary'=>['Presisi istilah','Idiom','Nuansa makna'],
            'grammar'=>['Variasi sintaksis','Penekanan','Kohesi wacana'],
            'reading'=>['Asumsi','Bias','Teks akademik'],
            'listening'=>['Seminar','Makna tersirat','Perubahan sikap'],
            'speaking'=>['Diskusi bernuansa','Argumen spontan','Paparan'],
            'writing'=>['Ulasan kritis','Persuasi','Audiens khusus'],
            'pragmatics'=>['Register profesional','Diplomasi','Maksud implisit'],
            'mediation'=>['Sintesis kritis','Sumber kompleks','Audiens'],
        ],
        'C2' => [
            'vocabulary'=>['Efek retoris','Presisi leksikal','Idiom'],
            'grammar'=>['Gaya bahasa','Struktur wacana','Penyuntingan'],
            'reading'=>['Tafsir kritis','Strategi retoris','Genre'],
            'listening'=>['Ironi','Debat','Makna halus'],
            'speaking'=>['Debat kompleks','Respons spontan','Nuansa'],
            'writing'=>['Kritik panjang','Gaya pembaca','Struktur'],
            'pragmatics'=>['Diplomasi','Implikasi sosial','Retorika'],
            'mediation'=>['Ringkasan eksekutif','Sumber sulit','Ketepatan'],
        ],
    ];

    public static function topicsFor(string $cefr, string $area): array
    {
        return self::TOPICS[$cefr][$area] ?? [];
    }

    private const TASKS = [
        'Pre-A1' => [
            'vocabulary' => ['kata untuk identitas, keluarga, benda kelas, warna, dan angka', 'memilih kata yang sesuai dengan gambar benda kelas'],
            'grammar' => ['frasa dan kalimat sangat pendek dengan I, you, he, she, dan to be', 'melengkapi I am a student dan She is my friend'],
            'reading' => ['nama, label, dan petunjuk sangat singkat yang didukung gambar', 'menemukan nama dan tempat pada kartu identitas bergambar'],
            'listening' => ['kata dan instruksi satu langkah yang diucapkan pelan dan jelas', 'menunjuk benda ketika mendengar Open your book'],
            'speaking' => ['jawaban satu kata atau frasa tentang diri dan benda akrab', 'menjawab What is your name dengan frasa yang dapat dipahami'],
            'writing' => ['kata dan frasa singkat tentang informasi pribadi', 'menulis nama, usia, dan benda kesukaan pada formulir sederhana'],
            'pragmatics' => ['salam, terima kasih, dan permintaan bantuan sederhana', 'memilih Hello, thank you, atau please sesuai situasi'],
            'mediation' => ['penyampaian kembali nama, angka, dan informasi sangat sederhana', 'memberi tahu teman nomor ruang yang terlihat pada kartu'],
        ],
        'A1' => [
            'vocabulary' => ['kosakata rutinitas, waktu, makanan, keluarga, dan tempat sehari-hari', 'menyebut kegiatan pagi dengan kata kerja dan waktu yang sesuai'],
            'grammar' => ['kalimat present sederhana, to be, there is/are, dan pertanyaan dasar', 'membuat kalimat dan pertanyaan tentang rutinitas sendiri'],
            'reading' => ['pesan, jadwal, menu, dan paragraf pendek bertopik akrab', 'menemukan jam dan lokasi kegiatan pada jadwal singkat'],
            'listening' => ['informasi utama dari dialog pendek yang jelas tentang kebutuhan sehari-hari', 'menentukan waktu pertemuan dari percakapan singkat'],
            'speaking' => ['perkenalan dan pertukaran informasi sederhana tentang diri', 'bertanya dan menjawab tentang hobi serta keluarga'],
            'writing' => ['kalimat terhubung sederhana dan pesan pribadi singkat', 'menulis pesan tiga kalimat tentang rencana akhir pekan'],
            'pragmatics' => ['permintaan, undangan, dan respons sopan dalam situasi akrab', 'meminta izin atau menolak ajakan dengan sopan'],
            'mediation' => ['penyampaian ulang poin utama dari pesan sangat sederhana', 'menyampaikan waktu dan tempat acara dari pesan ke teman'],
        ],
        'A2' => [
            'vocabulary' => ['kosakata perjalanan, kesehatan, pekerjaan, pengalaman, dan pilihan', 'memilih kata tepat saat menceritakan perjalanan singkat'],
            'grammar' => ['past simple, future plans, perbandingan, dan penghubung dasar', 'menceritakan kejadian kemarin lalu menjelaskan rencana besok'],
            'reading' => ['teks pendek faktual, instruksi beberapa langkah, dan surat pribadi', 'mengikuti langkah pendaftaran dari pengumuman singkat'],
            'listening' => ['rincian penting dari pengumuman dan percakapan rutin yang jelas', 'mencatat perubahan jadwal dari pengumuman audio'],
            'speaking' => ['percakapan rutin, cerita singkat, dan penjelasan pilihan', 'menjelaskan pengalaman liburan dan alasan memilih tujuan'],
            'writing' => ['paragraf terhubung dan balasan pesan tentang topik familiar', 'menulis balasan email yang menjawab tiga pertanyaan'],
            'pragmatics' => ['pilihan ungkapan formal atau santai pada layanan dan pertemanan', 'menyesuaikan permintaan saat berbicara dengan teman atau petugas'],
            'mediation' => ['ringkasan sederhana dari instruksi atau informasi praktis', 'menjelaskan ulang cara menuju lokasi dari petunjuk tertulis'],
        ],
        'B1' => [
            'vocabulary' => ['kosakata opini, sebab-akibat, pengalaman, dan topik sosial akrab', 'membedakan kata untuk menyatakan pendapat dan alasan'],
            'grammar' => ['present perfect, conditional dasar, klausa relatif, dan hubungan waktu', 'menjelaskan pengalaman dan akibatnya dengan bentuk waktu yang tepat'],
            'reading' => ['artikel faktual dan opini jelas dengan gagasan utama serta alasan', 'menemukan klaim dan bukti dalam artikel tentang kebiasaan belajar'],
            'listening' => ['gagasan utama, rincian, dan sikap dasar dalam tuturan standar', 'merangkum alasan pembicara dalam wawancara yang jelas'],
            'speaking' => ['diskusi topik akrab, cerita terstruktur, dan pendapat beralasan', 'menanggapi pendapat teman dan memberi dua alasan sendiri'],
            'writing' => ['email, cerita, dan esai sederhana dengan paragraf runtut', 'menulis opini berparagraf tentang penggunaan teknologi belajar'],
            'pragmatics' => ['penyesuaian nada dan giliran bicara dalam diskusi akrab', 'menyela dengan sopan dan meminta klarifikasi saat diskusi'],
            'mediation' => ['penjelasan ulang inti bacaan atau diskusi untuk orang lain', 'merangkum artikel pendek tanpa mengubah alasan penulis'],
        ],
        'B2' => [
            'vocabulary' => ['kolokasi, nuansa pilihan kata, dan istilah topik abstrak', 'memilih kata yang membedakan risiko, dampak, dan konsekuensi'],
            'grammar' => ['kalimat kompleks, modalitas, passive voice, dan kohesi antarklausa', 'merevisi paragraf agar hubungan sebab-akibatnya jelas'],
            'reading' => ['argumen, perbandingan sumber, dan makna tersirat dalam teks panjang', 'menilai dukungan bukti pada dua artikel bertema sama'],
            'listening' => ['sudut pandang, penekanan, dan rincian dalam diskusi atau presentasi', 'membandingkan alasan dua pembicara dalam diskusi audio'],
            'speaking' => ['argumen terstruktur, sanggahan sopan, dan presentasi rinci', 'mempertahankan pilihan dengan bukti dan merespons sanggahan'],
            'writing' => ['esai argumentatif, laporan, dan korespondensi terstruktur', 'menulis esai dengan tesis, bukti, dan kesimpulan'],
            'pragmatics' => ['register, implikasi, dan strategi menjaga hubungan dalam komunikasi', 'menulis ulang kritik agar tegas tetapi tetap sopan'],
            'mediation' => ['sintesis poin dari dua sumber untuk kebutuhan audiens', 'menjelaskan persamaan dan perbedaan dua laporan secara netral'],
        ],
        'C1' => [
            'vocabulary' => ['nuansa leksikal, ungkapan idiomatis, dan pilihan istilah presisi', 'memilih istilah yang tepat dalam analisis isu sosial kompleks'],
            'grammar' => ['variasi sintaksis, penekanan, dan kohesi dalam wacana kompleks', 'mengubah struktur paragraf untuk menonjolkan argumen utama'],
            'reading' => ['teks kompleks dengan asumsi, posisi penulis, dan bukti tidak langsung', 'menafsirkan asumsi serta bias dalam esai akademik'],
            'listening' => ['argumen tersirat, perubahan sikap, dan detail dalam tuturan panjang', 'menangkap pergeseran posisi pembicara dalam seminar'],
            'speaking' => ['paparan lancar dan diskusi bernuansa tentang isu kompleks', 'memadukan argumen dan keberatan spontan dalam diskusi'],
            'writing' => ['teks analitis dan persuasif yang koheren untuk audiens khusus', 'menulis ulasan kritis dengan nuansa dan rujukan bukti'],
            'pragmatics' => ['penyesuaian register dan maksud implisit pada konteks profesional', 'menyampaikan keberatan diplomatis dalam rapat formal'],
            'mediation' => ['sintesis kritis sumber kompleks bagi audiens berbeda', 'menyusun penjelasan isu rumit dari beberapa sumber tanpa bias'],
        ],
        'C2' => [
            'vocabulary' => ['pilihan leksikal sangat presisi, idiom, dan efek retoris', 'menimbang perbedaan nuansa istilah dalam editorial kompleks'],
            'grammar' => ['kendali penuh struktur wacana, gaya, dan variasi sintaksis', 'menyunting teks kompleks agar irama dan penekanan konsisten'],
            'reading' => ['tafsir kritis teks padat, implisit, dan berbeda genre', 'membandingkan asumsi serta strategi retoris dua esai kompleks'],
            'listening' => ['makna halus, ironi, dan hubungan argumen dalam tuturan sangat kompleks', 'menjelaskan ironi dan perubahan penekanan dalam debat panjang'],
            'speaking' => ['argumen spontan yang sangat runtut dan peka nuansa', 'memimpin debat kompleks sambil merespons keberatan secara tepat'],
            'writing' => ['karya tulis canggih dengan gaya tepat dan struktur meyakinkan', 'menulis kritik panjang yang menyesuaikan gaya dengan pembaca'],
            'pragmatics' => ['kendali halus terhadap implikasi sosial, register, dan retorika', 'merumuskan tanggapan diplomatis pada konflik kepentingan'],
            'mediation' => ['sintesis dan penjelasan presisi atas banyak sumber sulit', 'mengubah temuan teknis kompleks menjadi ringkasan eksekutif akurat'],
        ],
    ];

    private const BLOOM = [
        'remember' => ['Mengenali', 'Mengidentifikasi unsur yang sudah dikenal dalam', 'Menyebut unsur pokok secara tepat', 'Menemukan contoh yang sesuai', 'Membedakan contoh dari pengecoh sederhana'],
        'understand' => ['Menjelaskan', 'Menjelaskan makna dan tujuan dari', 'Menguraikan makna dengan kata sendiri', 'Memberi contoh yang sesuai', 'Menjelaskan mengapa contoh tersebut cocok'],
        'apply' => ['Menggunakan', 'Menggunakan secara mandiri', 'Menerapkan pada situasi baru', 'Menyelesaikan tugas tanpa menyalin contoh', 'Menjaga makna dan ketepatan bahasa'],
        'analyze' => ['Menganalisis', 'Mengurai pola, hubungan, dan pilihan dalam', 'Memisahkan unsur utama dan pendukung', 'Menunjukkan hubungan antarunsur', 'Mendasarkan tafsir pada bukti'],
        'evaluate' => ['Menilai', 'Menilai ketepatan dan efektivitas dari', 'Menyebut kriteria penilaian', 'Menunjukkan kekuatan atau kelemahan dengan bukti', 'Mengusulkan perbaikan yang beralasan'],
        'create' => ['Menciptakan', 'Menghasilkan karya atau respons baru berdasarkan', 'Menghasilkan respons asli sesuai tujuan', 'Menyusun unsur menjadi pesan yang runtut', 'Meninjau hasil agar tepat bagi pembaca atau pendengar'],
    ];

    public static function all(): Collection
    {
        $items = [];
        foreach (self::TASKS as $cefr => $domains) {
            foreach (self::BLOOM as $bloom => $action) {
                foreach ($domains as $area => [$focus, $example]) {
                    $items[] = [
                        'key' => 'cefr_'.strtolower(str_replace('-', '', $cefr)).'_'.$bloom.'_'.$area,
                        'cefr' => $cefr, 'level' => $bloom, 'area' => $area,
                        'title' => $action[0].' '.$focus,
                        'description' => $action[1].' '.$focus.'. Contoh tugas: '.$example.'.',
                        'criteria' => [$action[2].' pada '.$focus, $action[3].'; contoh bukti: '.$example, $action[4]],
                    ];
                }
            }
        }
        return collect($items);
    }
}
