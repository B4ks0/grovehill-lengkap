"""Konfigurasi panel per tabel: kolom, filter, pencarian, field JSON, relasi manual."""

from .gender import GENDER_LABELS

# Warna badge untuk nilai status yang dikenal
BADGES = {
    'lunas': 'success', 'belum': 'warning',
    'active': 'success', 'expired': 'secondary', 'draft': 'secondary',
    'published': 'success', 'archived': 'secondary',
    'requested': 'info', 'confirmed': 'success', 'cancelled': 'danger',
    'online': 'info', 'offline': 'secondary',
    'completed': 'success', 'scheduled': 'info',
    'admin': 'danger', 'instructor': 'info', 'student': 'success',
    'personal': 'info', 'kelompok': 'warning',
    'quiz': 'primary', 'flashcard': 'info', 'essay': 'warning', 'audio': 'success', 'editorial': 'secondary',
    'kunjungan': 'secondary', 'selesai': 'success', 'belum': 'warning',
}

# Label ramah untuk nilai tersimpan (dropdown & tampilan) — per tabel -> kolom -> {nilai: label}
CHOICE_LABELS = {
    'reportcardappstudent': {'jenis_kelamin': GENDER_LABELS},
    'users': {'gender': GENDER_LABELS},
    'inquiries': {'jenis_kelamin': GENDER_LABELS},
    'reportcardapplessonsession': {
        'mode': {'kunjungan': 'Kunjungan', 'online': 'Online'},
        'status': {'completed': 'Selesai', 'scheduled': 'Belum'},
    },
}

