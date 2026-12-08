<?php

/*
 * Fungsi pembantu seluruh aplikasi.
 *
 * Sebelumnya semua fungsi ini tinggal di routes/web.php. Masalahnya,
 * route:cache tidak pernah memuat isi berkas rute, sehingga fungsi di sana
 * lenyap begitu rute di-cache dan seluruh situs mati. Sejak dipindah ke
 * sini dan dimuat lewat autoload.files di composer.json, fungsi selalu ada
 * dan route:cache aman dijalankan.
 */

use App\Models\Appointment;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\LearningPlan;
use App\Models\Lesson;
use App\Models\LessonSession;
use App\Models\Program;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ResourceItem;
use App\Models\StudentInvoice;
use App\Models\StudentReport;
use App\Models\Submission;
use App\Models\User;
use App\Support\BackendProgressSync;
use App\Support\SimplePdf;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;

if (! function_exists('grovehill_is_staff')) {
    function grovehill_is_staff(): bool
    {
        return Auth::check() && in_array(Auth::user()->role, ['admin', 'instructor'], true);
    }
}

if (! function_exists('grovehill_money')) {
    function grovehill_money(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('grovehill_whatsapp_number')) {
    function grovehill_whatsapp_number(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }
}

if (! function_exists('grovehill_student_instructor_contact')) {
    function grovehill_student_instructor_contact(User $student): array
    {
        $fallbackNumber = '6280000000001';
        $name = trim((string) ($student->instructor_name ?: 'Instruktur'));
        $rawPhone = null;

        try {
            if ($student->backend_student_id) {
                $backendInstructor = DB::table('report_card_app_student as s')
                    ->leftJoin('report_card_app_instructor as i', 'i.id', '=', 's.instructor_id')
                    ->where('s.id', $student->backend_student_id)
                    ->select([
                        'i.panggilan as instructor_nickname',
                        'i.nama_lengkap as instructor_name',
                        'i.telp as instructor_phone',
                    ])
                    ->first();

                if ($backendInstructor) {
                    $name = trim((string) (
                        $backendInstructor->instructor_nickname
                        ?: $backendInstructor->instructor_name
                        ?: $name
                    ));
                    $rawPhone = $backendInstructor->instructor_phone ?: null;
                }
            }
        } catch (\Throwable $e) {
            $rawPhone = null;
        }

        $number = grovehill_whatsapp_number($rawPhone) ?: $fallbackNumber;
        $studentName = trim((string) ($student->nickname ?: strtok($student->name, ' ') ?: $student->name));
        $message = trim('Halo '.$name.', saya '.$studentName.'. Saya mau bertanya tentang les Grovehill.');

        return [
            'name' => $name ?: 'Instruktur',
            'number' => $number,
            'url' => 'https://wa.me/'.$number.'?text='.rawurlencode($message),
            'is_fallback' => $number === $fallbackNumber && grovehill_whatsapp_number($rawPhone) === null,
        ];
    }
}

if (! function_exists('grovehill_student_text')) {
    function grovehill_student_text(?string $text): string
    {
        return str_ireplace(
            ['database backend', 'backend'],
            ['sistem Grovehill', 'sistem Grovehill'],
            (string) $text,
        );
    }
}

if (! function_exists('grovehill_portal_guides')) {
    function grovehill_portal_guides(): array
    {
        return [
            'beranda' => [
                'slug' => 'beranda',
                'label' => 'Beranda',
                'tone' => 'blue',
                'title' => 'Memakai halaman utama & menu',
                'summary' => 'Mulai dari Home: lihat Meet, latihan bebas, dan progres sesi, lalu kenali menu di bawah layar.',
                'sections' => [
                    [
                        'heading' => 'Kenali menu di bawah',
                        'body' => 'Di bagian bawah ada menu Home, Sesi, Pustaka, Latihan, dan Lainnya. Ketuk Latihan untuk membuka koleksi CEFR; ketuk Lainnya untuk Profil, Kemampuan Bloom, Panduan, dan Kontak instruktur.',
                    ],
                    [
                        'heading' => 'Masuk Google Meet',
                        'body' => 'Saat instruktur membuka kelas online, tombol Masuk Google Meet muncul di halaman Home. Ketuk untuk langsung bergabung ke sesi belajar.',
                    ],
                    [
                        'heading' => 'Buka latihan & progres sesi',
                        'body' => 'Home menampilkan jalan pintas menuju latihan A1 Movers dan ringkasan progres sesi. Latihan bersifat bebas dan tidak dicatat sebagai kewajiban.',
                    ],
                    [
                        'heading' => 'Ikon di pojok atas',
                        'body' => 'Di kanan atas ada ikon lonceng (Notifikasi) dan tanda tanya (Panduan ini). Pakai keduanya kapan saja untuk cek pengingat atau membaca cara pakai.',
                    ],
                ],
            ],
            'materi' => [
                'slug' => 'materi',
                'label' => 'Materi',
                'tone' => 'green',
                'title' => 'Membaca materi bulanan',
                'summary' => 'Materi terbit tiap bulan berisi beberapa pertemuan. Putar roda bulan untuk berpindah periode.',
                'sections' => [
                    [
                        'heading' => 'Putar roda bulan',
                        'body' => 'Ketuk nama bulan di atas daftar untuk memunculkan roda pemilih bulan, lalu geser dan pilih bulannya. Panah kiri-kanan otomatis melompati bulan yang belum ada materinya.',
                    ],
                    [
                        'heading' => 'Buka pertemuan',
                        'body' => 'Tiap bulan berisi beberapa pertemuan. Ketuk satu pertemuan untuk membaca materinya yang tersusun rapi seperti artikel: judul, penjelasan, kutipan, daftar, dan pertanyaan latihan.',
                    ],
                    [
                        'heading' => 'Tanda Selesai',
                        'body' => 'Pertemuan yang sudah dipelajari diberi tanda hijau Selesai. Pertemuan tanpa tanda berarti belum ditandai selesai oleh instruktur.',
                    ],
                    [
                        'heading' => 'Ikuti tautan (lihat ...)',
                        'body' => 'Di dalam materi kadang ada tautan (lihat ...). Ketuk untuk melompat ke pertemuan lain yang berhubungan, lalu pakai panah kembali di pojok kiri atas untuk balik.',
                    ],
                ],
            ],
            'latihan' => [
                'slug' => 'latihan',
                'label' => 'Latihan',
                'tone' => 'yellow',
                'title' => 'Memakai koleksi latihan CEFR',
                'summary' => 'Pilih tingkat, buka latihan secara berurutan, lalu periksa kunci dan pembahasan sendiri.',
                'sections' => [
                    [
                        'heading' => 'Mulai dari A1 Movers',
                        'body' => 'A1 Movers dimulai dari alfabet dan perkenalan, lalu bergerak ke keluarga, rumah, rutinitas, percakapan, pesan pendek, dan review terpadu.',
                    ],
                    [
                        'heading' => 'Kerjakan secara berurutan',
                        'body' => 'Nomor latihan menunjukkan urutan kesulitan. Mulai dari nomor pertama jika kamu masih pemula, atau pilih topik tertentu untuk mengulang.',
                    ],
                    [
                        'heading' => 'Gunakan kunci dengan bijak',
                        'body' => 'Coba jawab sendiri terlebih dahulu. Setelah itu, buka Kunci dan pembahasan untuk membandingkan jawaban serta memahami alasannya.',
                    ],
                    [
                        'heading' => 'Latihan tidak dilacak',
                        'body' => 'Halaman Latihan adalah koleksi bebas. Tidak ada nilai, tenggat, status selesai, atau kewajiban mengumpulkan jawaban.',
                    ],
                ],
            ],
            'notifikasi' => [
                'slug' => 'notifikasi',
                'label' => 'Notifikasi',
                'tone' => 'blue',
                'title' => 'Menyalakan & membaca notifikasi',
                'summary' => 'Izinkan notifikasi agar pengingat Meet dan jadwal sesi muncul tepat waktu, lalu cek di pusat notifikasi.',
                'sections' => [
                    [
                        'heading' => 'Izinkan notifikasi',
                        'body' => 'Saat pertama membuka portal muncul ajakan Izinkan notifikasi. Ketuk Izinkan agar browser boleh mengirim pengingat. Kalau tak sengaja terblokir, aktifkan lagi lewat ikon gembok di address bar.',
                    ],
                    [
                        'heading' => 'Buka pusat notifikasi',
                        'body' => 'Ketuk ikon lonceng di pojok kanan atas untuk melihat pemberitahuan Meet aktif dan jadwal sesi.',
                    ],
                    [
                        'heading' => 'Pengingat tetap jalan',
                        'body' => 'Selama notifikasi aktif, pengingat bisa muncul walau kamu sedang membuka halaman lain, sehingga kamu tidak ketinggalan kelas.',
                    ],
                ],
            ],
            'profil' => [
                'slug' => 'profil',
                'label' => 'Profil',
                'tone' => 'green',
                'title' => 'Mengatur profil',
                'summary' => 'Cek data diri, ganti foto profil, dan keluar dari akun. Buka lewat menu Lainnya.',
                'sections' => [
                    [
                        'heading' => 'Buka lewat Lainnya',
                        'body' => 'Ketuk Lainnya lalu pilih Profil untuk melihat nama, level, instruktur, paket belajar, dan ringkasan aktivitasmu.',
                    ],
                    [
                        'heading' => 'Ganti foto profil',
                        'body' => 'Ketuk foto profil untuk memasang foto baru. Kamu bisa memotong fotonya dulu sebelum menyimpan.',
                    ],
                    [
                        'heading' => 'Keluar dari akun',
                        'body' => 'Gunakan tombol Keluar di bagian bawah profil saat selesai memakai portal, terutama di perangkat bersama.',
                    ],
                ],
            ],
            'kontak' => [
                'slug' => 'kontak',
                'label' => 'Kontak',
                'tone' => 'yellow',
                'title' => 'Menghubungi instruktur',
                'summary' => 'Ada pertanyaan? Hubungi instrukturmu langsung dari portal.',
                'sections' => [
                    [
                        'heading' => 'Lewat menu Lainnya',
                        'body' => 'Ketuk Lainnya lalu pilih Kontak instruktur untuk membuka chat WhatsApp ke instrukturmu.',
                    ],
                    [
                        'heading' => 'Saat sesi berlangsung',
                        'body' => 'Kamu juga bisa bertanya langsung ke instruktur saat sesi belajar atau ketika Meet sedang berjalan.',
                    ],
                ],
            ],
        ];
    }
}

if (! function_exists('grovehill_portal_notification_items')) {
    function grovehill_portal_notification_items(User $student): \Illuminate\Support\Collection
    {
        $items = collect();
        $now = now();
        $at = fn ($value) => $value instanceof Carbon
            ? $value->copy()
            : ($value ? Carbon::parse($value) : now());

        $push = function (array $item) use (&$items, $at) {
            $itemAt = $at($item['at'] ?? null);
            $item['at'] = $itemAt;
            $item['priority'] = (int) ($item['priority'] ?? 20);
            $item['tone'] = $item['tone'] ?? 'blue';
            $item['category'] = $item['category'] ?? 'Info';
            $item['action'] = $item['action'] ?? 'Buka';
            $item['external'] = (bool) ($item['external'] ?? false);
            $item['key'] = $item['key'] ?? sha1(($item['title'] ?? '').'|'.($item['body'] ?? '').'|'.$itemAt->timestamp);
            $items->push($item);
        };

        $readySession = LessonSession::query()
            ->where('user_id', $student->id)
            ->where('status', 'ready')
            ->where('scheduled_at', '>=', $now->copy()->subHours(3))
            ->orderBy('scheduled_at')
            ->first();

        if ($readySession || $student->meet_unlocked) {
            $push([
                'key' => 'meet-'.sha1($student->id.'|'.($readySession?->id ?? 'manual').'|'.($student->meet_link ?? '')),
                'category' => 'Meet',
                'tone' => 'green',
                'title' => 'Meet sudah aktif',
                'body' => $readySession
                    ? $readySession->focus.' siap dimulai.'
                    : 'Instruktur sudah membuka room online untuk sesi kamu.',
                'meta' => $readySession
                    ? $readySession->scheduled_at->locale('id')->translatedFormat('l, d M Y - H:i')
                    : 'Room dibuka manual oleh instruktur',
                'at' => $readySession?->scheduled_at ?? now(),
                'priority' => 100,
                'url' => $student->meet_link ?: route('portal'),
                'action' => $student->meet_link ? 'Masuk Meet' : 'Buka portal',
                'external' => (bool) $student->meet_link,
            ]);
        }

        $courseIds = Enrollment::query()->where('user_id', $student->id)->pluck('course_id');

        Quiz::query()
            ->with(['attempts' => fn ($query) => $query->where('user_id', $student->id)])
            ->where('status', 'published')
            ->whereIn('course_id', $courseIds)
            ->where(fn ($query) => $query->whereNull('assigned_user_id')->orWhere('assigned_user_id', $student->id))
            ->orderByRaw('due_on IS NULL, due_on ASC')
            ->latest()
            ->take(6)
            ->get()
            ->each(function (Quiz $quiz) use ($push) {
                $attempt = $quiz->attempts->first();
                $dueText = $quiz->due_on
                    ? 'Due '.$quiz->due_on->locale('id')->translatedFormat('d M Y')
                    : 'Latihan tanpa due date';

                $push([
                    'key' => 'quiz-'.$quiz->id.'-'.($attempt ? 'attempt-'.$attempt->id : 'open'),
                    'category' => 'Quiz',
                    'tone' => $attempt ? 'green' : 'yellow',
                    'title' => $attempt ? 'Quiz sudah dikerjakan' : 'Quiz tersedia',
                    'body' => $quiz->title,
                    'meta' => $quiz->skill_focus.' - '.$dueText,
                    'at' => $quiz->created_at ?? $quiz->due_on ?? now(),
                    'priority' => $attempt ? 25 : 75,
                    'url' => route('portal.quizzes.show', $quiz),
                    'action' => $attempt ? 'Lihat quiz' : 'Mulai quiz',
                ]);
            });

        LessonSession::query()
            ->where('user_id', $student->id)
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_at', [$now->copy()->subHour(), $now->copy()->addDays(14)])
            ->orderBy('scheduled_at')
            ->take(5)
            ->get()
            ->each(function (LessonSession $session) use ($push, $now) {
                $soon = $session->scheduled_at->between($now, $now->copy()->addHours(24));

                $push([
                    'key' => 'session-'.$session->id.'-'.$session->scheduled_at->timestamp,
                    'category' => 'Sesi',
                    'tone' => $soon ? 'yellow' : 'blue',
                    'title' => $soon ? 'Sesi segera datang' : 'Jadwal sesi mendatang',
                    'body' => $session->focus,
                    'meta' => $session->scheduled_at->locale('id')->translatedFormat('l, d M Y - H:i'),
                    'at' => $session->scheduled_at,
                    'priority' => $soon ? 82 : 45,
                    'url' => route('portal.sessions'),
                    'action' => 'Lihat jadwal',
                ]);
            });

        ResourceItem::query()
            ->where('assigned_user_id', $student->id)
            ->orderByDesc('published_on')
            ->latest()
            ->take(6)
            ->get()
            ->each(function (ResourceItem $material) use ($push) {
                $push([
                    'key' => 'material-'.$material->id.'-'.($material->published_on?->timestamp ?? ($material->updated_at ? Carbon::parse($material->updated_at)->timestamp : 'new')),
                    'category' => 'Materi',
                    'tone' => $material->is_required ? 'green' : 'blue',
                    'title' => $material->is_required ? 'Materi wajib tersedia' : 'Materi baru tersedia',
                    'body' => $material->title,
                    'meta' => trim(($material->skill_focus ?: 'Practice').' - '.($material->published_on?->locale('id')->translatedFormat('d M Y') ?? 'Baru')),
                    'at' => $material->published_on ?? $material->updated_at ?? now(),
                    'priority' => $material->is_required ? 55 : 35,
                    'url' => route('portal.materials.show', $material),
                    'action' => 'Buka materi',
                ]);
            });

        return $items
            ->sortByDesc(fn ($item) => ($item['priority'] * 10000000000) + $item['at']->timestamp)
            ->values()
            ->take(40);
    }
}

if (! function_exists('grovehill_assignment_questions')) {
    function grovehill_assignment_questions(Assignment $assignment): array
    {
        $brief = $assignment->brief ?? '';
        $questions = [];
        $jsonQuestions = json_decode($brief, true);

        if (is_array($jsonQuestions)) {
            foreach ($jsonQuestions as $index => $question) {
                if (! is_array($question)) continue;
                $number = (int) ($question['no'] ?? ($index + 1));
                if ($number > 0) {
                    $questions[$number] = $question;
                }
            }
        }

        if (empty($questions)) {
            preg_match_all('/(?:^|\n)\s*(\d+)\.\s*(.+?)(?=\n\s*\d+\.|$)/s', $brief, $matches);
            foreach ($matches[1] as $index => $number) {
                $questions[(int) $number] = ['soal' => trim($matches[2][$index])];
            }
        }

        if (empty($questions)) {
            $questions = [1 => ['soal' => trim($brief ?: 'Tulis jawabanmu.')]];
        }

        ksort($questions);

        return $questions;
    }
}

if (! function_exists('grovehill_submission_answers')) {
    function grovehill_submission_answers(?Submission $submission): array
    {
        if (! $submission || ! $submission->response) {
            return [];
        }

        $decoded = json_decode($submission->response, true);

        return is_array($decoded) ? $decoded : ['1' => $submission->response];
    }
}

if (! function_exists('grovehill_norm_match')) {
    function grovehill_norm_match(mixed $value): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $value)));
    }
}

