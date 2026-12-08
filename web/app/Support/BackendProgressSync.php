<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LearningPlan;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use Throwable;

class BackendProgressSync
{
    public static function sync(): array
    {
        $source = self::source();

        if (! $source) {
            return ['source' => 'none', 'students' => 0, 'reports' => 0, 'sessions' => 0, 'payments' => 0, 'plans' => 0, 'materials' => 0, 'assignments' => 0, 'staff' => 0];
        }

        [$pdo, $type, $label] = $source;
        $students     = self::fetchStudents($pdo, $type);
        $studentUsers = self::syncStudents($students);
        $staff        = self::syncStaff($pdo, $type);
        self::syncEnrollments($studentUsers);
        // Sessions, reports, invoices now read directly from Django views â€” no sync needed
        $plans = self::syncPlans($pdo, $type, $studentUsers);
        self::dedupeLearningPlans();

        return [
            'source'      => $label,
            'students'    => count($students),
            'reports'     => self::tableExists($pdo, $type, 'report_card_app_reportcard') ? self::count($pdo, 'report_card_app_reportcard') : 0,
            'sessions'    => self::tableExists($pdo, $type, 'report_card_app_lessonsession') ? self::count($pdo, 'report_card_app_lessonsession') : 0,
            'payments'    => self::tableExists($pdo, $type, 'report_card_app_payment') ? self::count($pdo, 'report_card_app_payment') : 0,
            'plans'       => $plans,
            'materials'   => self::tableExists($pdo, $type, 'report_card_app_learningmaterial') ? self::count($pdo, 'report_card_app_learningmaterial') : 0,
            'assignments' => self::tableExists($pdo, $type, 'report_card_app_individualassignment') ? self::count($pdo, 'report_card_app_individualassignment') : 0,
            'staff'       => $staff,
        ];
    }

    private static function source(): ?array
    {
        // Sinkronisasi ini membaca tabel report_card_app_* milik panel Django,
        // yang hanya ada di MySQL. Di SQLite (lingkungan tes) tidak ada yang
        // bisa dibaca — dan memaksakannya justru membuat tes menyambung ke
        // basis data PRODUKSI, karena phpunit.xml menimpa DB_CONNECTION tetapi
        // TIDAK menimpa DB_HOST / DB_USERNAME / DB_PASSWORD. Jadi di luar
        // MySQL, sinkronisasi tidak berjalan sama sekali.
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return null;
        }

        // Saat config:cache aktif, env() di luar file config selalu null. Karena itu
        // nilai kosong jatuh ke config koneksi utama (basis data yang sama dengan panel).
        $utama = (array) config('database.connections.'.config('database.default'), []);
        $host = (string) (env('BACKEND_DB_HOST') ?: ($utama['host'] ?? '127.0.0.1'));
        $port = (string) (env('BACKEND_DB_PORT') ?: ($utama['port'] ?? '3306'));
        $database = (string) (env('BACKEND_DB_DATABASE') ?: ($utama['database'] ?? ''));
        $username = (string) (env('BACKEND_DB_USERNAME') ?: ($utama['username'] ?? ''));
        $password = (string) (env('BACKEND_DB_PASSWORD') ?: ($utama['password'] ?? ''));

        try {
            $pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            if (self::tableExists($pdo, 'mysql', 'report_card_app_student') && self::count($pdo, 'report_card_app_student') > 0) {
                return [$pdo, 'mysql', "mysql:{$database}:{$port}"];
            }
        } catch (Throwable) {
            //
        }