CONFIG = {
    # ===== Report Card (data operasional les) =====
    'reportcardappstudent': {
        'icon': 'user',
        'columns': ['id', 'nama_lengkap', 'panggilan', 'program', 'kelas', 'cefr_level', 'tipe', 'kelompok', 'usia'],
        'labels': {'kelas': 'Kelas', 'class_group_id': 'Kelompok kelas', 'kelas_sekolah': 'Kelas sekolah'},
        'filters': ['program', 'class_group_id', 'kelas', 'cefr_level', 'tipe', 'kelompok', 'jenis_kelamin'],
        'search': ['nama_lengkap', 'panggilan', 'orang_tua', 'email', 'student_id', 'domisili', 'sekolah'],
    },
    'reportcardapplessonsession': {
        'icon': 'file',
        'columns': ['id', 'tanggal', 'student', 'topik', 'status', 'mode', 'durasi'],
        'filters': ['status', 'mode'],
        'search': ['topik', 'materi', 'aktivitas', 'catatan', 'progress'],
        'order': '-tanggal',
        'article_fields': ['materi'],
        'labels': {
            'tanggal': 'Edition date',
            'topik': 'Edition title',
            'materi': 'Main content',
            'aktivitas': 'Activities & exercises',
            'progress': 'Progress highlight',
            'pr_diberikan': 'Homework',
            'rencana_berikutnya': 'Next edition preview',
            'durasi': 'Reading time (minutes)',
            'catatan': 'Personal note for the student',
            'mode': 'Mode (Kunjungan / Online)',
            'status': 'Status (Selesai / Belum)',
        },
    },
    'reportcardappreportcard': {
        'icon': 'file',
        'columns': ['id', 'student', 'bulan', 'tahun', 'cefr_level', 'final_grade', 'predikat', 'nama_guru'],
        'filters': ['tahun', 'cefr_level', 'final_grade'],
        'search': ['bulan', 'nama_guru', 'no_laporan'],
        'json_fields': ['cando_data'],
    },
    'reportcardapppayment': {
        'icon': 'credit',
        'columns': ['id', 'student', 'bulan', 'tahun', 'jumlah', 'jumlah_dibayar', 'status', 'via', 'tanggal_bayar'],
        'filters': ['status', 'via', 'tahun', 'bulan'],
        'search': ['bulan', 'nama_pembayar', 'bank_asal', 'catatan'],
    },
    'reportcardappindividualassignment': {
        'icon': 'edit',
        'columns': ['id', 'title', 'assignment_type', 'skill_focus', 'student', 'status', 'due_on'],
        'filters': ['assignment_type', 'status', 'skill_focus'],
        'search': ['title', 'brief'],
        'manual_children': [('submissions', 'assignment_id', 'Jawaban Siswa (Submissions)')],
        'hide_fields': ['points'],
    },
    'reportcardappinstructor': {'icon': 'user'},
    'reportcardapplearningmaterial': {'icon': 'book', 'search': ['title'] },
    'reportcardappsessionphoto': {'icon': 'camera'},
    'lessonplanlessonplan': {
        'icon': 'folder',
        'columns': ['id', 'bulan', 'tahun', 'topic', 'cefr_level', 'student', 'status', 'nama_guru'],
        'filters': ['status', 'cefr_level', 'tahun'],
        'search': ['topic', 'tujuan_pembelajaran', 'nama_guru'],
    },

    # ===== Website LMS =====
    'users': {
        'icon': 'user',
        'columns': ['id', 'name', 'email', 'role', 'english_level', 'program', 'package', 'age', 'phone'],
        'filters': ['role', 'english_level', 'program', 'package', 'gender'],
        'search': ['name', 'nickname', 'email', 'phone', 'guardian_name', 'instructor_name'],
        'hide_fields': ['password', 'remember_token'],
    },
    'enrollments': {
        'icon': 'check',
        'columns': ['id', 'user', 'course', 'status', 'progress', 'started_on', 'target_completion_on'],
        'filters': ['status'],
        'search': ['coach_notes'],
    },
    'programs': {
        'icon': 'users',
        'columns': ['id', 'name', 'audience', 'level_range', 'format', 'sort_order'],
        'search': ['name', 'audience', 'summary'],
        'json_fields': ['outcomes'],
    },
    'courses': {
        'icon': 'book',
        'columns': ['id', 'title', 'code', 'program', 'cefr_level', 'price', 'seats', 'featured'],
        'filters': ['cefr_level', 'featured'],
        'search': ['title', 'code', 'slug', 'description'],
        'json_fields': ['skills', 'includes'],
    },
    'lessons': {
        'icon': 'layers',
        'columns': ['id', 'course', 'week', 'title', 'focus', 'delivery_mode', 'minutes', 'is_published'],
        'filters': ['delivery_mode', 'is_published'],
        'search': ['title', 'focus'],
        'json_fields': ['materials'],
    },
    'quizzes': {
        'icon': 'help',
        'columns': ['id', 'title', 'course', 'level', 'skill_focus', 'status', 'time_limit_minutes', 'due_on'],
        'filters': ['status', 'level', 'skill_focus'],
        'search': ['title', 'instructions'],
        'json_fields': ['questions'],
        'hide_fields': ['points'],
        'json_hint': {
            'questions': ('Format JSON, contoh: [{"no": 1, "question": "…", '
                          '"options": {"A": "…", "B": "…"}, "answer": "A", "points": 10}]'),
        },
    },
    'quizattempts': {
        'icon': 'chart',
        'columns': ['id', 'quiz', 'user', 'score', 'submitted_at'],
        'search': ['feedback'],
        'json_fields': ['answers'],
    },
    'submissions': {
        'icon': 'inbox',
        'columns': ['id', 'assignment_id', 'user', 'score', 'submitted_at'],
        'search': ['response', 'feedback'],
        'json_fields': ['response'],
    },
    'learningplans': {
        'icon': 'compass',
        'columns': ['id', 'user', 'course', 'current_level', 'target_level', 'status', 'review_on'],
        'filters': ['status', 'current_level', 'target_level'],
        'search': ['primary_goal', 'teacher_note'],
        'json_fields': ['focus_skills', 'weekly_routine'],
    },
    'appointments': {
        'icon': 'calendar',
        'columns': ['id', 'student_name', 'email', 'phone', 'goal', 'preferred_slot', 'status'],
        'filters': ['status'],
        'search': ['student_name', 'email', 'phone', 'goal', 'notes'],
    },
    'inquiries': {
        'icon': 'message',
        'columns': ['id', 'parent_name', 'student_name', 'email', 'age_group', 'current_level', 'status'],
        'filters': ['status', 'age_group'],
        'search': ['parent_name', 'student_name', 'email', 'learning_goals'],
    },
}