if (! function_exists('grovehill_flashcard_left')) {
    function grovehill_flashcard_left(array $question): string
    {
        return (string) (
            $question['indo']
            ?? $question['indonesia']
            ?? $question['id']
            ?? $question['kata_id']
            ?? $question['soal']
            ?? ''
        );
    }
}

if (! function_exists('grovehill_flashcard_right')) {
    function grovehill_flashcard_right(array $question): string
    {
        return (string) (
            $question['english']
            ?? $question['inggris']
            ?? $question['en']
            ?? $question['kata_en']
            ?? $question['jawaban']
            ?? ''
        );
    }
}

if (! function_exists('grovehill_assignment_answer_rows')) {
    function grovehill_assignment_answer_rows(Assignment $assignment, ?Submission $submission): array
    {
        $type = $assignment->type ?? 'essay';
        $answers = grovehill_submission_answers($submission);

        return collect(grovehill_assignment_questions($assignment))->map(function ($question, $number) use ($type, $answers) {
            $questionText = is_array($question)
                ? ($type === 'flashcard' ? grovehill_flashcard_left($question) : ($question['soal'] ?? ''))
                : (string) $question;
            $choices = is_array($question) ? ($question['pilihan'] ?? []) : [];
            $correct = is_array($question)
                ? ($type === 'flashcard' ? grovehill_flashcard_right($question) : ($question['jawaban'] ?? ''))
                : '';
            $given = $answers[(string) $number] ?? '';
            $isAnswered = trim((string) $given) !== '';
            $isCorrect = match ($type) {
                'quiz' => $isAnswered && $correct && strtoupper(trim((string) $given)) === strtoupper(trim((string) $correct)),
                'flashcard' => $isAnswered && $correct && grovehill_norm_match($given) === grovehill_norm_match($correct),
                default => null,
            };

            return [
                'number'      => $number,
                'question'    => $questionText,
                'match_left'  => $type === 'flashcard' ? $questionText : null,
                'match_right' => $type === 'flashcard' ? $correct : null,
                'choices'     => is_array($choices) ? $choices : [],
                'correct'     => $correct,
                'given'       => $given,
                'poin'        => is_array($question) ? ($question['poin'] ?? null) : null,
                'is_answered' => $isAnswered,
                'is_correct'  => $isCorrect,
            ];
        })->values()->all();
    }
}

