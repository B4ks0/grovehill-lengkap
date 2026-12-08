<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Grovehill's observable English-learning indicators, grouped by revised Bloom processes. */
final class BloomCatalog
{
    /* Bahasa Inggris tetap menjadi bawaan pemanggil lama; halaman wali memilih bahasa sendiri. */
    public const AREAS = [
        'vocabulary' => 'Vocabulary', 'grammar' => 'Grammar', 'reading' => 'Reading',
        'listening' => 'Listening', 'speaking' => 'Speaking', 'writing' => 'Writing',
        'pragmatics' => 'Pragmatics', 'mediation' => 'Mediation',
    ];

    public const LEVELS = [
        'remember' => ['label'=>'Remember', 'verb'=>'Recognise and recall', 'color'=>'blue', 'description'=>'Retrieving words, forms or information that have been learned.'],
        'understand' => ['label'=>'Understand', 'verb'=>'Explain the meaning', 'color'=>'mint', 'description'=>'Explaining meaning in your own words and grasping the main message.'],
        'apply' => ['label'=>'Apply', 'verb'=>'Use it in a situation', 'color'=>'yellow', 'description'=>'Using the language learned to complete real tasks.'],
        'analyze' => ['label'=>'Analyse', 'verb'=>'Break down and connect', 'color'=>'blue', 'description'=>'Distinguishing parts, patterns, relationships and intentions in language.'],
        'evaluate' => ['label'=>'Evaluate', 'verb'=>'Judge with reasons', 'color'=>'mint', 'description'=>'Judging the accuracy or quality of language against clear criteria.'],
        'create' => ['label'=>'Create', 'verb'=>'Produce language', 'color'=>'yellow', 'description'=>'Producing new messages or work that suit the purpose and reader.'],
    ];