# Urutan sidebar per grup (yang datanya aktif ditaruh atas)
GROUP_ORDER = {
    'Lesson Operations': [
        'reportcardappstudent', 'reportcardapplessonsession',
        'reportcardappindividualassignment', 'submissions',
        'reportcardapppayment', 'reportcardappreportcard', 'lessonplanlessonplan',
    ],
    'Supporting Data': [
        'reportcardappinstructor', 'reportcardapplearningmaterial',
    ],
    'Website': [
        'users', 'enrollments', 'programs', 'courses', 'learningplans',
    ],
}

# Model yang ditutup aksesnya dari CRUD generik panel (tabel tetap ada di DB).
# Disembunyikan 2026-07-30: fitur mati / kosong tanpa jalur tulis & tak tampil ke siswa —
# sessionphoto, lessons, appointments.
# 'inquiries' TETAP di sini agar tak muncul sebagai tabel mentah di sidebar, TAPI kini
# aktif dipakai: form /konsultasi-gratis menulisnya (Inquiry::create) dan panel
# menampilkannya lewat board khusus "Pendaftaran" (persetujuan + ACC → murid inti).
# enrollments & learningplans DIPERTAHANKAN karena portal LMS masih aktif query keduanya.
HIDDEN_MODELS = {
    'quizzes', 'quizattempts',
    'reportcardappsessionphoto', 'lessons', 'appointments', 'inquiries',
    'reportcardappclassgroup', 'reportcardappclasspayment', 'learningactivity', 'carouselslide', 'expense', 'partner', 'partnerbill', 'reportcardappclassschedule',
}


# ===== Format form: dropdown pilihan =====
CEFR = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2']
BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
         'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
GRADE = ['A', 'B', 'C', 'D', 'E']

# Berlaku ke semua model berdasarkan nama kolom
GLOBAL_CHOICES = {
    'cefr_level': CEFR, 'target_level': CEFR, 'current_level': CEFR,
    'english_level': CEFR, 'level': CEFR, 'level_range': ['A1–A2', 'A2–B1', 'B1–B2', 'B2–C1'],
    'bulan': BULAN,
    'jenis_kelamin': ['L', 'P'],
    'gender': ['L', 'P'],
    'predikat': ['Istimewa', 'Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'],
    'program': ['privat', 'classroom'],
    'kelas': ['starter', 'reguler'],
    'package': ['starter', 'reguler'],
    'mode': ['kunjungan', 'online'],
    'delivery_mode': ['online', 'offline', 'hybrid'],
    'status_level': ['Naik Level', 'Tetap', 'Dalam Proses'],
    'hubungan_wali': ['Ayah', 'Ibu', 'Wali'],
}

# Override / tambahan per model
FIELD_CHOICES = {
    'reportcardapplessonsession': {'status': ['completed', 'scheduled'], 'mode': ['kunjungan', 'online']},
    'reportcardapppayment': {'status': ['lunas', 'belum'], 'via': ['transfer_bank', 'cash', 'ewallet']},
    'reportcardappstudent': {'tipe': ['personal', 'kelompok'], 'kelompok': ['A', 'B', 'C']},
    'reportcardappindividualassignment': {'assignment_type': ['paket', 'quiz', 'flashcard', 'essay', 'audio', 'editorial'],
                                          'status': ['draft', 'published', 'expired']},
    'users': {'role': ['student', 'instructor', 'admin']},
    'quizzes': {'status': ['draft', 'published', 'closed']},
    'appointments': {'status': ['requested', 'confirmed', 'completed', 'cancelled']},
    'inquiries': {'status': ['new', 'contacted', 'enrolled', 'closed']},
    'enrollments': {'status': ['active', 'paused', 'completed', 'cancelled']},
    'learningplans': {'status': ['active', 'completed', 'archived']},
    'lessonplanlessonplan': {'status': ['draft', 'published']},
    'reportcardappreportcard': {f: GRADE for f in
        ['final_grade', 'grammar_grade', 'listening_grade', 'reading_grade',
         'speaking_grade', 'vocabulary_grade', 'writing_grade']},
}