        return null;
    }

    private static function syncStudents(array $students): array
    {
        $users = [];

        // Kolom users.program mungkin belum ada (sebelum ALTER) → tulis defensif.
        $usersHasProgram = \Illuminate\Support\Facades\Schema::hasColumn('users', 'program');

        foreach ($students as $student) {
            $nickname  = trim((string) ($student['panggilan'] ?? ''));

            // Program les: privat (punya paket) atau classroom (TANPA paket).
            $program = strtolower(trim((string) ($student['program'] ?? 'privat')));
            if (! in_array($program, ['privat', 'classroom'], true)) {
                $program = 'privat';
            }
            // Classroom TIDAK punya paket (starter/reguler/intensif) → slot "Kelas/Program"
            // dipakai untuk NAMA KELAS (mis. "PPA"). Privat tetap pakai paket dari kelas.
            $package = $program === 'classroom'
                ? ($student['class_name'] ?? null)
                : ($student['kelas'] ?? null);

            // Email: pakai dari Django jika ada, fallback generate otomatis
            $djangoEmail = trim((string) ($student['email'] ?? ''));
            if ($djangoEmail !== '') {
                $email = $djangoEmail;
            } else {
                $emailName = strtolower(preg_replace('/[^a-z0-9]+/i', '', $nickname ?: strtok((string) $student['nama_lengkap'], ' ')));
                $email = "{$emailName}@grovehill.com";
            }

            // Password: sinkronisasi TIDAK PERNAH menetapkan sandi yang bisa ditebak.
            // Sejak 2026-08-30 kolom password_plain dibuang; panel Django yang membuat
            // baris users beserta hash-nya saat murid dibuat, dan menampilkan sandinya
            // sekali saja. Di sini hash yang sudah ada dipertahankan (melindungi murid
            // yang mengganti sandinya sendiri). Kalau entah bagaimana ada murid tanpa
            // baris login, sandinya diisi nilai acak yang tidak diketahui siapa pun —
            // gagal-tertutup, bukan gagal-terbuka. Pulihkan lewat Reset password di panel.
            $existingHash = User::query()->where('backend_student_id', $student['id'])->value('password');
            $password     = $existingHash ?: Hash::make(bin2hex(random_bytes(32)));

            $attrs = [
                'name'            => $student['nama_lengkap'],
                'nickname'        => $nickname ?: null,
                'email'           => $email,
                'password'        => $password,
                'role'            => 'student',
                'guardian_name'   => $student['orang_tua'] ?? null,
                'phone'           => $student['telp'] ?? null,
                'english_level'   => trim((string) ($student['cefr_level'] ?? '')) ?: null,
                'package'         => $package,
                'instructor_name' => $student['instructor_name'] ?? null,
                'age'             => $student['usia'] ?? null,
                'gender'          => self::normalizeGender($student['jenis_kelamin'] ?? null),
                'domicile'        => $student['domisili'] ?? null,
            ];
            if ($usersHasProgram) {
                $attrs['program'] = $program;
            }

            $user = User::query()->updateOrCreate(
                ['backend_student_id' => $student['id']],
                $attrs,
            );

            $users[(int) $student['id']] = $user;
        }

        return $users;
    }

    private static function normalizeGender(?string $value): ?string
    {
        return match (strtoupper(trim((string) $value))) {
            'L', 'M', 'MALE', 'LAKI-LAKI' => 'L',
            'P', 'F', 'FEMALE', 'PEREMPUAN' => 'P',
            default => null,
        };
    }

    private static function syncStaff(PDO $pdo, string $type): int
    {
        if (! self::tableExists($pdo, $type, 'report_card_app_instructor')) {
            return 0;
        }

        $rows = $pdo->query('SELECT * FROM report_card_app_instructor WHERE is_active = 1 ORDER BY id')->fetchAll();
        $count = 0;

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['nama_lengkap'] ?? 'Grovehill Instructor'));
            $email = trim((string) ($row['email'] ?? ''));

            if ($email === '') {
                $email = 'instructor-'.$row['id'].'@grovehill.com';
            }

            $existingPassword = User::query()->where('email', $email)->value('password');

            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'nickname' => ($row['panggilan'] ?? null) ?: null,
                    'password' => $existingPassword ?: Hash::make('password'),
                    'role' => $index === 0 ? 'admin' : 'instructor',
                    'phone' => ($row['telp'] ?? null) ?: null,
                    'english_level' => ($row['jabatan'] ?? null) ?: 'Instructor',
                ],
            );

            $count++;
        }

        return $count;
    }

    // purgeLocalStudentLms removed â€” sessions/reports/invoices now read directly from Django views

    private static function syncEnrollments(array $studentUsers): void
    {
        // Map package slug â†’ course_id
        $courseMap = Course::query()
            ->join('programs', 'programs.id', '=', 'courses.program_id')
            ->whereIn('programs.slug', ['starter', 'reguler', 'intensif'])
            ->pluck('courses.id', 'programs.slug')
            ->all();

        $fallback = self::fallbackCourseId();

        foreach ($studentUsers as $user) {
            // Classroom: package berisi NAMA KELAS (bukan slug paket) → pakai fallback 'starter'
            // supaya mapping course tidak mencari slug yang tidak ada.
            $slug     = (strtolower((string) ($user->program ?? '')) === 'classroom')
                ? 'starter'
                : strtolower((string) ($user->package ?? 'starter'));
            $courseId = $courseMap[$slug] ?? $fallback;

            // Tidak ada course sama sekali di basis data: enrollment tanpa
            // course tidak bermakna, dan kolomnya NOT NULL. Dulu baris ini
            // menyisipkan NULL dan membuat LOGIN gagal dengan galat 500.
            if ($courseId === null) {
                continue;
            }

            // If student has an enrollment to a different course (old), update it
            $existing = Enrollment::query()->where('user_id', $user->id)->first();
            if ($existing) {
                if ($existing->course_id !== $courseId) {
                    $existing->update(['course_id' => $courseId]);
                }
            } else {
                Enrollment::query()->create([
                    'user_id'   => $user->id,
                    'course_id' => $courseId,
                    'status'    => 'active',
                    'progress'  => 0,
                ]);
            }
        }
    }

    private static function syncReports(PDO $pdo, string $type, array $studentUsers): int
    {
        if (! self::tableExists($pdo, $type, 'report_card_app_reportcard')) {
            return 0;
        }

        $rows = $pdo->query('SELECT * FROM report_card_app_reportcard ORDER BY tahun, bulan, id')->fetchAll();
        $count = 0;

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? $row['student'] ?? 0);
            $user = $studentUsers[$studentId] ?? null;

            if (! $user) {
                continue;
            }

            StudentReport::query()->create([
                'user_id' => $user->id,
                'course_id' => self::fallbackCourseId(),
                'report_number' => ($row['no_laporan'] ?? null) ?: 'RPT-BE-'.$row['id'],
                'title' => 'Backend Progress Report',
                'period_month' => $row['bulan'] ?? 'April',
                'period_year' => (int) ($row['tahun'] ?? 2026),
                'cefr_level' => $row['cefr_level'] ?? 'A1',
                'target_level' => $row['target_level'] ?? null,
                'final_grade' => $row['grade'] ?? $row['final_grade'] ?? '-',
                'score_summary' => self::scoreSummary($row),
                'can_do' => self::decodeJson($row['cando_data'] ?? null),
                'instructor_note' => $row['catatan'] ?? $row['catatan_perkembangan'] ?? null,
                'recommendation' => $row['rekomendasi'] ?? null,
                'published_on' => self::dateOnly($row['tanggal_laporan'] ?? null) ?: self::dateOnly($row['created_at'] ?? null) ?: now()->toDateString(),
                'status' => 'published',
            ]);

            $count++;
        }

        return $count;
    }

    private static function syncSessions(PDO $pdo, string $type, array $studentUsers): int
    {
        if (! self::tableExists($pdo, $type, 'report_card_app_lessonsession')) {
            return 0;
        }

        $rows = $pdo->query('SELECT * FROM report_card_app_lessonsession ORDER BY student_id, tanggal, id')->fetchAll();
        $sessionNumbers = [];
        $count = 0;

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            $user = $studentUsers[$studentId] ?? null;

            if (! $user) {
                continue;
            }

            $date = self::dateOnly($row['tanggal'] ?? null);

            if (! $date) {
                continue;
            }

            $sessionNumbers[$user->id] = ($sessionNumbers[$user->id] ?? 0) + 1;

            LessonSession::query()->create([
                'user_id' => $user->id,
                'course_id' => self::fallbackCourseId(),
                'lesson_id' => null,
                'session_number' => $sessionNumbers[$user->id],
                'scheduled_at' => $date.' 17:00:00',
                'minutes' => (int) ($row['durasi'] ?? 0) ?: 60,
                'status' => self::sessionStatus($row),
                'focus' => $row['topik'] ?: 'Sesi les backend #'.$sessionNumbers[$user->id],
                'mode' => $row['mode'] ?? null,
                'teacher_note' => self::sessionNote($row),
            ]);

            $count++;
        }

        return $count;
    }

    private static function syncPayments(PDO $pdo, string $type, array $studentUsers): int
    {
        if (! self::tableExists($pdo, $type, 'report_card_app_payment')) {
            return 0;
        }

        $rows = $pdo->query('SELECT * FROM report_card_app_payment ORDER BY tahun, bulan, id')->fetchAll();
        $count = 0;

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            $user = $studentUsers[$studentId] ?? null;

            if (! $user) {
                continue;
            }

            $paidAmount = (int) ($row['jumlah_dibayar'] ?? 0);
            $status = match ($row['status'] ?? 'belum') {
                'lunas' => 'paid',
                'sebagian' => 'partial',
                default => 'unpaid',
            };

            StudentInvoice::query()->create([
                'user_id' => $user->id,
                'invoice_number' => 'INV-BE-'.$row['id'],
                'receipt_number' => $paidAmount > 0 ? 'RCPT-BE-'.$row['id'] : null,
                'period_month' => $row['bulan'] ?? 'Unknown',
                'period_year' => (int) ($row['tahun'] ?? now()->year),
                'issued_on' => self::dateOnly($row['created_at'] ?? null) ?: now()->toDateString(),
                'due_on' => null,
                'item_name' => 'Tagihan les '.($row['bulan'] ?? '').' '.($row['tahun'] ?? ''),
                'description' => 'Tagihan dari database backend Django.',
                'amount' => (int) ($row['jumlah'] ?? 0),
                'paid_amount' => $paidAmount,
                'status' => $status,
                'payment_method' => $row['via'] ?? null,
                'paid_on' => self::dateOnly($row['tanggal_bayar'] ?? null),
                'notes' => self::paymentNote($row),
            ]);

            $count++;
        }

        return $count;
    }

    private static function syncPlans(PDO $pdo, string $type, array $studentUsers): int
    {
        if (! self::tableExists($pdo, $type, 'lesson_plan_lessonplan')) {
            return 0;
        }

        $rows = $pdo->query('SELECT * FROM lesson_plan_lessonplan ORDER BY tahun, bulan, id')->fetchAll();
        $seenIds = [];
        $count = 0;

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            $user = $studentUsers[$studentId] ?? null;

            if (! $user) {
                continue;
            }

            $backendPlanId = (int) $row['id'];
            $seenIds[] = $backendPlanId;

            $level = $row['cefr_level'] ?? $user->english_level ?? 'A1';
            $primaryGoal = trim((string) (($row['tujuan_pembelajaran'] ?? null) ?: (($row['topic'] ?? null) ?: '')));
            if ($primaryGoal === '') {
                $primaryGoal = 'Rencana belajar ' . ($row['bulan'] ?? '') . ' ' . ($row['tahun'] ?? '');
            }
            $reviewOn = self::dateOnly($row['updated_at'] ?? null);

            LearningPlan::query()->updateOrCreate(
                ['backend_plan_id' => $backendPlanId],
                [
                    'user_id' => $user->id,
                    'course_id' => self::fallbackCourseId(),
                    'current_level' => $level,
                    'target_level' => $level,
                    'primary_goal' => $primaryGoal,
                    'focus_skills' => array_values(array_filter(explode(',', ($row['skill_focus'] ?? '') ?: 'Umum'))),
                    'weekly_routine' => self::planRoutine($row),
                    'teacher_note' => ($row['catatan'] ?? null) ?: ($row['notes_untuk_ortu'] ?? null),
                    'review_on' => $reviewOn,
                    'status' => ($row['status'] ?? 'published') === 'draft' ? 'draft' : 'active',
                ],
            );

            $count++;
        }

        // Remove synced plans whose Django record no longer exists
        if ($seenIds !== []) {
            LearningPlan::query()
                ->whereNotNull('backend_plan_id')
                ->whereNotIn('backend_plan_id', $seenIds)
                ->delete();
        }

        return $count;
    }

    private static function dedupeLearningPlans(): void
    {
        LearningPlan::query()
            ->selectRaw('user_id, primary_goal, review_on, COUNT(*) as duplicate_count')
            ->groupBy('user_id', 'primary_goal', 'review_on')
            ->having('duplicate_count', '>', 1)
            ->get()
            ->each(function ($group): void {
                $duplicateIds = LearningPlan::query()
                    ->where('user_id', $group->user_id)
                    ->where('primary_goal', $group->primary_goal)
                    ->whereDate('review_on', $group->review_on)
                    ->latest()
                    ->pluck('id')
                    ->skip(1)
                    ->values();

                if ($duplicateIds->isNotEmpty()) {
                    LearningPlan::query()->whereIn('id', $duplicateIds)->delete();
                }
            });
    }

    private static function syncMaterials(PDO $pdo, string $type, array $studentUsers): int
    {
        if (! self::tableExists($pdo, $type, 'report_card_app_learningmaterial')) {
            return 0;
        }

        $rows = $pdo->query("SELECT * FROM report_card_app_learningmaterial WHERE status = 'published' ORDER BY published_on, id")->fetchAll();
        $seen = [];
        $count = 0;

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            $user = $studentUsers[$studentId] ?? null;

            if (! $user) {
                continue;
            }

            $backendId = (int) $row['id'];
            $seen[] = $backendId;

            ResourceItem::query()->updateOrCreate(
                ['backend_material_id' => $backendId],
                [
                    'assigned_user_id' => $user->id,
                    'course_id' => self::fallbackCourseId(),
                    'lesson_id' => null,
                    'title' => $row['title'] ?? 'Materi backend',
                    'type' => $row['material_type'] ?? 'reading_card',
                    'level' => ($row['level'] ?? null) ?: ($user->english_level ?? 'A1'),
                    'summary' => $row['summary'] ?? '-',
                    'content_text' => $row['content_text'] ?? null,
                    'skill_focus' => ($row['skill_focus'] ?? null) ?: 'Practice',
                    'estimated_minutes' => (int) ($row['estimated_minutes'] ?? 0) ?: 10,
                    'unlock_on' => self::dateOnly($row['unlock_on'] ?? null),
                    'published_on' => self::dateOnly($row['published_on'] ?? null) ?: now()->toDateString(),
                    'is_required' => (bool) ($row['is_required'] ?? true),
                    'url' => ($row['url'] ?? null) ?: null,
                    'file_path' => self::backendMediaUrl($row['file'] ?? null),
                ],
            );

            $count++;
        }

        ResourceItem::query()
            ->whereNotNull('backend_material_id')
            ->when($seen !== [], fn ($query) => $query->whereNotIn('backend_material_id', $seen))
            ->delete();

        return $count;
    }

    private static function syncAssignments(PDO $pdo, string $type, array $studentUsers): int
    {
        if (! self::tableExists($pdo, $type, 'report_card_app_individualassignment')) {
            return 0;
        }

        $rows = $pdo->query("SELECT * FROM report_card_app_individualassignment WHERE status IN ('published', 'closed') ORDER BY due_on, id")->fetchAll();
        $seen = [];
        $count = 0;

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            $user = $studentUsers[$studentId] ?? null;

            if (! $user) {
                continue;
            }

            $backendId = (int) $row['id'];
            $seen[] = $backendId;

            Assignment::query()->updateOrCreate(
                ['backend_assignment_id' => $backendId],
                [
                    'assigned_user_id' => $user->id,
                    'course_id' => self::fallbackCourseId(),
                    'lesson_id' => null,
                    'title' => $row['title'] ?? 'Tugas backend',
                    'type' => $row['assignment_type'] ?? 'editorial',
                    'skill_focus' => ($row['skill_focus'] ?? null) ?: 'Integrated skills',
                    'brief' => $row['brief'] ?? '-',
                    'due_on' => self::dateOnly($row['due_on'] ?? null) ?: now()->toDateString(),
                    'unlock_on' => self::dateOnly($row['unlock_on'] ?? null),
                    'estimated_minutes' => (int) ($row['estimated_minutes'] ?? 0) ?: 20,
                    'points' => (int) ($row['points'] ?? 0) ?: 100,
                    'status' => $row['status'] ?? 'published',
                ],
            );

            $count++;
        }

        Assignment::query()
            ->whereNotNull('backend_assignment_id')
            ->when($seen !== [], fn ($query) => $query->whereNotIn('backend_assignment_id', $seen))
            ->delete();

        return $count;
    }

    private static function fetchStudents(PDO $pdo, string $type): array
    {
        $columns = self::columns($pdo, $type, 'report_card_app_student');
        $hasInstructor = in_array('instructor_id', $columns, true)
            && self::tableExists($pdo, $type, 'report_card_app_instructor');
        // Nama kelompok kelas (classroom) — kalau kolom & tabelnya ada.
        $hasClassGroup = in_array('class_group_id', $columns, true)
            && self::tableExists($pdo, $type, 'report_card_app_classgroup');

        $select = collect([
            's.id',
            's.nama_lengkap',
            in_array('email', $columns, true) ? 's.email' : "'' AS email",
            's.panggilan',
            's.usia',
            's.jenis_kelamin',
            's.orang_tua',
            's.telp',
            in_array('domisili', $columns, true) ? 's.domisili' : 'NULL AS domisili',
            in_array('cefr_level', $columns, true) ? 's.cefr_level' : "'' AS cefr_level",
            in_array('kelas', $columns, true) ? 's.kelas' : "NULL AS kelas",
            in_array('program', $columns, true) ? 's.program' : "'privat' AS program",
            $hasClassGroup ? "cg.name AS class_name" : "NULL AS class_name",
            $hasInstructor
                ? "COALESCE(NULLIF(i.panggilan,''), i.nama_lengkap) AS instructor_name"
                : "NULL AS instructor_name",
        ])->implode(', ');

        $cgJoin = $hasClassGroup
            ? ' LEFT JOIN report_card_app_classgroup cg ON cg.id = s.class_group_id'
            : '';

        if ($hasInstructor) {
            return $pdo->query("SELECT {$select} FROM report_card_app_student s LEFT JOIN report_card_app_instructor i ON i.id = s.instructor_id{$cgJoin} ORDER BY s.id")->fetchAll();
        }

        return $pdo->query("SELECT {$select} FROM report_card_app_student s{$cgJoin} ORDER BY s.id")->fetchAll();
    }

    private static function scoreSummary(array $row): array
    {
        $skills = ['listening', 'reading', 'writing', 'speaking', 'grammar', 'vocabulary'];
        $summary = [];

        foreach ($skills as $skill) {
            $summary[$skill] = $row["{$skill}_score"] ?? $row["{$skill}_grade"] ?? '-';
        }

        return $summary;
    }

    private static function sessionNote(array $row): string
    {
        return collect([
            'Mode' => $row['mode'] ?? null,
            'Materi' => $row['materi'] ?? null,
            'Aktivitas' => $row['aktivitas'] ?? null,
            'Progress' => $row['progress'] ?? null,
            'PR' => $row['pr_diberikan'] ?? null,
            'Rencana berikutnya' => $row['rencana_berikutnya'] ?? null,
            'Catatan' => $row['catatan'] ?? null,
        ])->filter()->map(fn ($value, $key) => "{$key}: {$value}")->implode("\n");
    }

    private static function sessionStatus(array $row): string
    {
        $status = strtolower(trim((string) ($row['status'] ?? '')));

        return match ($status) {
            'belum_mulai', 'belum mulai', 'scheduled', 'draft' => 'scheduled',
            'ready', 'siap' => 'ready',
            'selesai', 'completed', 'complete' => 'completed',
            default => 'completed',
        };
    }

    private static function paymentNote(array $row): string
    {
        return collect([
            'Bank asal' => $row['bank_asal'] ?? null,
            'Bank tujuan' => $row['bank_tujuan'] ?? null,
            'Nama pembayar' => $row['nama_pembayar'] ?? null,
            'Catatan' => $row['catatan'] ?? null,
        ])->filter()->map(fn ($value, $key) => "{$key}: {$value}")->implode("\n");
    }

    private static function backendMediaUrl(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $base = rtrim((string) env('BACKEND_APP_URL', 'http://127.0.0.1:8001'), '/');

        return $base.'/media/'.ltrim($path, '/');
    }

    private static function planRoutine(array $row): array
    {
        return collect([
            'Materi' => $row['materials'] ?? null,
            'Kegiatan' => $row['kegiatan_pembelajaran'] ?? null,
            'Penilaian' => $row['penilaian'] ?? null,
            'Pekerjaan rumah' => $row['pekerjaan_rumah'] ?? null,
        ])->filter()->all();
    }

    private static function fallbackCourseId(): ?int
    {
        // Fallback to Starter course â€” never create "Backend" dummy courses
        return Course::query()
            ->join('programs', 'programs.id', '=', 'courses.program_id')
            ->where('programs.slug', 'starter')
            ->value('courses.id')
            ?? Course::query()->orderBy('id')->value('id');
    }

    private static function dateOnly(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $time = strtotime($value);

        return $time ? date('Y-m-d', $time) : null;
    }

    private static function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! $value) {
            return [];
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function tableExists(PDO $pdo, string $type, string $table): bool
    {
        $stmt = $pdo->prepare('SHOW TABLES LIKE ?');
        $stmt->execute([$table]);

        return (bool) $stmt->fetchColumn();
    }

    private static function columns(PDO $pdo, string $type, string $table): array
    {
        return collect($pdo->query("SHOW COLUMNS FROM {$table}")->fetchAll())->pluck('Field')->all();
    }

    private static function count(PDO $pdo, string $table): int
    {
        return (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    }
}