if (! function_exists('grovehill_pdf_download')) {
    function grovehill_pdf_download(string $filename, string $title, array $lines)
    {
        return response(SimplePdf::make($title, $lines), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}

if (! function_exists('grovehill_backend_url')) {
    function grovehill_backend_url(?string $path = null): string
    {
        $base = rtrim((string) env('BACKEND_APP_URL', 'http://127.0.0.1:8001'), '/');
        $path = $path ? '/'.ltrim($path, '/') : '';

        return $base.$path;
    }
}

if (! function_exists('grovehill_invoice_status_label')) {
    function grovehill_invoice_status_label(?string $status): string
    {
        return match ($status) {
            'lunas', 'paid' => 'Lunas',
            'sebagian', 'partial' => 'Sebagian',
            default => 'Belum lunas',
        };
    }
}

if (! function_exists('grovehill_backend_payment')) {
    function grovehill_backend_payment(StudentInvoice $invoice): ?object
    {
        return DB::table('report_card_app_payment as p')
            ->join('report_card_app_student as s', 's.id', '=', 'p.student_id')
            ->where('p.id', $invoice->id)
            ->select([
                'p.*',
                's.nama_lengkap as backend_student_name',
                's.orang_tua as backend_guardian_name',
                's.domisili as backend_student_address',
                's.telp as backend_student_phone',
                's.kelas as backend_student_package',
            ])
            ->first();
    }
}

if (! function_exists('grovehill_backend_receipt_url')) {
    function grovehill_backend_receipt_url(object $payment): ?string
    {
        $path = trim((string) ($payment->bukti_struk ?? ''));

        if ($path === '') {
            return null;
        }

        // Nilai DB berisi URL absolut ke storage Hostinger; nilai lama berupa
        // path relatif (struk/...) yang filenya kini ada di storage Laravel sendiri.
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url('storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('grovehill_file_data_uri')) {
    function grovehill_file_data_uri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}

if (! function_exists('grovehill_backend_receipt_data_uri')) {
    function grovehill_backend_receipt_data_uri(object $payment): ?string
    {
        $path = trim((string) ($payment->bukti_struk ?? ''));

        if ($path === '') {
            return null;
        }

        // Struk tersimpan di storage/app/public milik Laravel sendiri; nilai DB
        // bisa berupa URL absolut (.../storage/struk/x.jpeg) atau path relatif lama.
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $urlPath = rawurldecode((string) parse_url($path, PHP_URL_PATH));
            $path = str_contains($urlPath, '/storage/')
                ? substr($urlPath, strpos($urlPath, '/storage/') + strlen('/storage/'))
                : $urlPath;
        }

        return grovehill_file_data_uri(storage_path('app/public/'.ltrim($path, '/')));
    }
}

if (! function_exists('grovehill_logo_data_uri')) {
    function grovehill_logo_data_uri(): ?string
    {
        return grovehill_file_data_uri(public_path('grovehill/grovehill-logo.png'));
    }
}

if (! function_exists('grovehill_billing_pdf_download')) {
    function grovehill_billing_pdf_download(StudentInvoice $invoice, User $student, string $documentType)
    {
        $payment = grovehill_backend_payment($invoice);
        abort_unless($payment, 404);

        $isReceipt = $documentType === 'receipt';
        $documentTitle = $isReceipt ? 'Bukti Pembayaran' : 'Invoice';
        $documentNumber = $isReceipt
            ? ($invoice->receipt_number ?? 'RCP-'.$invoice->id)
            : $invoice->invoice_number;

        $html = view('portal.billing-document', [
            'documentType' => $documentType,
            'documentTitle' => $documentTitle,
            'documentNumber' => $documentNumber,
            'invoice' => $invoice,
            'payment' => $payment,
            'student' => $student,
            'logoDataUri' => grovehill_logo_data_uri(),
            'receiptDataUri' => grovehill_backend_receipt_data_uri($payment),
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $prefix = $isReceipt ? 'bukti-pembayaran' : 'invoice';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$prefix.'-'.$invoice->invoice_number.'.pdf"',
        ]);
    }
}

if (! function_exists('grovehill_sync_backend')) {
    /*
     * Sinkronisasi data murid dari panel Django ke LMS.
     *
     * Sync penuh menyentuh puluhan query (tiap murid beberapa kali), dan dulu
     * dijalankan di SETIAP muat halaman — di menu Pustaka saja 48 dari 67
     * query berasal dari sini, dan ongkosnya tumbuh lurus dengan jumlah murid.
     * Sekarang hasilnya disimpan sebentar supaya halaman biasa tidak membayar
     * ongkos itu berulang-ulang.
     *
     * $paksa = true WAJIB dipakai di jalur login. Murid yang baru di-ACC di
     * panel belum punya baris users, dan HANYA sync yang membuatnya; kalau
     * jalur itu ikut di-cache, murid baru gagal masuk sampai cache kedaluwarsa.
     */
    function grovehill_sync_backend(bool $paksa = false): array
    {
        static $hasil = null;

        // Dalam satu request cukup sekali, kecuali memang diminta paksa.
        if ($hasil !== null && ! $paksa) {
            return $hasil;
        }

        $kunci = 'gh_sync_backend';
        $jeda  = 300;   // detik; roster murid jarang berubah

        if (! $paksa) {
            $tersimpan = \Illuminate\Support\Facades\Cache::get($kunci);
            if (is_array($tersimpan)) {
                return $hasil = $tersimpan;
            }
        }

        $hasil = BackendProgressSync::sync();

        try {
            \Illuminate\Support\Facades\Cache::put($kunci, $hasil, $jeda);
        } catch (\Throwable $e) {
            // Cache gagal ditulis bukan alasan menggagalkan halaman; paling
            // buruk sync berjalan lagi di request berikutnya seperti dulu.
        }

        return $hasil;
    }
}

// Ambil nilai dwibahasa dari config. Nilai boleh berupa string biasa (dipakai
// apa adanya, mis. harga) atau array ['id' => ..., 'en' => ...] — termasuk
// array daftar. Kalau bahasa aktif tidak tersedia, jatuh ke nilai pertama
// supaya halaman tidak pernah kosong.
if (! function_exists('gh_t')) {
    function gh_t($nilai)
    {
        if (! is_array($nilai)) {
            return $nilai;
        }

        if (array_key_exists(app()->getLocale(), $nilai)) {
            return $nilai[app()->getLocale()];
        }

        return reset($nilai);
    }
}

// Peta slug antarbahasa. Kunci = slug Indonesia (kanonik, ada di akar),
// nilai = slug Inggris yang dipakai di bawah /en. Satu-satunya tempat
// pasangan alamat dua bahasa didefinisikan; gh_url, hreflang di partials/seo,
// dan pengalih bahasa di layout semuanya membaca dari sini.
if (! function_exists('gh_peta_slug')) {
    function gh_peta_slug(): array
    {
        return [
            '/daftar' => '/register',
            '/kebijakan-privasi' => '/privacy',
        ];
    }
}

// Slug Indonesia -> slug Inggris. Dipakai saat menyusun alamat /en/...
if (! function_exists('gh_slug_en')) {
    function gh_slug_en(string $dasar): string
    {
        return gh_peta_slug()[$dasar] ?? $dasar;
    }
}

// Slug Inggris -> slug Indonesia. Dipakai untuk mengenali halaman /en/...
// sebagai pasangan halaman Indonesianya (hreflang, deskripsi, pengalih bahasa).
if (! function_exists('gh_slug_id')) {
    function gh_slug_id(string $slugEn): string
    {
        return array_flip(gh_peta_slug())[$slugEn] ?? $slugEn;
    }
}

// Remah roti. Dipakai DUA kali: untuk markup BreadcrumbList di partials/seo
// dan untuk daftar yang benar-benar terlihat di layout. Ditulis sekali di sini
// supaya keduanya mustahil berbeda — Google menolak markup yang tidak tampak.
//
// Beranda tidak diberi remah (rantai satu mata tak berguna) dan halaman
// pendaftaran juga tidak: ia sudah punya tautan "kembali ke beranda" sendiri
// dan bagian atasnya berlatar penuh, jadi remah malah merusak tampilannya.
if (! function_exists('gh_remah')) {
    function gh_remah(): array
    {
        $jalur = rtrim(request()->getPathInfo(), '/');
        $en    = $jalur === '/en' || str_starts_with($jalur, '/en/');
        $dasar = $en ? gh_slug_id(substr($jalur, 3)) : $jalur;

        if ($dasar !== '/faq' && $dasar !== '/tentang' && $dasar !== '/kebijakan-privasi' && ! str_starts_with($dasar, '/paket')) {
            return [];
        }

        $akar   = 'https://grovehill.co.id' . ($en ? '/en' : '');
        $tautan = function (string $d) use ($en, $akar) {
            if ($d === '') {
                return $en ? $akar : $akar . '/';
            }

            return $akar . ($en ? gh_slug_en($d) : $d);
        };

        $remah = [['nama' => __('bc_beranda'), 'url' => $tautan('')]];

        if (str_starts_with($dasar, '/paket')) {
            $remah[] = ['nama' => __('pg_paket_biaya'), 'url' => $tautan('/paket')];

            if ($dasar !== '/paket') {
                $paket = config('grovehill_paket.' . substr($dasar, strlen('/paket/')));
                if ($paket) {
                    $remah[] = ['nama' => gh_t($paket['judul_h1']), 'url' => $tautan($dasar)];
                }
            }
        } elseif ($dasar === '/faq') {
            $remah[] = ['nama' => __('pg_pertanyaan_umum'), 'url' => $tautan('/faq')];
        } elseif ($dasar === '/tentang') {
            $remah[] = ['nama' => __('ftr_tentang_kami'), 'url' => $tautan('/tentang')];
        } elseif ($dasar === '/kebijakan-privasi') {
            $remah[] = ['nama' => __('privacy_title'), 'url' => $tautan('/kebijakan-privasi')];
        }

        return count($remah) >= 2 ? $remah : [];
    }
}

// Bangun tautan halaman publik yang TETAP dalam bahasa yang sedang dibuka.
// Di /en/... hasilnya berawalan /en, di halaman Indonesia tidak berawalan.
// Dipakai di layout dan di semua view publik supaya pengunjung tidak pernah
// terlempar diam-diam ke bahasa lain saat mengeklik menu.
if (! function_exists('gh_url')) {
    function gh_url(string $path = '/'): string
    {
        $sekarang = rtrim(request()->getPathInfo(), '/');
        $en = $sekarang === '/en' || str_starts_with($sekarang, '/en/');
        $path = '/' . ltrim($path, '/');

        if ($path === '/') {
            return $en ? '/en' : '/';
        }

        return $en ? '/en' . gh_slug_en($path) : $path;
    }
}

// Data beranda dipakai dua kali: versi Indonesia di "/" dan versi Inggris di
// "/en". Ditaruh di satu fungsi supaya keduanya mustahil berbeda isi.
if (! function_exists('gh_home_data')) {
    function gh_home_data(): array
    {
        return [
            'programs' => Program::query()->withCount('courses')->orderBy('sort_order')->get(),
            'featuredCourses' => Course::query()->with('program')->where('featured', true)->get(),
            'stats' => [
                'courses' => Course::query()->count(),
                'learners' => Enrollment::query()->count() + 42,
                'resources' => ResourceItem::query()->count(),
                'completion' => 94,
            ],
        ];
    }
}

// Data halaman detail paket, dipakai rute Indonesia maupun Inggris.
if (! function_exists('gh_paket_data')) {
    function gh_paket_data(string $slug): array
    {
        $semua = config('grovehill_paket');
        abort_unless(isset($semua[$slug]), 404);

        return [
            'slug'    => $slug,
            'p'       => $semua[$slug],
            'lainnya' => array_diff_key($semua, [$slug => true]),
        ];
    }
}

/*
 |--------------------------------------------------------------------------
 | Perpustakaan — susunan rak, topik, dan isi
 |--------------------------------------------------------------------------
 | Dipakai bersama oleh empat halaman Pustaka (daftar rak, daftar topik,
 | daftar isi, dan halaman artikel) supaya urutan serta penamaan slug-nya
 | dijamin sama persis di semua tingkat. Sebelumnya logika ini tinggal di
 | dalam blade, sehingga hanya bisa dipakai satu halaman.
 */

// Empat jenis konten beserta slug URL-nya.
if (! function_exists('grovehill_library_types')) {
    function grovehill_library_types(): array
    {
        return [
            'publikasi' => ['label' => 'Publikasi', 'kinds' => ['artikel'], 'emoji' => '📖'],
            'video'     => ['label' => 'Video',     'kinds' => ['video'],   'emoji' => '🎬'],
            'audio'     => ['label' => 'Audio',     'kinds' => ['audio'],   'emoji' => '🎧'],
            'dokumen'   => ['label' => 'Dokumen',   'kinds' => ['pdf'],     'emoji' => '📄'],
        ];
    }
}

// Slug aman untuk nama rak/topik. Nama yang seluruhnya simbol tetap dapat slug.
if (! function_exists('grovehill_library_slug')) {
    function grovehill_library_slug(?string $nama): string
    {
        $slug = \Illuminate\Support\Str::slug((string) $nama);

        return $slug !== '' ? $slug : 'lainnya';
    }
}

/*
 * Susun daftar item menjadi rak → topik → isi.
 *
 *   urutan rak   : category_order pada tabel topik (rak tak terdaftar di belakang)
 *   urutan topik : sort_order pada tabel topik, lalu topik yang hanya muncul
 *                  dari isi, lalu "Lainnya" untuk isi yang belum bertopik
 *   urutan isi   : sort_order lalu id — tidak ada yang menyerobot
 *
 * Topik yang terdaftar tapi belum punya isi TETAP ikut, supaya rak bisa
 * memasang penanda "Segera hadir".
 */
if (! function_exists('grovehill_library_racks')) {
    function grovehill_library_racks($items, $topics)
    {
        $topics  = $topics ?: collect();
        $urutIsi = fn ($g) => $g
            ->sortBy(fn ($i) => sprintf('%08d|%08d', (int) ($i->sort_order ?? 0), (int) $i->id))
            ->values();

        $hasil = collect();

        foreach ($items->groupBy('category') as $namaRak => $isiRak) {
            $terdaftar = $topics->where('category', $namaRak)->values();
            $perTopik  = $isiRak->groupBy(fn ($i) => trim((string) ($i->subcategory ?? '')));
            $topik     = collect();

            foreach ($terdaftar as $t) {
                $topik->push([
                    'nama'  => $t->name,
                    'emoji' => trim((string) $t->cover_emoji),
                    'isi'   => $urutIsi($perTopik[$t->name] ?? collect()),
                ]);
            }

            // topik yang dipakai isi tapi belum terdaftar — jangan sampai hilang
            $sudah = $terdaftar->pluck('name')->all();
            foreach ($perTopik as $namaTopik => $g) {
                if ($namaTopik === '' || in_array($namaTopik, $sudah, true)) {
                    continue;
                }
                $topik->push(['nama' => $namaTopik, 'emoji' => '', 'isi' => $urutIsi($g)]);
            }

            // isi tanpa topik hanya dipisahkan kalau rak ini memang bertopik
            if ($topik->isNotEmpty() && isset($perTopik['']) && $perTopik['']->isNotEmpty()) {
                $topik->push(['nama' => 'Lainnya', 'emoji' => '', 'isi' => $urutIsi($perTopik[''])]);
            }

            // slug topik dijamin unik di dalam satu rak
            $dipakai = [];
            $topik = $topik->map(function ($t) use (&$dipakai) {
                $dasar = grovehill_library_slug($t['nama']);
                $slug  = $dasar;
                $n     = 2;
                while (in_array($slug, $dipakai, true)) {
                    $slug = $dasar.'-'.$n++;
                }
                $dipakai[] = $slug;
                $t['slug'] = $slug;

                return $t;
            })->values();

            $isiPolos = $urutIsi($isiRak);

            $hasil->push([
                'nama'     => $namaRak,
                'slug'     => grovehill_library_slug($namaRak),
                // Ikon rak diambil dari topik terdaftar pertama; artikel sengaja tidak ber-emoji.
                'emoji'    => trim((string) optional($terdaftar->first())->cover_emoji)
                    ?: (trim((string) optional($isiPolos->first())->cover_emoji) ?: '📚'),
                'jumlah'   => $isiRak->count(),
                'urut'     => $terdaftar->isEmpty() ? 9999 : (int) $terdaftar->first()->category_order,
                'topik'    => $topik,
                'isiPolos' => $isiPolos,   // dipakai kalau rak ini tanpa topik sama sekali
            ]);
        }

        return $hasil->sortBy(fn ($r) => sprintf('%08d|%s', $r['urut'], $r['nama']))->values();
    }
}

/*
 * Ambil item + topik yang tayang, lalu susun per jenis konten.
 * Mengembalikan larik: [slugJenis => ['label'=>…, 'emoji'=>…, 'rak'=>Collection]]
 */
if (! function_exists('grovehill_library_tree')) {
    function grovehill_library_tree(): array
    {
        // Navigasi HANYA butuh judul, kategori, emoji, dan slug. Dulu di sini
        // SELECT * ikut menyeret dua kolom LONGTEXT (body + body_en) — 1,9 MB
        // ditarik tiap halaman pustaka untuk memakai 20 KB. body tidak dipakai
        // sama sekali di daftar; body_en hanya diperiksa KOSONG atau TIDAK oleh
        // bahasaTersedia(), jadi satu huruf pertamanya sudah cukup.
        $items = \App\Models\LibraryItem::query()
            ->where('status', 'published')
            ->select([
                'id', 'kind', 'category', 'subcategory', 'title', 'title_en',
                'summary', 'summary_en', 'media_url', 'cover_emoji', 'level',
                'lang_asal', 'reading_minutes', 'is_featured', 'status', 'sort_order',
            ])
            ->selectRaw("LEFT(COALESCE(body_en, ''), 1) as body_en")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        try {
            $topics = \App\Models\LibraryTopic::query()
                ->orderBy('category_order')
                ->orderBy('category')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        } catch (\Throwable $e) {
            $topics = collect();
        }

        $pohon = [];
        foreach (grovehill_library_types() as $slug => $cfg) {
            $kindItems = $items->whereIn('kind', $cfg['kinds']);
            // Video menus show only topics with a published video in this rack.
            $kindTopics = $slug === 'video'
                ? $topics->filter(fn ($topic) => $kindItems->contains(fn ($item) => $item->category === $topic->category && $item->subcategory === $topic->name))
                : $topics;
            $pohon[$slug] = $cfg + [
                'slug' => $slug,
                'rak'  => grovehill_library_racks($kindItems, $kindTopics),
            ];
        }

        return $pohon;
    }
}

/*
 * Bahasa yang sedang dipilih untuk halaman Pustaka: 'id' atau 'en'.
 * Pilihan datang dari query ?bahasa= lalu DIINGAT di sesi, supaya murid tidak
 * perlu menambahkan parameter itu di setiap tautan saat menelusuri rak/topik.
 * SENGAJA terpisah dari app()->getLocale() milik halaman publik: ini preferensi
 * membaca materi, bukan bahasa antarmuka situs.
 */
if (! function_exists('grovehill_bahasa_pustaka')) {
    function grovehill_bahasa_pustaka(): string
    {
        $sah = ['id', 'en'];

        $diminta = strtolower(trim((string) request()->query('bahasa', '')));
        if (in_array($diminta, $sah, true)) {
            session(['gh_bahasa_pustaka' => $diminta]);

            return $diminta;
        }

        $tersimpan = session('gh_bahasa_pustaka');

        return in_array($tersimpan, $sah, true) ? $tersimpan : 'id';
    }
}

// Cari satu rak di dalam satu jenis, berdasarkan slug. Null kalau tidak ada.
if (! function_exists('grovehill_library_find_rack')) {
    function grovehill_library_find_rack(array $pohon, string $jenis, string $rak): ?array
    {
        if (! isset($pohon[$jenis])) {
            return null;
        }

        $ketemu = $pohon[$jenis]['rak']->firstWhere('slug', $rak);

        return $ketemu ?: null;
    }
}

// Jalur balik satu item: [jenis, rak, topik] — dipakai tombol kembali di artikel.
if (! function_exists('grovehill_library_trail')) {
    function grovehill_library_trail($item): ?array
    {
        foreach (grovehill_library_tree() as $slugJenis => $jenis) {
            if (! in_array($item->kind, $jenis['kinds'], true)) {
                continue;
            }
            foreach ($jenis['rak'] as $rak) {
                if ($rak['nama'] !== $item->category) {
                    continue;
                }
                $topik = $rak['topik']->first(
                    fn ($t) => $t['isi']->contains(fn ($i) => (int) $i->id === (int) $item->id)
                );

                return [
                    'jenis' => $jenis,
                    'rak'   => $rak,
                    'topik' => $topik,
                ];
            }
        }

        return null;
    }
}
