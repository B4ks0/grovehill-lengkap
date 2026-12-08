<?php

namespace Database\Seeders;

use App\Models\LearningActivity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LearningActivitySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
        $catalogs = [
            'pre-a1' => $this->preA1Units(),
            'a1' => $this->a1Units(),
            'a2' => $this->a2Units(),
            'b1' => $this->loadUnits('b1_learning_activities.json'),
            'b2' => $this->loadUnits('b2_learning_activities.json'),
            'c1' => $this->loadUnits('c1_learning_activities.json'),
        ];

        // Pasangkan ulang berdasarkan judul materi agar latihan lama dapat pindah
        // tingkat tanpa mengganti ID atau memutus tautan yang pernah dibuka.
        $aliases = [
            'Review Terpadu A1 Starter' => 'Review Terpadu A1 Movers',
            'Review Terpadu A2 Elementary' => 'Review Terpadu A2 Key',
        ];
        $existingByTitle = [];
        $existing = LearningActivity::query()->where('category', 'latihan')->get();
        foreach ($existing as $activity) {
            $unitTitle = preg_replace('/^\d+ · /u', '', $activity->title);
            $unitTitle = $aliases[$unitTitle] ?? $unitTitle;
            $existingByTitle[$unitTitle][] = $activity;
            $activity->update(['title' => '__curriculum_reseed_'.$activity->id]);
        }

        $keptIds = [];
        foreach ($catalogs as $level => $units) {
            foreach ($units as $index => $unit) {
                $title = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT).' · '.$unit['title'];
                $existingTitle = ! empty($existingByTitle[$unit['title']]) ? $unit['title'] : ($unit['legacy_title'] ?? $unit['title']);
                $activity = ! empty($existingByTitle[$existingTitle])
                    ? array_shift($existingByTitle[$existingTitle])
                    : new LearningActivity;
                $activity->fill([
                    'category' => 'latihan',
                    'level' => $level,
                    'title' => $title,
                    'summary' => $unit['summary'],
                    'instructions' => $unit['instructions'] ?? 'Baca situasi dan instruksi tiap soal. Pilih jawaban, baca penjelasannya, lalu tekan Lanjut. Untuk menulis, gunakan petunjuk sebagai bantuan.',
                    'estimated_minutes' => $unit['minutes'] ?? 15,
                    'questions' => $this->questions($unit),
                    'is_published' => true,
                    'sort_order' => $index + 1,
                ])->save();
                $keptIds[] = $activity->id;
            }
        }

        LearningActivity::query()->whereNotIn('id', $keptIds)->delete();
        });
    }

    private function questions(array $unit): array
    {
        $questions = [[
            'id' => 'matching',
            'type' => 'matching',
            'prompt' => $unit['match_prompt'] ?? 'Cocokkan kata bahasa Indonesia dengan padanan bahasa Inggrisnya.',
            'pairs' => $unit['pairs'],
            'explanation' => $unit['match_explanation'] ?? 'Baca setiap pasangan dengan suara keras agar bentuk tulisan dan bunyinya semakin familiar.',
        ]];

        foreach ($unit['mcqs'] as $index => $question) {
            $questions[] = ['id' => 'mcq_'.($index + 1), 'type' => 'multiple_choice'] + $question;
        }

        foreach ($unit['true_false'] as $index => $question) {
            $questions[] = [
                'id' => 'tf_'.($index + 1),
                'type' => 'true_false',
                'choices' => ['true' => 'Benar', 'false' => 'Salah'],
                'answer' => $question['answer'] ? 'true' : 'false',
                'prompt' => $question['prompt'],
                'explanation' => $question['explanation'],
            ];
        }

        $questions[] = [
            'id' => 'writing',
            'type' => 'essay',
            'prompt' => $unit['writing'],
            'hint' => $unit['hint'],
        ];

        // Variasi posisi kunci merupakan bagian data soal, bukan fitur kuis baru.
        foreach ($questions as &$question) {
            if ($question['type'] !== 'multiple_choice' || ! array_is_list($question['choices'])) continue;
            $offset = hexdec(substr(hash('sha256', $unit['title'].'|'.$question['id']), 0, 6)) % count($question['choices']);
            $question['choices'] = array_merge(array_slice($question['choices'], $offset), array_slice($question['choices'], 0, $offset));
        }
        unset($question);
        return $questions;
    }

    private function legacyA1Units(): array
    {
        return [
            [
                'title' => 'Alphabet dan Mengeja Nama',
                'summary' => 'Mengenali huruf, mengeja nama, dan memahami informasi pribadi yang sangat sederhana.',
                'minutes' => 12,
                'pairs' => ['nama depan' => 'first name', 'nama keluarga' => 'last name', 'huruf' => 'letter', 'mengeja' => 'spell'],
                'mcqs' => [
                    ['prompt' => 'Seseorang bertanya, “How do you spell Rina?” Pilih jawaban yang tepat.', 'choices' => ['R-I-N-A.', 'My name Rina.', 'I am fine.'], 'answer' => 'R-I-N-A.', 'explanation' => 'How do you spell ...? meminta kita menyebutkan huruf satu per satu.'],
                    ['prompt' => 'Pilih pertanyaan yang meminta nama keluarga.', 'choices' => ['What is your last name?', 'How old are you?', 'Where are you from?'], 'answer' => 'What is your last name?', 'explanation' => 'Last name berarti nama keluarga.'],
                ],
                'true_false' => [
                    ['prompt' => 'Dalam ejaan bahasa Inggris, nama “Budi” dapat disebut B-U-D-I.', 'answer' => true, 'explanation' => 'Nama dieja dengan menyebutkan setiap huruf secara berurutan.'],
                ],
                'writing' => 'Tulis nama lengkapmu. Setelah itu, tulis cara mengeja nama depanmu dengan tanda hubung antarhuruf.',
                'hint' => 'Contoh: My name is Dinda Putri. D-I-N-D-A.',
            ],
            [
                'title' => 'Salam dan Perkenalan',
                'summary' => 'Memilih salam, memperkenalkan diri, dan merespons orang baru dengan sopan.',
                'minutes' => 12,
                'pairs' => ['selamat pagi' => 'good morning', 'sampai jumpa' => 'see you', 'senang bertemu denganmu' => 'nice to meet you', 'apa kabar?' => 'how are you?'],
                'mcqs' => [
                    ['prompt' => 'A: “Hi, I’m Niko.” B: “_____”', 'choices' => ['Nice to meet you, Niko.', 'I am twelve years old.', 'It is on the table.'], 'answer' => 'Nice to meet you, Niko.', 'explanation' => 'Nice to meet you adalah respons alami saat baru berkenalan.'],
                    ['prompt' => 'Kamu bertemu guru pukul 08.00. Salam mana yang paling tepat?', 'choices' => ['Good morning.', 'Good night.', 'Goodbye yesterday.'], 'answer' => 'Good morning.', 'explanation' => 'Good morning digunakan dari pagi hingga menjelang siang.'],
                ],
                'true_false' => [
                    ['prompt' => '“Good night” biasanya dipakai saat berpisah atau sebelum tidur, bukan sebagai salam ketika baru bertemu malam hari.', 'answer' => true, 'explanation' => 'Saat baru bertemu pada malam hari, gunakan Good evening.'],
                ],
                'writing' => 'Buat dialog perkenalan empat baris antara kamu dan seorang teman baru.',
                'hint' => 'Gunakan Hi/Hello, nama, Nice to meet you, dan satu pertanyaan sederhana.',
            ],
            [
                'title' => 'Angka, Umur, dan Nomor Telepon',
                'summary' => 'Menggunakan angka untuk umur, harga, jumlah, dan nomor telepon.',
                'minutes' => 14,
                'pairs' => ['dua belas' => 'twelve', 'tiga puluh' => 'thirty', 'seratus' => 'one hundred', 'nomor telepon' => 'phone number'],
                'mcqs' => [
                    ['prompt' => 'Pilih bentuk tulisan untuk angka 40.', 'choices' => ['fourteen', 'forty', 'fourty'], 'answer' => 'forty', 'explanation' => 'Ejaan yang benar adalah forty, tanpa huruf u.'],
                    ['prompt' => 'A: “How old are you?” B: “_____”', 'choices' => ['I’m nineteen.', 'I have nineteen.', 'My age from [Kota].'], 'answer' => 'I’m nineteen.', 'explanation' => 'Dalam bahasa Inggris, umur memakai be: I am nineteen.'],
                ],
                'true_false' => [
                    ['prompt' => 'Nomor telepon 0812 dapat dibaca “oh-eight-one-two” dalam bahasa Inggris.', 'answer' => true, 'explanation' => 'Angka nol dalam nomor telepon sering dibaca oh atau zero.'],
                ],
                'writing' => 'Tulis tiga kalimat: umurmu, jumlah orang di keluargamu, dan sebuah nomor telepon latihan dalam kata-kata bahasa Inggris.',
                'hint' => 'Contoh: I am eighteen. There are four people in my family.',
            ],
            [
                'title' => 'Negara, Kota, dan Bahasa',
                'summary' => 'Mengatakan asal, tempat tinggal, kebangsaan, dan bahasa yang digunakan.',
                'minutes' => 14,
                'pairs' => ['Indonesia' => 'Indonesia', 'orang Indonesia' => 'Indonesian', 'Jepang' => 'Japan', 'bahasa Inggris' => 'English'],
                'mcqs' => [
                    ['prompt' => 'Pilih kalimat yang benar untuk menyatakan asal.', 'choices' => ['I am from Indonesia.', 'I from Indonesian.', 'I am come Indonesia.'], 'answer' => 'I am from Indonesia.', 'explanation' => 'Gunakan be + from + nama negara.'],
                    ['prompt' => 'A: “Where do you live?” B: “_____”', 'choices' => ['I live in [Kota].', 'I am Indonesian language.', 'I live from nineteen.'], 'answer' => 'I live in [Kota].', 'explanation' => 'Where do you live? menanyakan tempat tinggal sekarang.'],
                ],
                'true_false' => [
                    ['prompt' => '“I am Indonesian” menyatakan kebangsaan, sedangkan “I am from Indonesia” menyatakan negara asal.', 'answer' => true, 'explanation' => 'Indonesian adalah kata kebangsaan; Indonesia adalah nama negara.'],
                ],
                'writing' => 'Tulis empat kalimat tentang asalmu, tempat tinggalmu, kebangsaanmu, dan bahasa yang kamu gunakan.',
                'hint' => 'Gunakan I am from ..., I live in ..., I am ..., dan I speak ....',
            ],
            [
                'title' => 'Keluarga dan Kata Kepunyaan',
                'summary' => 'Menyebutkan anggota keluarga dan memakai my, your, his, her, serta our.',
                'minutes' => 15,
                'pairs' => ['orang tua' => 'parents', 'saudara perempuan' => 'sister', 'suami' => 'husband', 'anak-anak' => 'children'],
                'mcqs' => [
                    ['prompt' => 'Rina has a brother. _____ name is Edo.', 'choices' => ['His', 'Her', 'Your'], 'answer' => 'His', 'explanation' => 'His merujuk pada benda atau orang yang dimiliki laki-laki.'],
                    ['prompt' => 'Pilih kalimat yang benar.', 'choices' => ['This is my mother.', 'This my is mother.', 'She mother mine.'], 'answer' => 'This is my mother.', 'explanation' => 'Pola dasarnya adalah This is + possessive adjective + noun.'],
                ],
                'true_false' => [
                    ['prompt' => 'Dalam kalimat “Maya is with her father”, her merujuk pada Maya.', 'answer' => true, 'explanation' => 'Her adalah kata kepunyaan untuk she.'],
                ],
                'writing' => 'Perkenalkan tiga anggota keluargamu dalam 4–5 kalimat.',
                'hint' => 'Contoh: This is my sister. Her name is Ana. She is sixteen.',
            ],
            [
                'title' => 'Benda Sekitar, A/An, dan Bentuk Jamak',
                'summary' => 'Menamai benda umum serta membedakan a, an, this, these, dan bentuk jamak.',
                'minutes' => 15,
                'pairs' => ['sebuah buku' => 'a book', 'sebuah apel' => 'an apple', 'kursi-kursi' => 'chairs', 'kotak-kotak' => 'boxes'],
                'mcqs' => [
                    ['prompt' => 'Pilih frasa yang benar.', 'choices' => ['an umbrella', 'a umbrella', 'an chair'], 'answer' => 'an umbrella', 'explanation' => 'An dipakai sebelum bunyi vokal, seperti bunyi awal umbrella.'],
                    ['prompt' => 'Ada tiga jam di dekatmu. Pilih kalimat yang tepat.', 'choices' => ['These are clocks.', 'This is clocks.', 'Those is a clock.'], 'answer' => 'These are clocks.', 'explanation' => 'These + are digunakan untuk benda jamak yang dekat.'],
                ],
                'true_false' => [
                    ['prompt' => 'Bentuk jamak dari box adalah boxs.', 'answer' => false, 'explanation' => 'Kata berakhiran -x biasanya mendapat -es: box → boxes.'],
                ],
                'writing' => 'Lihat benda di sekitarmu. Tulis empat kalimat memakai a/an, this/that, dan bentuk jamak.',
                'hint' => 'Contoh: This is a pen. That is an old bag. These are books.',
            ],
            [
                'title' => 'Warna, Bentuk, dan Deskripsi',
                'summary' => 'Mendeskripsikan warna, ukuran, bentuk, dan ciri sederhana orang atau benda.',
                'minutes' => 14,
                'pairs' => ['bulat' => 'round', 'persegi' => 'square', 'tinggi' => 'tall', 'pendek/kecil' => 'short'],
                'mcqs' => [
                    ['prompt' => 'Pilih urutan kata yang benar.', 'choices' => ['a small blue bag', 'a blue small bag', 'a bag small blue'], 'answer' => 'a small blue bag', 'explanation' => 'Dalam contoh dasar, ukuran biasanya diletakkan sebelum warna.'],
                    ['prompt' => '“The ball is round and red.” Benda itu seperti apa?', 'choices' => ['Bulat dan merah.', 'Panjang dan biru.', 'Kecil dan hijau.'], 'answer' => 'Bulat dan merah.', 'explanation' => 'Round berarti bulat dan red berarti merah.'],
                ],
                'true_false' => [
                    ['prompt' => 'Kalimat “She has long black hair” mendeskripsikan rambut seseorang.', 'answer' => true, 'explanation' => 'Has dapat digunakan untuk menyebutkan ciri fisik seperti rambut atau mata.'],
                ],
                'writing' => 'Pilih satu benda dan satu orang. Tulis masing-masing dua kalimat deskripsi sederhana.',
                'hint' => 'Gunakan is untuk sifat dan has untuk ciri yang dimiliki.',
            ],
            [
                'title' => 'Rumah dan There Is/Are',
                'summary' => 'Menamai bagian rumah dan menjelaskan benda yang ada di suatu tempat.',
                'minutes' => 16,
                'pairs' => ['kamar tidur' => 'bedroom', 'dapur' => 'kitchen', 'ruang tamu' => 'living room', 'kamar mandi' => 'bathroom'],
                'mcqs' => [
                    ['prompt' => '_____ a sofa in the living room.', 'choices' => ['There is', 'There are', 'They is'], 'answer' => 'There is', 'explanation' => 'There is digunakan untuk satu benda.'],
                    ['prompt' => 'Pilih kalimat untuk tiga jendela.', 'choices' => ['There are three windows.', 'There is three windows.', 'It are three window.'], 'answer' => 'There are three windows.', 'explanation' => 'There are digunakan untuk benda jamak.'],
                ],
                'true_false' => [
                    ['prompt' => 'Pertanyaan “Is there a table?” dapat dijawab “Yes, there is.”', 'answer' => true, 'explanation' => 'Jawaban pendek mengikuti is there: Yes, there is / No, there isn’t.'],
                ],
                'writing' => 'Tulis lima kalimat tentang rumah atau kamarmu memakai there is, there are, dan there isn’t.',
                'hint' => 'Mulai dengan: In my room, there is ....',
            ],
            [
                'title' => 'Letak Benda dan Preposisi',
                'summary' => 'Memahami dan memakai in, on, under, next to, between, serta behind.',
                'minutes' => 15,
                'pairs' => ['di dalam' => 'in', 'di atas' => 'on', 'di bawah' => 'under', 'di sebelah' => 'next to'],
                'mcqs' => [
                    ['prompt' => 'The keys are _____ the table. (Kunci berada di atas meja.)', 'choices' => ['on', 'under', 'between'], 'answer' => 'on', 'explanation' => 'On berarti berada di atas dan menyentuh permukaan.'],
                    ['prompt' => 'The bank is _____ the café and the shop.', 'choices' => ['between', 'behind', 'in'], 'answer' => 'between', 'explanation' => 'Between dipakai ketika sesuatu berada di tengah dua benda/tempat.'],
                ],
                'true_false' => [
                    ['prompt' => '“The cat is under the chair” berarti kucing berada di atas kursi.', 'answer' => false, 'explanation' => 'Under berarti di bawah.'],
                ],
                'writing' => 'Pilih empat benda di ruanganmu dan jelaskan letaknya.',
                'hint' => 'Contoh: My phone is next to my book.',
            ],
            [
                'title' => 'Rutinitas dan Simple Present',
                'summary' => 'Menceritakan kebiasaan sehari-hari dengan Simple Present dan urutan waktu.',
                'minutes' => 18,
                'pairs' => ['bangun tidur' => 'wake up', 'sarapan' => 'have breakfast', 'pergi bekerja' => 'go to work', 'tidur' => 'go to bed'],
                'mcqs' => [
                    ['prompt' => 'I _____ breakfast at seven every morning.', 'choices' => ['have', 'has', 'having'], 'answer' => 'have', 'explanation' => 'Subjek I memakai bentuk dasar kata kerja: have.'],
                    ['prompt' => 'Pilih urutan yang alami.', 'choices' => ['First I wake up, then I take a shower.', 'Tomorrow I woke up every day.', 'I first am wake then shower.'], 'answer' => 'First I wake up, then I take a shower.', 'explanation' => 'First dan then membantu menyusun urutan rutinitas.'],
                ],
                'true_false' => [
                    ['prompt' => 'Simple Present dapat digunakan untuk kegiatan yang dilakukan secara rutin.', 'answer' => true, 'explanation' => 'Kebiasaan dan rutinitas adalah penggunaan utama Simple Present.'],
                ],
                'writing' => 'Tulis rutinitas pagimu dalam lima kalimat berurutan.',
                'hint' => 'Pakai first, then, after that, dan finally jika sesuai.',
            ],
            [
                'title' => 'He/She, Do/Does, dan Pertanyaan',
                'summary' => 'Menggunakan -s/-es serta membuat pertanyaan dan jawaban dengan do atau does.',
                'minutes' => 18,
                'pairs' => ['dia bekerja' => 'he works', 'dia belajar' => 'she studies', 'apakah kamu suka?' => 'do you like?', 'apakah dia tinggal?' => 'does she live?'],
                'mcqs' => [
                    ['prompt' => 'My brother _____ English every day.', 'choices' => ['studies', 'study', 'studying'], 'answer' => 'studies', 'explanation' => 'Untuk he/she/it, study berubah menjadi studies.'],
                    ['prompt' => '_____ your mother work on Saturday?', 'choices' => ['Does', 'Do', 'Is'], 'answer' => 'Does', 'explanation' => 'Does digunakan untuk pertanyaan dengan she/he/it, lalu kata kerja kembali ke bentuk dasar.'],
                ],
                'true_false' => [
                    ['prompt' => 'Kalimat “Does he likes coffee?” sudah benar.', 'answer' => false, 'explanation' => 'Setelah does gunakan bentuk dasar: Does he like coffee?'],
                ],
                'writing' => 'Tulis tiga pertanyaan tentang rutinitas seorang teman, lalu buat jawaban pendeknya.',
                'hint' => 'Gunakan Does he/she ...? dan Yes, he/she does atau No, he/she doesn’t.',
            ],
            [
                'title' => 'Jam, Hari, dan Jadwal',
                'summary' => 'Membaca waktu serta memahami hari, tanggal, dan jadwal sederhana.',
                'minutes' => 16,
                'pairs' => ['setengah tujuh' => 'half past six', 'jam sembilan tepat' => 'nine o’clock', 'hari kerja' => 'weekday', 'akhir pekan' => 'weekend'],
                'mcqs' => [
                    ['prompt' => 'The class starts _____ Monday _____ nine o’clock.', 'choices' => ['on / at', 'at / on', 'in / in'], 'answer' => 'on / at', 'explanation' => 'Gunakan on untuk hari dan at untuk jam tertentu.'],
                    ['prompt' => 'Pesan: “Meet me at the library at 3:30.” Kapan pertemuannya?', 'choices' => ['Half past three.', 'A quarter past three.', 'Half past two.'], 'answer' => 'Half past three.', 'explanation' => '3:30 dibaca half past three.'],
                ],
                'true_false' => [
                    ['prompt' => 'Saturday dan Sunday biasanya disebut the weekend.', 'answer' => true, 'explanation' => 'Weekend adalah akhir pekan.'],
                ],
                'writing' => 'Buat jadwal singkat untuk tiga kegiatanmu dalam seminggu. Cantumkan hari dan jam.',
                'hint' => 'Contoh: I study English on Tuesday at 7 p.m.',
            ],
            [
                'title' => 'Makanan, A/An, Some, dan Any',
                'summary' => 'Menamai makanan serta berbicara tentang jumlah sederhana dan kebutuhan belanja.',
                'minutes' => 18,
                'pairs' => ['roti' => 'bread', 'sayuran' => 'vegetables', 'sebotol air' => 'a bottle of water', 'secangkir teh' => 'a cup of tea'],
                'mcqs' => [
                    ['prompt' => 'We need _____ rice and _____ apple.', 'choices' => ['some / an', 'a / some', 'an / a'], 'answer' => 'some / an', 'explanation' => 'Rice tidak dapat dihitung satuan sehingga memakai some; apple tunggal memakai an.'],
                    ['prompt' => 'Are there _____ eggs in the fridge?', 'choices' => ['any', 'a', 'much one'], 'answer' => 'any', 'explanation' => 'Any sering digunakan dalam pertanyaan dengan benda jamak atau tidak terhitung.'],
                ],
                'true_false' => [
                    ['prompt' => '“I would like a water” selalu merupakan bentuk terbaik untuk meminta air.', 'answer' => false, 'explanation' => 'Lebih alami: I would like some water atau a bottle/glass of water.'],
                ],
                'writing' => 'Buat daftar belanja enam benda, lalu tulis dua kalimat memakai some dan any.',
                'hint' => 'Contoh: We need some bread. We don’t have any eggs.',
            ],
            [
                'title' => 'Kesukaan, Hobi, dan Can/Can’t',
                'summary' => 'Mengatakan hal yang disukai serta kemampuan sederhana.',
                'minutes' => 16,
                'pairs' => ['berenang' => 'swim', 'menggambar' => 'draw', 'memasak' => 'cook', 'bermain gitar' => 'play the guitar'],
                'mcqs' => [
                    ['prompt' => 'Pilih kalimat yang benar.', 'choices' => ['I can swim.', 'I can to swim.', 'I cans swim.'], 'answer' => 'I can swim.', 'explanation' => 'Setelah can gunakan kata kerja dasar tanpa to.'],
                    ['prompt' => 'A: “Do you like reading?” B: “_____”', 'choices' => ['Yes, I do.', 'Yes, I can reading.', 'Yes, I am.'], 'answer' => 'Yes, I do.', 'explanation' => 'Pertanyaan Do you like ...? dijawab dengan do/don’t.'],
                ],
                'true_false' => [
                    ['prompt' => '“She can’t drive” berarti dia tidak bisa mengemudi.', 'answer' => true, 'explanation' => 'Can’t adalah bentuk negatif dari can.'],
                ],
                'writing' => 'Tulis lima kalimat tentang hobimu: dua hal yang kamu suka, dua kemampuanmu, dan satu hal yang belum bisa kamu lakukan.',
                'hint' => 'Gunakan I like ..., I can ..., dan I can’t ... yet.',
            ],
            [
                'title' => 'Pakaian, Cuaca, dan Present Continuous',
                'summary' => 'Mendeskripsikan cuaca, pakaian, dan kegiatan yang sedang terjadi.',
                'minutes' => 18,
                'pairs' => ['jaket' => 'jacket', 'celana panjang' => 'trousers', 'hujan' => 'raining', 'cerah' => 'sunny'],
                'mcqs' => [
                    ['prompt' => 'Look! Rani _____ a blue jacket.', 'choices' => ['is wearing', 'wears now', 'wearing is'], 'answer' => 'is wearing', 'explanation' => 'Kegiatan yang sedang terlihat memakai be + verb-ing.'],
                    ['prompt' => 'It is raining. What do you need?', 'choices' => ['An umbrella.', 'Sunglasses for snow.', 'A plate.'], 'answer' => 'An umbrella.', 'explanation' => 'Umbrella digunakan ketika hujan.'],
                ],
                'true_false' => [
                    ['prompt' => '“They are play football now” adalah kalimat Present Continuous yang benar.', 'answer' => false, 'explanation' => 'Bentuk benar: They are playing football now.'],
                ],
                'writing' => 'Bayangkan suasana di taman. Tulis lima kalimat tentang cuaca, pakaian orang, dan kegiatan yang sedang mereka lakukan.',
                'hint' => 'Gunakan It is ..., He/She is wearing ..., dan They are ...-ing.',
            ],
            [
                'title' => 'Tempat di Kota dan Arah',
                'summary' => 'Menamai tempat umum, menanyakan lokasi, dan mengikuti petunjuk arah sederhana.',
                'minutes' => 18,
                'pairs' => ['perpustakaan' => 'library', 'rumah sakit' => 'hospital', 'belok kiri' => 'turn left', 'jalan lurus' => 'go straight'],
                'mcqs' => [
                    ['prompt' => 'A: “Excuse me, where is the bank?” B: “_____”', 'choices' => ['It’s next to the post office.', 'I bank every day.', 'It is five dollars.'], 'answer' => 'It’s next to the post office.', 'explanation' => 'Pertanyaan where meminta lokasi.'],
                    ['prompt' => 'Instruksi: “Go straight and turn right.” Apa yang dilakukan lebih dahulu?', 'choices' => ['Go straight.', 'Turn right.', 'Go home.'], 'answer' => 'Go straight.', 'explanation' => 'Urutan instruksi mengikuti urutan frasa yang disebutkan.'],
                ],
                'true_false' => [
                    ['prompt' => '“Opposite the school” berarti berada di sebelah sekolah.', 'answer' => false, 'explanation' => 'Opposite berarti berhadapan/di seberang; next to berarti di sebelah.'],
                ],
                'writing' => 'Tulis petunjuk arah sederhana dari rumahmu ke satu tempat yang kamu kenal.',
                'hint' => 'Gunakan go straight, turn left/right, next to, dan opposite.',
            ],
            [
                'title' => 'Belanja, Harga, dan Permintaan Sopan',
                'summary' => 'Memahami harga serta meminta barang dan bantuan dengan sopan.',
                'minutes' => 18,
                'pairs' => ['berapa harganya?' => 'how much is it?', 'murah' => 'cheap', 'mahal' => 'expensive', 'uang kembalian' => 'change'],
                'mcqs' => [
                    ['prompt' => 'A: “Can I have this T-shirt, please?” B: “_____”', 'choices' => ['Of course.', 'It can shirt.', 'Yesterday please.'], 'answer' => 'Of course.', 'explanation' => 'Of course adalah respons sopan ketika menyetujui permintaan.'],
                    ['prompt' => 'Label: “Notebook — Rp15,000”. Pertanyaan yang sesuai adalah ...', 'choices' => ['How much is the notebook?', 'Where notebook live?', 'How many old is it?'], 'answer' => 'How much is the notebook?', 'explanation' => 'How much digunakan untuk menanyakan harga.'],
                ],
                'true_false' => [
                    ['prompt' => 'Menambahkan please dapat membuat permintaan terdengar lebih sopan.', 'answer' => true, 'explanation' => 'Please umum dipakai dalam permintaan sederhana dan sopan.'],
                ],
                'writing' => 'Buat dialog enam baris antara pembeli dan penjual. Tanyakan barang, ukuran atau jumlah, dan harga.',
                'hint' => 'Gunakan Can I have ...?, How much ...?, dan Thank you.',
            ],
            [
                'title' => 'Kemarin dan Simple Past Dasar',
                'summary' => 'Menceritakan kegiatan lampau sederhana dengan was/were dan kata kerja umum.',
                'minutes' => 20,
                'pairs' => ['kemarin' => 'yesterday', 'berada/adalah' => 'was', 'pergi' => 'went', 'melihat' => 'saw'],
                'mcqs' => [
                    ['prompt' => 'Yesterday, we _____ at home.', 'choices' => ['were', 'are', 'was'], 'answer' => 'were', 'explanation' => 'Subjek we memakai were untuk bentuk lampau be.'],
                    ['prompt' => 'I _____ my grandmother last Sunday.', 'choices' => ['visited', 'visit', 'am visiting yesterday'], 'answer' => 'visited', 'explanation' => 'Last Sunday menandai waktu lampau, sehingga visit menjadi visited.'],
                ],
                'true_false' => [
                    ['prompt' => 'Bentuk lampau dari go adalah goed.', 'answer' => false, 'explanation' => 'Go adalah kata kerja tidak beraturan: go → went.'],
                ],
                'writing' => 'Tulis lima kalimat tentang kegiatanmu kemarin.',
                'hint' => 'Mulai dengan Yesterday, I ... dan gunakan was/were atau kata kerja lampau sederhana.',
            ],
            [
                'title' => 'Pesan Pendek dan Percakapan',
                'summary' => 'Membaca pesan sederhana, menemukan informasi khusus, dan memilih respons yang sesuai.',
                'minutes' => 20,
                'pairs' => ['terlambat' => 'late', 'menunggu' => 'wait', 'bertemu' => 'meet', 'membawa' => 'bring'],
                'mcqs' => [
                    ['prompt' => 'Pesan: “Hi Ana, I’m at the library. Please bring my blue notebook. See you at 4.” Apa yang harus Ana bawa?', 'choices' => ['A blue notebook.', 'A library card.', 'Four books.'], 'answer' => 'A blue notebook.', 'explanation' => 'Informasi khusus terdapat setelah kata bring.'],
                    ['prompt' => 'A: “Sorry, I’m late.” B: “_____”', 'choices' => ['That’s okay.', 'It is a red bus.', 'I late yesterday.'], 'answer' => 'That’s okay.', 'explanation' => 'That’s okay adalah respons wajar terhadap permintaan maaf ringan.'],
                ],
                'true_false' => [
                    ['prompt' => 'Pada pesan di atas, mereka akan bertemu pukul empat.', 'answer' => true, 'explanation' => 'See you at 4 menunjukkan waktu pertemuan.'],
                ],
                'writing' => 'Tulis pesan singkat kepada teman: sebutkan lokasimu, satu benda yang perlu dibawa, dan waktu bertemu.',
                'hint' => 'Buat 3–4 kalimat pendek seperti pesan chat.',
            ],
            [
                'title' => 'Cerita Pendek dan Ide Utama',
                'summary' => 'Membaca cerita sangat pendek, mengenali urutan kejadian, dan menemukan ide utama.',
                'minutes' => 22,
                'pairs' => ['pertama' => 'first', 'kemudian' => 'then', 'setelah itu' => 'after that', 'akhirnya' => 'finally'],
                'mcqs' => [
                    ['prompt' => 'Teks: “Mia wakes up early. She feeds her cat, eats breakfast, and walks to school. She likes the quiet morning.” Apa yang dilakukan Mia setelah bangun?', 'choices' => ['She feeds her cat.', 'She walks home.', 'She goes back to sleep.'], 'answer' => 'She feeds her cat.', 'explanation' => 'Kalimat kedua menyebutkan tindakan pertama setelah bangun.'],
                    ['prompt' => 'Judul terbaik untuk teks tersebut adalah ...', 'choices' => ['Mia’s Morning', 'A Busy Hospital', 'Shopping at Night'], 'answer' => 'Mia’s Morning', 'explanation' => 'Semua kalimat membahas rutinitas pagi Mia.'],
                ],
                'true_false' => [
                    ['prompt' => 'Mia pergi ke sekolah dengan berjalan kaki.', 'answer' => true, 'explanation' => 'Walks to school berarti berjalan kaki ke sekolah.'],
                ],
                'writing' => 'Tulis cerita pendek 5–6 kalimat tentang satu pagi yang menyenangkan.',
                'hint' => 'Susun dengan first, then, after that, dan finally.',
            ],
            [
                'title' => 'Subject dan Object Pronouns',
                'summary' => 'Membedakan kata ganti sebagai pelaku dan penerima tindakan dalam kalimat sederhana.',
                'minutes' => 18,
                'pairs' => ['saya (pelaku)' => 'I', 'saya (objek)' => 'me', 'mereka (pelaku)' => 'they', 'mereka (objek)' => 'them'],
                'mcqs' => [
                    ['prompt' => 'Rina is my friend. I see _____ at school every day.', 'choices' => ['she', 'her', 'hers'], 'answer' => 'her', 'explanation' => 'Setelah kata kerja see, gunakan object pronoun her.'],
                    ['prompt' => 'My parents are at home. _____ are watching TV.', 'choices' => ['Them', 'They', 'Their'], 'answer' => 'They', 'explanation' => 'They menjadi subjek atau pelaku dalam kalimat.'],
                ],
                'true_false' => [
                    ['prompt' => 'Kalimat “Please help me” memakai object pronoun dengan benar.', 'answer' => true, 'explanation' => 'Me adalah bentuk objek dari I dan tepat sesudah help.'],
                ],
                'writing' => 'Tulis enam kalimat pendek dengan I/me, he/him, she/her, dan they/them. Garisbawahi kata gantinya jika kamu mengerjakan di buku.',
                'hint' => 'Gunakan kata ganti subjek sebelum kata kerja dan kata ganti objek sesudah kata kerja atau preposisi.',
            ],
            [
                'title' => "Possessive ’s dan Whose",
                'summary' => 'Menanyakan dan menyatakan pemilik benda dengan whose, possessive adjective, dan apostrof-s.',
                'minutes' => 18,
                'pairs' => ['milik siapa?' => 'whose?', 'tas Rani' => "Rani’s bag", 'milik kami' => 'ours', 'milik mereka' => 'theirs'],
                'mcqs' => [
                    ['prompt' => '_____ jacket is this?', 'choices' => ['Who', 'Whose', 'Who’s name'], 'answer' => 'Whose', 'explanation' => 'Whose digunakan untuk menanyakan kepemilikan.'],
                    ['prompt' => 'This is _____ bicycle.', 'choices' => ["Andi’s", 'Andis', 'Andi is'], 'answer' => "Andi’s", 'explanation' => 'Tambahkan apostrof-s pada nama tunggal untuk menunjukkan kepemilikan.'],
                ],
                'true_false' => [
                    ['prompt' => '“This book is mine” dan “This is my book” memiliki arti kepemilikan yang sama.', 'answer' => true, 'explanation' => 'Mine berdiri sendiri; my harus diikuti kata benda.'],
                ],
                'writing' => 'Lihat lima benda di sekitarmu. Tulis siapa pemilik setiap benda dengan dua pola berbeda.',
                'hint' => 'Contoh: This is Sinta’s pen. The pen is hers.',
            ],
            [
                'title' => 'Have Got dan Has Got',
                'summary' => 'Menyatakan kepemilikan dan ciri fisik memakai have got atau has got.',
                'minutes' => 18,
                'pairs' => ['punya rambut panjang' => 'has got long hair', 'punya dua saudara' => 'have got two siblings', 'belum punya' => "haven’t got", 'apakah dia punya?' => 'has he got?'],
                'mcqs' => [
                    ['prompt' => 'My brother _____ a new bicycle.', 'choices' => ['have got', 'has got', 'got have'], 'answer' => 'has got', 'explanation' => 'He, she, dan it memakai has got.'],
                    ['prompt' => '_____ you got a dictionary?', 'choices' => ['Have', 'Has', 'Do got'], 'answer' => 'Have', 'explanation' => 'Pertanyaan untuk you dimulai dengan Have you got ...?'],
                ],
                'true_false' => [
                    ['prompt' => 'Bentuk negatif “She hasn’t got a cat” sudah benar.', 'answer' => true, 'explanation' => 'Has not dapat disingkat menjadi hasn’t.'],
                ],
                'writing' => 'Tulis lima kalimat tentang barang, keluarga, atau ciri fisik yang kamu dan satu orang lain miliki.',
                'hint' => 'Pakai I have got ... dan He/She has got .... Tambahkan satu kalimat negatif.',
            ],
            [
                'title' => 'Frequency Adverbs',
                'summary' => 'Menjelaskan seberapa sering suatu kegiatan dilakukan dengan adverbia frekuensi.',
                'minutes' => 19,
                'pairs' => ['selalu' => 'always', 'biasanya' => 'usually', 'kadang-kadang' => 'sometimes', 'tidak pernah' => 'never'],
                'mcqs' => [
                    ['prompt' => 'Pilih susunan yang paling tepat.', 'choices' => ['I usually walk to school.', 'I walk usually to school.', 'Usually I to school walk.'], 'answer' => 'I usually walk to school.', 'explanation' => 'Adverbia frekuensi biasanya berada sebelum kata kerja utama.'],
                    ['prompt' => 'Riko tidak pernah minum kopi. Kalimat yang tepat adalah ...', 'choices' => ['Riko never drinks coffee.', 'Riko doesn’t never drinks coffee.', 'Riko drinks coffee never.'], 'answer' => 'Riko never drinks coffee.', 'explanation' => 'Never sudah bermakna negatif sehingga tidak memerlukan doesn’t.'],
                ],
                'true_false' => [
                    ['prompt' => 'Dalam “She is often busy”, often berada setelah bentuk be.', 'answer' => true, 'explanation' => 'Adverbia frekuensi biasanya ditempatkan setelah am/is/are.'],
                ],
                'writing' => 'Tulis enam kebiasaanmu dengan always, usually, often, sometimes, rarely, dan never.',
                'hint' => 'Perhatikan posisi kata frekuensi sebelum kata kerja utama, tetapi sesudah be.',
            ],
            [
                'title' => 'Imperatives dan Instruksi Kelas',
                'summary' => 'Memahami serta memberi instruksi, larangan, dan urutan tindakan sederhana.',
                'minutes' => 17,
                'pairs' => ['buka bukumu' => 'open your book', 'dengarkan baik-baik' => 'listen carefully', 'jangan berlari' => "don’t run", 'silakan duduk' => 'please sit down'],
                'mcqs' => [
                    ['prompt' => 'Guru ingin siswa menutup pintu. Instruksi yang tepat adalah ...', 'choices' => ['Close the door, please.', 'You closing the door.', 'Do the door close?'], 'answer' => 'Close the door, please.', 'explanation' => 'Imperative dimulai dengan bentuk dasar kata kerja.'],
                    ['prompt' => 'Pilih larangan yang benar.', 'choices' => ["Don’t write here.", 'Not write here.', 'You no writing here.'], 'answer' => "Don’t write here.", 'explanation' => 'Larangan sederhana memakai Don’t + kata kerja dasar.'],
                ],
                'true_false' => [
                    ['prompt' => 'Kata please dapat diletakkan di awal atau akhir instruksi untuk membuatnya lebih sopan.', 'answer' => true, 'explanation' => 'Keduanya benar: Please sit down. / Sit down, please.'],
                ],
                'writing' => 'Tulis enam instruksi untuk kegiatan belajar: empat perintah positif dan dua larangan.',
                'hint' => 'Mulai langsung dengan kata kerja: Read ..., Write ..., Listen ..., Don’t ....',
            ],
            [
                'title' => 'Tubuh dan Kesehatan Dasar',
                'summary' => 'Menamai bagian tubuh, mengatakan keluhan ringan, dan memahami saran kesehatan sederhana.',
                'minutes' => 20,
                'pairs' => ['kepala' => 'head', 'sakit tenggorokan' => 'sore throat', 'beristirahat' => 'rest', 'minum air' => 'drink water'],
                'mcqs' => [
                    ['prompt' => 'A: “What’s the matter?” B: “_____”', 'choices' => ['I’ve got a headache.', 'My head is table.', 'I am a hospital.'], 'answer' => 'I’ve got a headache.', 'explanation' => 'I’ve got a ... adalah pola umum untuk menyatakan keluhan kesehatan.'],
                    ['prompt' => 'Saran yang tepat untuk orang yang lelah adalah ...', 'choices' => ['You should rest.', 'You should to resting.', 'You are rest yesterday.'], 'answer' => 'You should rest.', 'explanation' => 'Sesudah should gunakan kata kerja dasar tanpa to.'],
                ],
                'true_false' => [
                    ['prompt' => '“My stomach hurts” berarti perut saya terasa sakit.', 'answer' => true, 'explanation' => 'Hurts menyatakan bagian tubuh yang terasa sakit.'],
                ],
                'writing' => 'Buat dialog enam baris antara seseorang yang kurang sehat dan temannya yang memberi dua saran sederhana.',
                'hint' => 'Gunakan What’s the matter?, I’ve got ..., dan You should ....',
            ],
            [
                'title' => 'Transportasi dan Perjalanan',
                'summary' => 'Membicarakan alat transportasi, tujuan, waktu berangkat, dan tiket sederhana.',
                'minutes' => 20,
                'pairs' => ['naik bus' => 'by bus', 'stasiun kereta' => 'train station', 'tiket pulang-pergi' => 'return ticket', 'berangkat' => 'leave'],
                'mcqs' => [
                    ['prompt' => 'How do you go to work?', 'choices' => ['I go by bus.', 'I go at Monday.', 'I am going work name.'], 'answer' => 'I go by bus.', 'explanation' => 'By + alat transportasi menjelaskan cara bepergian.'],
                    ['prompt' => 'The train leaves _____ 7:30.', 'choices' => ['at', 'on', 'by'], 'answer' => 'at', 'explanation' => 'Gunakan at untuk waktu yang tepat.'],
                ],
                'true_false' => [
                    ['prompt' => '“A return ticket” adalah tiket untuk pergi dan kembali.', 'answer' => true, 'explanation' => 'Return ticket mencakup perjalanan menuju tujuan dan perjalanan pulang.'],
                ],
                'writing' => 'Tulis rencana perjalanan singkat: tujuan, transportasi, waktu berangkat, dan barang yang kamu bawa.',
                'hint' => 'Gunakan I’m going to ..., I’m travelling by ..., dan It leaves at ....',
            ],
            [
                'title' => 'Comparative Adjectives',
                'summary' => 'Membandingkan dua orang, benda, atau tempat dengan bentuk comparative sederhana.',
                'minutes' => 21,
                'pairs' => ['lebih tinggi' => 'taller', 'lebih besar' => 'bigger', 'lebih menarik' => 'more interesting', 'lebih baik' => 'better'],
                'mcqs' => [
                    ['prompt' => 'An elephant is _____ than a cat.', 'choices' => ['bigger', 'more big', 'biggest than'], 'answer' => 'bigger', 'explanation' => 'Kata sifat pendek big menjadi bigger dan diikuti than.'],
                    ['prompt' => 'Pilih kalimat yang benar.', 'choices' => ['This book is more interesting than that one.', 'This book is interestinger that one.', 'This book more interesting from that one.'], 'answer' => 'This book is more interesting than that one.', 'explanation' => 'Kata sifat panjang umumnya memakai more + adjective + than.'],
                ],
                'true_false' => [
                    ['prompt' => 'Bentuk comparative dari good adalah better.', 'answer' => true, 'explanation' => 'Good memiliki bentuk tidak beraturan: good → better.'],
                ],
                'writing' => 'Bandingkan dua tempat, dua orang, atau dua benda dalam enam kalimat.',
                'hint' => 'Pakai adjective + -er atau more + adjective, lalu tambahkan than.',
            ],
            [
                'title' => 'Rencana dengan Going To dan Undangan',
                'summary' => 'Menyatakan rencana dekat serta membuat, menerima, dan menolak undangan sederhana.',
                'minutes' => 22,
                'pairs' => ['akhir pekan ini' => 'this weekend', 'berencana' => 'plan', 'mau ikut?' => 'would you like to come?', 'kedengarannya bagus' => 'that sounds great'],
                'mcqs' => [
                    ['prompt' => 'We _____ visit our grandparents this Sunday.', 'choices' => ['are going to', 'is going', 'going to are'], 'answer' => 'are going to', 'explanation' => 'We memakai are + going to + kata kerja dasar.'],
                    ['prompt' => 'A: “Would you like to watch a film tonight?” B: “_____”', 'choices' => ['Yes, I’d love to.', 'Yes, I am like.', 'I watched invitation.'], 'answer' => 'Yes, I’d love to.', 'explanation' => 'I’d love to adalah respons positif dan sopan terhadap undangan.'],
                ],
                'true_false' => [
                    ['prompt' => '“Sorry, I can’t. I have to work” adalah cara sederhana dan sopan untuk menolak undangan.', 'answer' => true, 'explanation' => 'Permintaan maaf singkat dan alasan membuat penolakan terdengar sopan.'],
                ],
                'writing' => 'Buat percakapan delapan baris: undang teman melakukan sesuatu, tentukan waktu dan tempat, lalu beri respons.',
                'hint' => 'Gunakan Would you like to ...?, I’d love to, dan We’re going to ....',
            ],
            [
                'title' => 'Review Terpadu A1 Movers',
                'summary' => 'Menggabungkan perkenalan, rutinitas, tempat, waktu, pesan, dan tulisan sederhana.',
                'minutes' => 28,
                'pairs' => ['memperkenalkan' => 'introduce', 'mendeskripsikan' => 'describe', 'menanyakan' => 'ask', 'menjawab' => 'answer'],
                'mcqs' => [
                    ['prompt' => 'Profil: “Leo is 17. He lives in Manado. He studies in the morning and plays basketball on Saturday.” Kapan Leo belajar?', 'choices' => ['In the morning.', 'On Saturday night.', 'When he is in Manado.'], 'answer' => 'In the morning.', 'explanation' => 'Informasi waktunya disebut langsung setelah studies.'],
                    ['prompt' => 'Pilih pertanyaan yang jawabannya “I live in [Kota].”', 'choices' => ['Where do you live?', 'What time is it?', 'Can you swim?'], 'answer' => 'Where do you live?', 'explanation' => 'Where menanyakan tempat.'],
                    ['prompt' => 'Pilih kalimat yang seluruh bagiannya benar.', 'choices' => ['My sister goes to school at seven.', 'My sister go to school in seven.', 'My sister is go school seven.'], 'answer' => 'My sister goes to school at seven.', 'explanation' => 'She memakai goes, dan waktu tertentu memakai at.'],
                ],
                'true_false' => [
                    ['prompt' => 'Pembelajar A1 diharapkan mampu memberi informasi sederhana tentang dirinya dan memahami teks sangat pendek tentang hal familiar.', 'answer' => true, 'explanation' => 'Kemampuan tersebut merupakan inti penggunaan bahasa pada CEFR A1.'],
                    ['prompt' => 'Pada A1, jawaban harus selalu memakai kalimat panjang dan kosakata akademis.', 'answer' => false, 'explanation' => 'A1 berfokus pada kata, frasa, dan kalimat sederhana yang jelas.'],
                ],
                'writing' => 'Buat profil lengkap 8–10 kalimat tentang dirimu: nama, asal, keluarga, rutinitas, kesukaan, kemampuan, dan rencana sederhana untuk akhir pekan.',
                'hint' => 'Gunakan kalimat pendek yang benar. Hubungkan beberapa ide dengan and, but, lalu then.',
            ],
        ];
    }

    private function preA1Units(): array
    {
        return $this->loadUnits('pre_a1_learning_activities.json');
    }

    private function a1Units(): array
    {
        $review = $this->pickLegacyA1(['Review Terpadu A1 Movers']);

        return array_merge($this->pickLegacyA1([
            'Negara, Kota, dan Bahasa',
            'Rumah dan There Is/Are',
            'Rutinitas dan Simple Present',
            'He/She, Do/Does, dan Pertanyaan',
            'Jam, Hari, dan Jadwal',
            'Makanan, A/An, Some, dan Any',
            'Kesukaan, Hobi, dan Can/Can’t',
            'Kemarin dan Simple Past Dasar',
            'Pesan Pendek dan Percakapan',
            'Cerita Pendek dan Ide Utama',
            'Subject dan Object Pronouns',
            'Possessive ’s dan Whose',
            'Have Got dan Has Got',
            'Frequency Adverbs',
            'Transportasi dan Perjalanan',
        ]), $this->loadUnits('a1_movers_extra_learning_activities.json'), $review);
    }

    private function a2Units(): array
    {
        $units = $this->loadUnits('a2_learning_activities.json');
        $review = array_pop($units);

        return array_merge($this->pickLegacyA1([
            'Tempat di Kota dan Arah',
            'Belanja, Harga, dan Permintaan Sopan',
            'Tubuh dan Kesehatan Dasar',
            'Comparative Adjectives',
            'Rencana dengan Going To dan Undangan',
        ]), $units, [$review]);
    }

    private function pickLegacyA1(array $titles): array
    {
        $units = collect($this->legacyA1Units())->keyBy('title');

        return collect($titles)->map(fn (string $title) => $units->get($title) ?? throw new \RuntimeException("Unit A1 tidak ditemukan: {$title}"))->all();
    }

    private function loadUnits(string $file): array
    {
        return json_decode(
            file_get_contents(database_path('seeders/data/'.$file)),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }
}