    /** @return Collection<int,array<string,mixed>> */
    public static function all(string $language = 'en'): Collection
    {
        if (! Schema::hasTable('bloom_indicators')) return self::legacy();
        return DB::table('bloom_indicators')->where('is_active',true)
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($row)=>[
                'key'=>$row->skill_key, 'cefr'=>$row->cefr_level,
                'level'=>$row->bloom_level, 'area'=>$row->area,
                // Pilih versi konten sesuai bahasa; versi Indonesia menjadi cadangan jika EN kosong.
                'title'=>$language === 'id' ? $row->title : (($row->title_en ?? null) ?: $row->title),
                'description'=>$language === 'id' ? $row->description : (($row->description_en ?? null) ?: $row->description),
                'criteria'=>$language === 'id' ? (json_decode($row->criteria,true) ?: []) : ((isset($row->criteria_en) ? json_decode($row->criteria_en,true) : null) ?: (json_decode($row->criteria,true) ?: [])),
                'example'=>($row->example_en ?? null) ?: null,
                'topics'=>$language === 'id' ? (isset($row->topics) ? (json_decode($row->topics,true) ?: []) : []) : ((isset($row->topics_en) ? json_decode($row->topics_en,true) : null) ?: (isset($row->topics) ? (json_decode($row->topics,true) ?: []) : [])),
            ]);
    }

    /** The original 48 stable keys remain available for existing assessments. */
    public static function legacy(): Collection
    {
        $rows = [
            'remember' => [
                'common_words|vocabulary|A1|Mengenali kosakata sehari-hari|Mengenali kata untuk orang, tempat, kegiatan, dan benda yang akrab.|Menyebut arti kata sesuai konteks;Mengenali kata saat dibaca atau didengar;Mengingat kata kembali tanpa melihat daftar',
                'basic_patterns|grammar|A1|Mengingat pola kalimat dasar|Mengingat susunan subjek, kata kerja, dan unsur pelengkap sederhana.|Menunjuk subjek dan kata kerja;Menyebut pola positif, negatif, dan tanya;Mengenali bentuk to be yang sesuai',
                'notice_signs|reading|A1|Mengenali informasi pada teks pendek|Mengambil fakta yang tertulis langsung pada papan, pesan, dan pengumuman singkat.|Menemukan nama atau tempat;Menemukan waktu atau angka;Mencocokkan fakta dengan teks',
                'hear_key_words|listening|A1|Menangkap kata kunci dari ucapan jelas|Mengenali kata yang sudah dipelajari ketika diucapkan dengan jelas.|Mengenali nama atau benda;Mengenali angka dan waktu;Memilih kata yang benar dari audio',
                'recall_introductions|speaking|A1|Mengingat ungkapan perkenalan|Menggunakan kembali ungkapan dasar untuk menyebut identitas diri.|Menyebut nama;Menyebut asal atau kegiatan;Mengucapkan ungkapan dengan dapat dipahami',
                'write_familiar_words|writing|A1|Menuliskan kata yang dikenal|Menulis kembali kata dan frasa sederhana yang telah dipelajari.|Menulis kata tanpa menyalin;Memilih ejaan yang dapat dipahami;Menggunakan kata dalam frasa singkat',
                'recognise_politeness|pragmatics|A1|Mengenali ungkapan sopan|Mengenali salam, permintaan, ucapan terima kasih, dan permintaan maaf.|Membedakan fungsi ungkapan;Memilih salam sesuai situasi;Mengingat respons yang sesuai',
                'recall_message_facts|mediation|A2|Mengingat fakta penting untuk disampaikan ulang|Mengambil beberapa fakta utama sebelum menjelaskannya kepada orang lain.|Mengidentifikasi siapa dan apa;Mengingat waktu atau tempat;Menyebut fakta tanpa menambah informasi',
            ],
            'understand' => [
                'explain_word_context|vocabulary|A2|Menjelaskan makna kata dari konteks|Menafsirkan arti kata umum dari kalimat dan situasinya.|Menjelaskan arti dengan kata sendiri;Memilih arti sesuai konteks;Membedakan arti dari pilihan yang mirip',
                'explain_tense_meaning|grammar|A2|Menjelaskan makna waktu dalam kalimat|Memahami hubungan bentuk kata kerja dengan waktu atau kebiasaan.|Membedakan kejadian rutin dan selesai;Menjelaskan penanda waktu;Menafsirkan makna kalimat',
                'find_main_idea|reading|A2|Menemukan gagasan utama bacaan|Menangkap pokok pesan dalam teks pendek bertopik akrab.|Menyebut topik utama;Memilih kalimat inti;Membedakan inti dari detail',
                'understand_speaker_intent|listening|B1|Memahami maksud utama pembicara|Menangkap tujuan, sikap dasar, dan informasi utama dari ucapan yang jelas.|Menyebut tujuan pembicara;Menemukan informasi utama;Menjelaskan sikap dengan bukti dari audio',
                'paraphrase_simple_idea|speaking|A2|Menjelaskan gagasan dengan kata sendiri|Menyampaikan ulang informasi sederhana tanpa menghafal satu kalimat tetap.|Menjelaskan isi secara lisan;Memakai kata pengganti yang tepat;Menjaga makna utama',
                'summarise_short_text|writing|B1|Merangkum bacaan dengan kata sendiri|Menulis ulang poin terpenting dari bacaan singkat.|Memilih poin utama;Menghindari salin-tempel kalimat;Menyusun ringkasan yang runtut',
                'understand_tone|pragmatics|A2|Memahami maksud dan nada pesan|Membedakan permintaan, ajakan, saran, dan penolakan yang jelas.|Menyebut tujuan pesan;Mengenali nada dasar;Menentukan respons yang sesuai',
                'restate_instructions|mediation|A2|Menjelaskan ulang instruksi sederhana|Menyampaikan kembali langkah atau aturan sederhana agar dipahami orang lain.|Menjaga urutan langkah;Menggunakan bahasa yang jelas;Tidak mengubah maksud instruksi',
            ],
            'apply' => [
                'use_new_words|vocabulary|A2|Menggunakan kosakata dalam kalimat baru|Memilih dan menggunakan kata yang sesuai untuk situasi yang belum dihafal.|Memilih kata relevan;Membuat kalimat baru;Menjaga makna kata dalam konteks',
                'build_sentences|grammar|A2|Membuat kalimat sendiri dengan tata bahasa tepat|Menerapkan pola dasar dalam kalimat baru tentang pengalaman sendiri.|Membentuk kalimat utuh;Memilih bentuk waktu yang tepat;Memperbaiki kesalahan yang mengubah makna',
                'follow_written_instructions|reading|A2|Mengikuti instruksi tertulis|Memakai informasi pada petunjuk singkat untuk menentukan tindakan.|Menemukan langkah yang diminta;Mengikuti urutan;Memilih tindakan yang sesuai teks',
                'act_on_audio|listening|B1|Menindaklanjuti informasi lisan|Menggunakan informasi dari pengumuman atau percakapan jelas untuk menjawab atau bertindak.|Menangkap rincian penting;Menentukan tindakan;Memberi respons sesuai isi audio',
                'respond_conversation|speaking|B1|Merespons percakapan dalam bahasa Inggris|Menanggapi pertanyaan dan mempertahankan percakapan tentang topik yang dikenal.|Memberi respons relevan;Menanyakan atau menjawab lanjutan;Menjaga percakapan tetap berjalan',
                'write_email_reply|writing|B1|Menulis balasan pesan atau email|Membalas pesan singkat dengan menjawab semua poin penting.|Menjawab semua pertanyaan;Memakai pembuka dan penutup sesuai;Menyusun isi yang jelas',
                'choose_register|pragmatics|B1|Menyesuaikan bahasa dengan lawan bicara|Memilih ungkapan yang pantas ketika berbicara dengan teman, guru, atau orang baru.|Mengenali hubungan sosial;Memilih ungkapan sesuai;Menjaga tujuan komunikasi',
                'relay_everyday_info|mediation|B1|Menyampaikan informasi praktis kepada orang lain|Meneruskan isi pesan sehari-hari dengan urutan dan maksud yang terjaga.|Memilih fakta penting;Menjelaskan dengan bahasa sederhana;Memeriksa apakah penerima memahami',
            ],
            'analyze' => [
                'compare_word_meaning|vocabulary|B1|Membedakan pilihan kata yang mirip|Menjelaskan perbedaan makna atau nuansa beberapa kata yang hampir sama.|Membandingkan konteks;Menunjuk perbedaan makna;Memilih kata paling tepat dengan alasan',
                'analyze_basic_grammar|grammar|B1|Menganalisis tata bahasa dasar|Mengurai bagian kalimat dan menjelaskan mengapa suatu bentuk digunakan.|Menandai fungsi unsur kalimat;Menjelaskan bentuk kata kerja;Menemukan sebab kesalahan dasar',
                'infer_writer_intent|reading|B1|Menganalisis isi dan maksud bacaan|Memisahkan gagasan utama, detail pendukung, dan maksud penulis.|Menemukan gagasan utama;Mengutip detail pendukung;Menjelaskan maksud penulis dari bukti teks',
                'separate_audio_details|listening|B1|Menganalisis rincian dan sikap dalam audio|Membedakan fakta, alasan, dan sikap pembicara dalam materi lisan yang jelas.|Menyebut poin utama;Memilih rincian relevan;Membedakan sikap dari fakta',
                'compare_speaker_reasons|speaking|B1|Menganalisis alasan dalam diskusi|Membandingkan dua alasan atau pilihan ketika berdiskusi tentang hal akrab.|Menjelaskan tiap pilihan;Menunjuk persamaan atau beda;Merespons alasan lawan bicara',
                'organise_paragraphs|writing|B1|Menganalisis struktur tulisan|Menemukan fungsi pembuka, isi, dan penutup dalam teks sederhana.|Menandai gagasan utama paragraf;Menjelaskan urutan ide;Menemukan bagian yang kurang jelas',
                'interpret_indirect_meaning|pragmatics|B2|Menganalisis maksud tersirat|Mengenali maksud yang tidak selalu diucapkan secara langsung dalam situasi familiar.|Memakai petunjuk konteks;Membedakan makna literal dan maksud;Menjelaskan alasan tafsirnya',
                'combine_source_points|mediation|B2|Membandingkan informasi dari dua sumber|Menghubungkan persamaan dan perbedaan dua sumber sebelum menjelaskan ulang.|Memilih poin yang sebanding;Menyebut perbedaan penting;Menjaga sumber tiap informasi',
            ],
            'evaluate' => [
                'judge_word_choice|vocabulary|B2|Menilai ketepatan pilihan kata|Menilai apakah kata cocok dengan maksud, pembaca, dan nada teks.|Menyebut kriteria pemilihan;Menunjuk pilihan kurang tepat;Menyarankan pengganti dengan alasan',
                'review_grammar_accuracy|grammar|B2|Memeriksa ketepatan tata bahasa|Meninjau kalimat dan memilih perbaikan yang menjaga maksud.|Menemukan kesalahan bermakna;Menjelaskan aturan terkait;Memperbaiki kalimat tanpa mengubah pesan',
                'evaluate_argument|reading|B2|Menilai alasan dalam bacaan|Menilai apakah pendapat penulis didukung alasan dan contoh yang relevan.|Membedakan klaim dan bukti;Menilai kecocokan bukti;Menjelaskan penilaian secara wajar',
                'evaluate_audio_viewpoints|listening|B2|Menilai sudut pandang dari audio|Membandingkan pendapat pembicara dan menjelaskan alasan memilih yang lebih kuat.|Mengenali tiap sudut pandang;Menyebut alasan dari audio;Menilai dengan kriteria yang jelas',
                'justify_opinion|speaking|B1|Menyampaikan pendapat dengan alasan|Memberi penilaian sederhana tentang topik dikenal serta alasan pendukung.|Menyatakan pendapat jelas;Memberi alasan relevan;Menanggapi alasan lain dengan sopan',
                'revise_own_writing|writing|B2|Merevisi tulisan sendiri|Menilai kejelasan, ketepatan, dan susunan teks lalu memperbaikinya.|Menemukan bagian membingungkan;Menjelaskan perbaikan;Menghasilkan revisi yang lebih jelas',
                'judge_register|pragmatics|B2|Menilai kesesuaian nada komunikasi|Menilai apakah pesan sudah sopan dan sesuai hubungan serta tujuan.|Menyebut konteks pembaca;Menunjuk ungkapan kurang pas;Memilih alternatif dengan alasan',
                'check_relay_accuracy|mediation|C1|Memeriksa keakuratan ringkasan informasi|Membandingkan ringkasan dengan sumber untuk menilai kelengkapan dan netralitas.|Menemukan informasi hilang;Menandai perubahan makna;Memperbaiki ringkasan secara akurat',
            ],
            'create' => [
                'craft_word_choice|vocabulary|B2|Menyusun ungkapan dengan pilihan kata tepat|Menciptakan beberapa cara menyampaikan pesan dengan kosakata yang sesuai.|Menggunakan kata secara tepat;Menyesuaikan nuansa;Membuat ungkapan asli yang dipahami',
                'create_complex_sentences|grammar|B2|Menyusun kalimat majemuk yang jelas|Menggabungkan ide menjadi kalimat baru yang logis dan mudah diikuti.|Menghubungkan ide dengan tepat;Menjaga tata bahasa;Menjaga kejelasan maksud',
                'synthesise_reading|reading|C1|Menyintesis gagasan dari beberapa bacaan|Menghasilkan kesimpulan baru yang menautkan beberapa sumber tertulis.|Memilih ide penting;Menghubungkan sumber;Menyatakan kesimpulan dengan dasar jelas',
                'present_audio_summary|listening|B2|Menyusun paparan dari informasi lisan|Membuat ringkasan atau tanggapan berdasarkan beberapa poin audio.|Menjaga fakta utama;Menata urutan;Menyampaikan hasil dengan bahasa sendiri',
                'deliver_presentation|speaking|B2|Menyampaikan presentasi terstruktur|Menyusun dan menyampaikan paparan dengan pembuka, alasan, contoh, dan penutup.|Menyusun alur jelas;Memakai contoh relevan;Menjawab pertanyaan lanjutan',
                'write_original_story|writing|B1|Menulis cerita atau artikel sendiri|Menghasilkan teks baru tentang topik dikenal dengan urutan ide yang mudah diikuti.|Membuat isi sendiri;Menghubungkan paragraf;Memakai kosakata dan bentuk yang sesuai',
                'design_audience_message|pragmatics|C1|Merancang pesan untuk audiens tertentu|Membuat versi pesan yang efektif bagi audiens dan tujuan berbeda.|Menentukan tujuan pembaca;Mengatur nada dan detail;Menjaga pesan tetap jelas dan sopan',
                'make_explanatory_guide|mediation|C1|Membuat panduan dari berbagai informasi|Menggabungkan beberapa informasi menjadi penjelasan baru yang dapat dipakai orang lain.|Memilih sumber relevan;Menyusun langkah atau konsep;Menjaga keakuratan serta kemudahan baca',
            ],
        ];

        return collect($rows)->flatMap(function (array $items, string $level) {
            return collect($items)->map(function (string $line) use ($level) {
                [$key,$area,$cefr,$title,$description,$criteria] = explode('|',$line,6);
                return compact('key','level','area','cefr','title','description') + ['criteria'=>explode(';',$criteria)];
            });
        })->values();
    }

    public static function find(string $key, string $language = 'en'): ?array
    {
        return self::all($language)->firstWhere('key',$key);
    }

    /** Penilaian memakai 1–5 bintang; kolom score menyimpan bintang × 20 (persen). */
    public static function stars(?int $score): ?int
    {
        return $score === null ? null : max(0, min(5, (int) round($score / 20)));
    }

    public static function status(?int $score): string
    {
        if ($score === null) return 'Not rated yet';
        return match (true) {
            $score >= 90 => 'Mastered',
            $score >= 75 => 'Achieved',
            $score >= 50 => 'Developing',
            default => 'Needs practice',
        };
    }
}