# ===== Format form: contoh JSON siap pakai (sesuai format asli di database) =====
JSON_TEMPLATES = {
    'quizzes': {'questions': '''[
  {"no": 1, "soal": "She ___ to school every day.", "pilihan": ["go", "goes", "going", "gone"], "jawaban": "B", "poin": 25},
  {"no": 2, "soal": "I ___ apples.", "pilihan": ["like", "likes", "liking", "liked"], "jawaban": "A", "poin": 25}
]'''},
    'quizattempts': {'answers': '{"1": "B", "2": "A", "3": "C"}'},
    'submissions': {'response': '{"1": "A", "2": "B", "3": "C", "4": "D"}'},
    'reportcardappreportcard': {'cando_data': '''[
  {"skill": "Listening", "desc": "Sudah bisa mendengarkan kosakata dasar", "status": "ok", "notes": ""},
  {"skill": "Reading", "desc": "Mampu membaca kalimat dengan intonasi yang benar", "status": "ok", "notes": ""},
  {"skill": "Writing", "desc": "Dapat menulis kalimat dasar", "status": "ok", "notes": ""},
  {"skill": "Speaking", "desc": "Bisa merespon pertanyaan singkat", "status": "ok", "notes": ""},
  {"skill": "Grammar", "desc": "Memahami pola Simple Present Tense", "status": "ok", "notes": ""},
  {"skill": "Vocabulary", "desc": "Menghafal 50 kosakata dasar", "status": "ok", "notes": ""}
]'''},
    'courses': {
        'skills': '["Speaking", "Listening", "Reading", "Writing"]',
        'includes': '["Modul PDF", "Sesi 1-on-1", "Sertifikat", "Laporan bulanan"]',
    },
    'programs': {'outcomes': '["Basic vocabulary", "Daily conversation", "Phonics & intonation"]'},
    'lessons': {'materials': '["Modul Unit 1", "Video: Daily Routine", "Worksheet PR"]'},
    'learningplans': {
        'focus_skills': '["all"]',
        'weekly_routine': '''{
  "Materi": "- Simple Present Tense\\n- Daily Vocabulary Practice",
  "Kegiatan": "Minggu 1: Review materi dasar.\\nMinggu 2: Latihan percakapan.\\nMinggu 3: Penguatan kosakata.\\nMinggu 4: Praktik gabungan.",
  "Penilaian": "Fokus bulan ini adalah memperkuat fondasi bahasa Inggris siswa.",
  "Pekerjaan rumah": "- Menghafal kosakata baru tiap minggu.\\n- Membuat 10 kalimat latihan."
}'''},
}


# ===== Field JSON yang formatnya tergantung jenis (mengikuti parser di website Laravel) =====
TYPED_JSON = {
    'reportcardappindividualassignment': {
        'field': 'brief',
        'switch': 'assignment_type',
        'templates': {
            'quiz': '''[
  {"no": 1, "soal": "She ___ to school every day.", "pilihan": ["go", "goes", "going", "gone"], "jawaban": "B", "poin": 25},
  {"no": 2, "soal": "Which one is the MAIN STATEMENT?", "pilihan": ["Because it makes me relax.", "I love listening to music.", "Especially at night.", "Which helps me focus."], "jawaban": "B", "poin": 25}
]''',
            'flashcard': '''[
  {"no": 1, "indo": "ambigu", "english": "ambiguous", "poin": 10},
  {"no": 2, "indo": "menganalisis", "english": "analyze", "poin": 10},
  {"no": 3, "indo": "menyimpulkan", "english": "conclude", "poin": 10}
]''',
        },
        'plain_hint': {
            'essay': 'Plain text instructions. Example: Write a paragraph about your daily routine (100 words).',
            'audio': 'Plain text instructions. Example: Tell me about yourself in 1 min max. (Question audio file goes in prompt_audio_path)',
            'editorial': 'Plain text instructions for an editorial task.',
        },
        # 'paket' (Paket Tugas): brief = array halaman, tiap halaman {type, ...} — dibangun via builder.
        'json_types': ['paket'],
    },
}

# Jenis halaman dalam satu Paket Tugas + field wajibnya (untuk validasi server).
PAKET_PAGE_SPECS = {
    'quiz':      ['soal', 'pilihan', 'jawaban'],
    'flashcard': ['indo', 'english'],
    'essay':     ['perintah'],
}


# ===== Slug pendek untuk URL (yang lama tetap berfungsi) =====
SHORT_SLUGS = {
    'reportcardappstudent': 'students',
    'reportcardapplessonsession': 'publications',
    'reportcardappreportcard': 'reports',
    'reportcardapppayment': 'payments',
    'reportcardappindividualassignment': 'assignments',
    'lessonplanlessonplan': 'lesson-plans',
    'reportcardappinstructor': 'instructors',
    'reportcardapplearningmaterial': 'materials',
    'reportcardappsessionphoto': 'photos',
    'users': 'web-users',
    'quizattempts': 'quiz-attempts',
    'learningplans': 'learning-plans',
}


# ===== Default & urutan field form =====
# 'NOW' = diisi tanggal/jam saat ini ketika membuat data baru
FORM_DEFAULTS = {
    'reportcardapplessonsession': {
        'tanggal': 'TODAY',
        'durasi': 30,
        # mode & status sengaja TIDAK di-default → kosong sampai guru menandai manual
        # (tanggal lewat ≠ pertemuan sudah jalan)
    },
    'reportcardappindividualassignment': {
        'instructor': 1,          # Sir [Instruktur]
        'status': 'published',
        'publication_days': 7,
        'published_at': 'NOW',
        'unlock_on': 'TODAY',
        'due_on': 'TODAY+7',
        'estimated_minutes': 20,
    },
}

# points diisi otomatis (kolom NOT NULL & dipakai view SQL website — tidak boleh drop):
# dijumlah dari 'poin' tiap soal di JSON, fallback 100
AUTO_POINTS = {
    'reportcardappindividualassignment': 'brief',
    'quizzes': 'questions',
}

# created_at & updated_at otomatis 'NOW' di semua form (saat tambah data)
AUTO_NOW_FIELDS = ('created_at', 'updated_at')

# Field vital ditaruh paling atas
FIELD_ORDER = {
    'reportcardappindividualassignment': ['student', 'title', 'assignment_type'],
    'reportcardapplessonsession': ['student', 'tanggal', 'status', 'mode', 'topik', 'materi',
                                   'aktivitas', 'pr_diberikan', 'rencana_berikutnya', 'progress', 'catatan'],
}

# The parent data uses typed, permission-checked Django Admin forms.
# Block generic JSON CRUD so calculated Bloom snapshots cannot be rewritten by hand.
HIDDEN_MODELS = set(HIDDEN_MODELS) | {'studentlearningprofile','studentmonthlyrecap','studentskillprogress','classroomfreemonth'}

HIDDEN_MODELS = set(HIDDEN_MODELS) | {'libraryguide','libraryguidestep','libraryguideprogress'}


# ===== Jenis kelas =====
# Kelas Reguler (kelas Grovehill sendiri) memakai konfigurasi BAWAAN ini — tidak diatur per kelas.
# Kelas Mitra mengikuti kesepakatan mitranya (menu Mitra).
KELAS_REGULER_DEFAULT = {'tarif': 150000, 'pertemuan': 8, 'kapasitas': 10}
KAPASITAS_REGULER_MAKS = 10   # Kelas Reguler maksimal 10 anak; Kelas Mitra tanpa batas kapasitas
LOKASI_DEFAULT = 'Kelas Grovehill & Co, [Alamat disensor], [Kelurahan], [Kota]'
ZONA_WAKTU = 'WITA'
JENIS_KELAS = {'per_murid': 'Kelas Reguler', 'lembaga': 'Kelas Mitra'}
