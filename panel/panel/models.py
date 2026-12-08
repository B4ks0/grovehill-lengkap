# This is an auto-generated Django model module.
# You'll have to do the following manually to clean this up:
#   * Rearrange models' order
#   * Make sure each model has one field with primary_key=True
#   * Make sure each ForeignKey and OneToOneField has `on_delete` set to the desired behavior
#   * Remove `managed = False` lines if you wish to allow Django to create, modify, and delete the table
# Feel free to rename the models, but don't rename db_table values or field names.
from django.db import models
from django.db import transaction
from .gender import GENDER_CHOICES
from django.core.exceptions import ValidationError
from django.core.validators import MaxValueValidator
from django.utils import timezone


class Appointments(models.Model):
    id = models.BigAutoField(primary_key=True)
    student_name = models.CharField(max_length=255)
    email = models.CharField(max_length=255)
    phone = models.CharField(max_length=255, blank=True, null=True)
    goal = models.CharField(max_length=255)
    preferred_slot = models.CharField(max_length=255)
    status = models.CharField(max_length=255)
    notes = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'appointments'


class Courses(models.Model):
    id = models.BigAutoField(primary_key=True)
    program = models.ForeignKey('Programs', models.DO_NOTHING)
    title = models.CharField(max_length=255)
    slug = models.CharField(unique=True, max_length=255)
    code = models.CharField(unique=True, max_length=255)
    cefr_level = models.CharField(max_length=255)
    duration = models.CharField(max_length=255)
    schedule = models.CharField(max_length=255)
    seats = models.PositiveIntegerField()
    price = models.DecimalField(max_digits=8, decimal_places=2)
    description = models.TextField()
    skills = models.JSONField()
    includes = models.JSONField()
    cover_image = models.CharField(max_length=255, blank=True, null=True)
    featured = models.IntegerField()
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'courses'


class Enrollments(models.Model):
    id = models.BigAutoField(primary_key=True)
    user = models.ForeignKey('Users', models.DO_NOTHING)
    course = models.ForeignKey(Courses, models.DO_NOTHING)
    status = models.CharField(max_length=255)
    progress = models.PositiveIntegerField()
    started_on = models.DateField(blank=True, null=True)
    target_completion_on = models.DateField(blank=True, null=True)
    coach_notes = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'enrollments'


class Inquiries(models.Model):
    id = models.BigAutoField(primary_key=True)
    parent_name = models.CharField(max_length=255)
    # Diisi form /daftar LMS: 'self' = murid daftar sendiri, 'guardian' = didaftarkan orang tua/wali
    registration_type = models.CharField(max_length=20, default='guardian')
    student_name = models.CharField(max_length=255)
    jenis_kelamin = models.CharField('Jenis kelamin', max_length=1, blank=True, null=True, choices=GENDER_CHOICES)
    email = models.CharField(max_length=255)
    wa_number = models.CharField(max_length=30, blank=True, null=True)
    alamat = models.CharField(max_length=255, blank=True, null=True)
    kelurahan = models.CharField(max_length=120, blank=True, null=True)
    kecamatan = models.CharField(max_length=120, blank=True, null=True)
    kota = models.CharField(max_length=120, blank=True, null=True)
    provinsi = models.CharField(max_length=120, blank=True, null=True)
    age_group = models.CharField(max_length=255)
    current_level = models.CharField(max_length=255)
    program = models.CharField(max_length=255, blank=True, null=True)
    learning_goals = models.TextField()
    status = models.CharField(max_length=255)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'inquiries'


class LearningPlans(models.Model):
    id = models.BigAutoField(primary_key=True)
    user = models.ForeignKey('Users', models.DO_NOTHING)
    course = models.ForeignKey(Courses, models.DO_NOTHING, blank=True, null=True)
    backend_plan_id = models.PositiveBigIntegerField(unique=True, blank=True, null=True)
    current_level = models.CharField(max_length=255)
    target_level = models.CharField(max_length=255)
    primary_goal = models.TextField()
    focus_skills = models.JSONField()
    weekly_routine = models.JSONField()
    teacher_note = models.TextField(blank=True, null=True)
    review_on = models.DateField(blank=True, null=True)
    status = models.CharField(max_length=255)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'learning_plans'


class Lessons(models.Model):
    id = models.BigAutoField(primary_key=True)
    course = models.ForeignKey(Courses, models.DO_NOTHING)
    week = models.PositiveIntegerField()
    title = models.CharField(max_length=255)
    focus = models.CharField(max_length=255)
    delivery_mode = models.CharField(max_length=255)
    minutes = models.PositiveIntegerField()
    materials = models.JSONField(blank=True, null=True)
    is_published = models.IntegerField()
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'lessons'


class Programs(models.Model):
    id = models.BigAutoField(primary_key=True)
    name = models.CharField(max_length=255)
    slug = models.CharField(unique=True, max_length=255)
    audience = models.CharField(max_length=255)
    level_range = models.CharField(max_length=255)
    format = models.CharField(max_length=255)
    summary = models.TextField()
    outcomes = models.JSONField()
    sort_order = models.PositiveIntegerField()
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'programs'


class QuizAttempts(models.Model):
    id = models.BigAutoField(primary_key=True)
    quiz = models.ForeignKey('Quizzes', models.DO_NOTHING)
    user = models.ForeignKey('Users', models.DO_NOTHING)
    answers = models.JSONField()
    score = models.PositiveIntegerField(blank=True, null=True)
    feedback = models.TextField(blank=True, null=True)
    submitted_at = models.DateTimeField(blank=True, null=True)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'quiz_attempts'


class Quizzes(models.Model):
    id = models.BigAutoField(primary_key=True)
    course = models.ForeignKey(Courses, models.DO_NOTHING)
    lesson = models.ForeignKey(Lessons, models.DO_NOTHING, blank=True, null=True)
    assigned_user = models.ForeignKey('Users', models.DO_NOTHING, blank=True, null=True)
    title = models.CharField(max_length=255)
    level = models.CharField(max_length=255)
    skill_focus = models.CharField(max_length=255)
    instructions = models.TextField()
    questions = models.JSONField()
    time_limit_minutes = models.PositiveIntegerField()
    points = models.PositiveIntegerField()
    due_on = models.DateField(blank=True, null=True)
    status = models.CharField(max_length=255)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'quizzes'


class Submissions(models.Model):
    id = models.BigAutoField(primary_key=True)
    assignment_id = models.PositiveBigIntegerField()
    user = models.ForeignKey('Users', models.DO_NOTHING)
    response = models.TextField()
    file_path = models.CharField(max_length=255, blank=True, null=True)
    score = models.PositiveIntegerField(blank=True, null=True)
    feedback = models.TextField(blank=True, null=True)
    submitted_at = models.DateTimeField(blank=True, null=True)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    # diisi saat sesi live ditutup; baris ber-locked_at tidak pernah
    # dikirim lagi ke murid, hanya guru yang boleh membacanya
    locked_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'submissions'


class Users(models.Model):
    id = models.BigAutoField(primary_key=True)
    backend_student_id = models.PositiveBigIntegerField(unique=True, blank=True, null=True)
    name = models.CharField(max_length=255)
    nickname = models.CharField(max_length=255, blank=True, null=True)
    email = models.CharField(unique=True, max_length=255)
    role = models.CharField(max_length=255)
    phone = models.CharField(max_length=255, blank=True, null=True)
    timezone = models.CharField(max_length=255)
    english_level = models.CharField(max_length=255, blank=True, null=True)
    package = models.CharField(max_length=255, blank=True, null=True)
    program = models.CharField(max_length=20, default='privat')
    instructor_name = models.CharField(max_length=255, blank=True, null=True)
    guardian_name = models.CharField(max_length=255, blank=True, null=True)
    age = models.PositiveIntegerField(blank=True, null=True)
    gender = models.CharField('Jenis kelamin', max_length=255, blank=True, null=True, choices=GENDER_CHOICES)
    domicile = models.CharField(max_length=255, blank=True, null=True)
    meet_link = models.CharField(max_length=255, blank=True, null=True)
    meet_unlocked = models.IntegerField()
    is_active = models.IntegerField(default=1)
    avatar = models.CharField(max_length=255, blank=True, null=True)
    email_verified_at = models.DateTimeField(blank=True, null=True)
    password = models.CharField(max_length=255)
    remember_token = models.CharField(max_length=100, blank=True, null=True)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'users'


class BloomIndicator(models.Model):
    id = models.BigAutoField(primary_key=True)
    skill_key = models.CharField(max_length=100, unique=True)
    cefr_level = models.CharField(max_length=10)
    bloom_level = models.CharField(max_length=20)
    area = models.CharField(max_length=30)
    title = models.CharField(max_length=255)
    title_en = models.CharField(max_length=255, blank=True, null=True)
    description = models.TextField()
    description_en = models.TextField(blank=True, null=True)
    criteria = models.JSONField()
    criteria_en = models.JSONField(blank=True, null=True)
    example_en = models.TextField(blank=True, null=True)
    topics = models.JSONField(blank=True, null=True)
    topics_en = models.JSONField(blank=True, null=True)
    sort_order = models.PositiveIntegerField(default=0)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'bloom_indicators'


class BloomSkillAssessment(models.Model):
    id = models.BigAutoField(primary_key=True)
    student = models.ForeignKey('Users', models.DO_NOTHING, related_name='+')
    assessor = models.ForeignKey('Users', models.DO_NOTHING, related_name='+', blank=True, null=True)
    skill_key = models.CharField(max_length=100)
    score = models.PositiveSmallIntegerField(validators=[MaxValueValidator(100)])
    assessed_on = models.DateField()
    evidence = models.TextField()
    note = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    def clean(self):
        super().clean()
        if self.assessed_on and self.assessed_on > timezone.now().date():
            raise ValidationError({'assessed_on': 'Penilaian tidak boleh bertanggal di masa depan.'})

    class Meta:
        managed = False
        db_table = 'bloom_skill_assessments'


class ReportCardAppStudent(models.Model):
    id = models.BigAutoField(primary_key=True)
    nama_lengkap = models.CharField(max_length=200)
    panggilan = models.CharField(max_length=100)
    usia = models.IntegerField(blank=True, null=True)
    sekolah = models.CharField("Nama sekolah", max_length=200, blank=True, default="", help_text="Nama sekolah formal; terpisah dari kelas sekolah dan kelas les.")
    kelas_sekolah = models.CharField("Kelas sekolah", max_length=30, blank=True, default="", help_text="Contoh: 5 SD. Terpisah dari kelas atau paket les.")
    jenis_kelamin = models.CharField('Jenis kelamin', max_length=1, blank=True, choices=GENDER_CHOICES)
    orang_tua = models.CharField(max_length=200)
    telp = models.CharField(max_length=20)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    cefr_level = models.CharField(max_length=2, blank=True)
    domisili = models.CharField(max_length=200)
    kelas = models.CharField(max_length=10, blank=True)  # paket privat; classroom = ''
    program = models.CharField(max_length=20, default='privat')
    class_group_id = models.BigIntegerField(blank=True, null=True)
    student_id = models.CharField(unique=True, max_length=20)
    instructor_id = models.BigIntegerField(blank=True, null=True)
    email = models.CharField(max_length=200)
    # password_plain DIHAPUS 2026-08-30: sandi polos tidak lagi disimpan.
    # Panel membuat sandi acak, menunjukkannya SEKALI, lalu hanya menyimpan
    # hash bcrypt di users.password. Model unmanaged, jadi tanpa migrasi.

    class Meta:
        managed = False
        db_table = 'report_card_app_student'

    @transaction.atomic
    def save(self, *args, **kwargs):
        super().save(*args, **kwargs)
        from .profile_sync import sync_students
        # Refresh fields when a caller saves only a subset of the model.
        sync_students([type(self).objects.get(pk=self.pk)])


class ReportCardAppInstructor(models.Model):
    id = models.BigAutoField(primary_key=True)
    staff_id = models.CharField(unique=True, max_length=20)
    nama_lengkap = models.CharField(max_length=200)
    panggilan = models.CharField(max_length=100)
    email = models.CharField(max_length=254)
    telp = models.CharField(max_length=20)
    jabatan = models.CharField(max_length=100)
    spesialisasi = models.CharField(max_length=200)
    bio = models.TextField()
    is_active = models.IntegerField()
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_instructor'

    @transaction.atomic
    def save(self, *args, **kwargs):
        super().save(*args, **kwargs)
        from .profile_sync import sync_students
        sync_students(ReportCardAppStudent.objects.filter(instructor_id=self.pk))


class ReportCardAppLessonsession(models.Model):
    id = models.BigAutoField(primary_key=True)
    tanggal = models.DateField()
    topik = models.CharField(max_length=300)
    materi = models.TextField()
    aktivitas = models.TextField()
    progress = models.TextField()
    pr_diberikan = models.TextField()
    rencana_berikutnya = models.TextField()
    durasi = models.IntegerField(blank=True, null=True)
    catatan = models.TextField()
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING)
    mode = models.CharField(max_length=10, blank=True)
    status = models.CharField(max_length=10, blank=True)
    # Penanda MILIK-KELOMPOK (group-owned). Kolom ditambah via DDL 2026-08-15.
    # Materi/pertemuan kelompok disimpan SEKALI (class_group_id terisi) lalu VIEW
    # v_lesson_sessions menyebarkannya ke semua anggota saat dibaca. student_id
    # tetap menunjuk 1 anggota (FK NOT NULL) tapi diabaikan oleh cabang kelompok.
    class_group_id = models.BigIntegerField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'report_card_app_lessonsession'


class ReportCardAppSessionlibrary(models.Model):
    """Urutan materi Pustaka yang dipakai pada satu pertemuan."""
    id = models.BigAutoField(primary_key=True)
    session_id = models.BigIntegerField()
    library_item_id = models.BigIntegerField()
    sort_order = models.PositiveIntegerField(default=0)
    created_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_sessionlibrary'
        unique_together = (('session_id', 'library_item_id'),)


class ReportCardAppReportcard(models.Model):
    id = models.BigAutoField(primary_key=True)
    bulan = models.CharField(max_length=20)
    tahun = models.IntegerField()
    cefr_level = models.CharField(max_length=2)
    cando_data = models.JSONField()
    catatan = models.TextField()
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    rekomendasi = models.TextField()
    tanggal_pengesahan = models.CharField(max_length=100)
    nama_guru = models.CharField(max_length=200)
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING)
    final_grade = models.CharField(max_length=1)
    grammar_grade = models.CharField(max_length=1)
    hubungan_wali = models.CharField(max_length=30)
    listening_grade = models.CharField(max_length=1)
    no_laporan = models.CharField(max_length=50)
    periode_belajar = models.CharField(max_length=100)
    predikat = models.CharField(max_length=30)
    reading_grade = models.CharField(max_length=1)
    speaking_grade = models.CharField(max_length=1)
    status_level = models.CharField(max_length=30)
    tanggal_laporan = models.CharField(max_length=50)
    target_level = models.CharField(max_length=2)
    vocabulary_grade = models.CharField(max_length=1)
    writing_grade = models.CharField(max_length=1)
    catatan_perkembangan = models.TextField()

    class Meta:
        managed = False
        db_table = 'report_card_app_reportcard'


class ReportCardAppPayment(models.Model):
    prepared_on = models.DateField('Tagihan disiapkan pada', null=True, blank=True, editable=False)
    id = models.BigAutoField(primary_key=True)
    billing_package_id = models.BigIntegerField(null=True, blank=True, unique=True, editable=False)
    bulan = models.CharField(max_length=20)
    tahun = models.IntegerField()
    jumlah = models.IntegerField()
    jumlah_dibayar = models.IntegerField()
    status = models.CharField(max_length=10)
    tanggal_bayar = models.DateField(blank=True, null=True)
    via = models.CharField(max_length=20)
    bank_asal = models.CharField(max_length=100)
    bank_tujuan = models.CharField(max_length=100)
    nama_pembayar = models.CharField(max_length=200)
    bukti_struk = models.CharField('Bukti Pembayaran', max_length=100, blank=True, null=True)
    catatan = models.TextField()
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING)

    class Meta:
        managed = False
        db_table = 'report_card_app_payment'



class ClassroomFreeMonth(models.Model):
    """One explicit monthly waiver; expiry never erases its financial history."""
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING, db_constraint=False,
                               related_name='free_months', verbose_name='Pelajar')
    period_start = models.DateField('Bulan gratis')
    enabled = models.BooleanField('Mode gratis', default=True)
    note = models.CharField('Catatan', max_length=500, blank=True, default='')
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_classroomfreemonth'
        verbose_name = 'Gratis bulanan'
        verbose_name_plural = 'Gratis bulanan'
        unique_together = (('student', 'period_start'),)
        indexes = [models.Index(fields=['period_start', 'enabled'], name='free_month_period_mode')]

    def clean(self):
        from .free_months import validate_free_month
        validate_free_month(self)

    def save(self, *args, **kwargs):
        from django.db import transaction
        from django.utils import timezone
        with transaction.atomic():
            ReportCardAppStudent.objects.select_for_update().get(pk=self.student_id)
            now = timezone.now()
            if not self.created_at:
                self.created_at = now
            self.updated_at = now
            self.full_clean()
            return super().save(*args, **kwargs)

    def delete(self, *args, **kwargs):
        from django.core.exceptions import ValidationError
        from django.utils import timezone
        if self.period_start < timezone.now().date().replace(day=1):
            raise ValidationError('Bulan yang sudah lewat disimpan sebagai riwayat dan tidak dapat dihapus.')
        return super().delete(*args, **kwargs)

    def __str__(self):
        return f'{self.student.nama_lengkap} · {self.period_start:%Y-%m}'


class ReportCardAppIndividualassignment(models.Model):
    id = models.BigAutoField(primary_key=True)
    title = models.CharField(max_length=255)
    assignment_type = models.CharField(max_length=30)
    skill_focus = models.CharField(max_length=100)
    brief = models.TextField()
    due_on = models.DateField(blank=True, null=True)
    unlock_on = models.DateField(blank=True, null=True)
    estimated_minutes = models.PositiveIntegerField()
    points = models.PositiveIntegerField()
    status = models.CharField(max_length=20)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    instructor = models.ForeignKey(ReportCardAppInstructor, models.DO_NOTHING, blank=True, null=True)
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING)
    publication_days = models.PositiveIntegerField()
    published_at = models.DateTimeField(blank=True, null=True)
    prompt_audio_path = models.CharField(max_length=500, blank=True, default='')
    class_group_id = models.BigIntegerField(blank=True, null=True)
    # Live Assignment: saklar buka/tutup manual (lihat apply_live_assignment_1.sh)
    is_live = models.BooleanField(default=False)
    live_state = models.CharField(max_length=10, default='closed')
    live_opened_at = models.DateTimeField(blank=True, null=True)
    live_closed_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'report_card_app_individualassignment'


class ReportCardAppLearningmaterial(models.Model):
    id = models.BigAutoField(primary_key=True)
    title = models.CharField(max_length=255)
    material_type = models.CharField(max_length=30)
    level = models.CharField(max_length=2)
    summary = models.TextField()
    content_text = models.TextField()
    skill_focus = models.CharField(max_length=100)
    estimated_minutes = models.PositiveIntegerField()
    published_on = models.DateField()
    unlock_on = models.DateField(blank=True, null=True)
    url = models.CharField(max_length=500)
    file = models.CharField(max_length=100, blank=True, null=True)
    is_required = models.IntegerField()
    status = models.CharField(max_length=20)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    instructor = models.ForeignKey(ReportCardAppInstructor, models.DO_NOTHING, blank=True, null=True)
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING)
    class_group_id = models.BigIntegerField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'report_card_app_learningmaterial'


class ReportCardAppSessionphoto(models.Model):
    id = models.BigAutoField(primary_key=True)
    foto = models.CharField(max_length=100)
    keterangan = models.CharField(max_length=200)
    uploaded_at = models.DateTimeField()
    session = models.ForeignKey(ReportCardAppLessonsession, models.DO_NOTHING)

    class Meta:
        managed = False
        db_table = 'report_card_app_sessionphoto'


class LessonPlanLessonplan(models.Model):
    id = models.BigAutoField(primary_key=True)
    bulan = models.CharField(max_length=20)
    tahun = models.IntegerField()
    topic = models.CharField(max_length=200)
    cefr_level = models.CharField(max_length=2)
    skill_focus = models.CharField(max_length=20)
    tujuan_pembelajaran = models.TextField()
    materials = models.TextField()
    kegiatan_pembelajaran = models.TextField()
    penilaian = models.TextField()
    pekerjaan_rumah = models.TextField()
    catatan = models.TextField()
    notes_untuk_ortu = models.TextField()
    nama_guru = models.CharField(max_length=200)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    student = models.ForeignKey(ReportCardAppStudent, models.DO_NOTHING)
    status = models.CharField(max_length=10)

    class Meta:
        managed = False
        db_table = 'lesson_plan_lessonplan'


class ReportCardAppClassgroup(models.Model):
    id = models.BigAutoField(primary_key=True)
    name = models.CharField(max_length=150)
    description = models.TextField(blank=True, null=True)
    instructor_id = models.BigIntegerField(blank=True, null=True)
    is_active = models.IntegerField(default=1)
    meetings_per_month = models.PositiveIntegerField(default=8)
    meeting_schedule = models.CharField(max_length=150, blank=True, default='')
    # Pembayaran: 'per_murid' = tiap anak ditagih fee_per_student (tabel payment);
    # 'lembaga' = satu tagihan sekaligus institution_fee per bulan untuk seluruh kelas (tabel classpayment).
    billing_mode = models.CharField(max_length=10, default='per_murid')
    fee_per_student = models.PositiveIntegerField(default=150000)
    institution_fee = models.PositiveIntegerField(default=0)
    institution_name = models.CharField(max_length=200, blank=True, default='')
    billing_start = models.DateField(blank=True, null=True)
    billing_note = models.TextField(blank=True, null=True)
    # Kelas Mitra: kesepakatan melekat pada MITRA (report_card_app_partner), bukan pada kelas.
    partner_id = models.BigIntegerField(blank=True, null=True)
    # Jadwal kelas (slot hari+jam ada di ReportCardAppClassschedule)
    kapasitas = models.PositiveSmallIntegerField(blank=True, null=True)
    lokasi = models.CharField(max_length=255, blank=True, default='')
    pertemuan_pertama = models.DateField(blank=True, null=True)
    jadwal_berlaku = models.DateField(blank=True, null=True)
    jadwal_catatan = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_classgroup'

    @property
    def is_lembaga(self):
        return self.billing_mode == 'lembaga'


class ReportCardAppClasspayment(models.Model):
    """Tagihan bulanan satu KELAS mode lembaga (mis. PPA: Rp1.000.000 untuk seluruh anak)."""
    id = models.BigAutoField(primary_key=True)
    class_group = models.ForeignKey(ReportCardAppClassgroup, models.DO_NOTHING)
    bulan = models.CharField(max_length=20)
    tahun = models.IntegerField()
    jumlah = models.PositiveIntegerField(default=0)
    jumlah_dibayar = models.PositiveIntegerField(default=0)
    status = models.CharField(max_length=10, default='belum')
    tanggal_bayar = models.DateField(blank=True, null=True)
    via = models.CharField(max_length=20, blank=True, default='')
    nama_pembayar = models.CharField(max_length=200, blank=True, default='')
    catatan = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_classpayment'
        unique_together = (('class_group', 'bulan', 'tahun'),)


class ReportCardAppClassattendance(models.Model):
    """Kehadiran per murid per tanggal untuk classroom."""
    id = models.BigAutoField(primary_key=True)
    class_group_id = models.BigIntegerField()
    student_id = models.BigIntegerField()
    attendance_date = models.DateField()
    status = models.CharField(max_length=10, default='hadir')
    note = models.CharField(max_length=255, blank=True, default='')
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_classattendance'
        unique_together = (('class_group_id', 'student_id', 'attendance_date'),)


class ReportCardAppAssignmenttemplate(models.Model):
    """Template Tugas/Materi: "resep" yang bisa dipakai berulang ke kelompok mana pun.
    Hanya sumber salinan awal — begitu di-assign, jadi tugas/materi milik-kelompok
    biasa (tak terhubung hidup ke template). Tabel berdiri sendiri, tidak menyentuh
    data murid/nilai. Ditambah via DDL 2026-08-16."""
    id = models.BigAutoField(primary_key=True)
    kind = models.CharField(max_length=10, default='tugas')      # 'tugas' | 'materi'
    title = models.CharField(max_length=300)
    assignment_type = models.CharField(max_length=30, default='essay')
    skill_focus = models.CharField(max_length=100, blank=True, default='')
    brief = models.TextField(blank=True, default='')             # tugas: brief · materi: isi materi (teks sumber)
    points = models.IntegerField(default=10)
    estimated_minutes = models.IntegerField(default=15)
    aktivitas = models.TextField(blank=True, default='')         # materi
    pr_diberikan = models.TextField(blank=True, default='')      # materi
    rencana_berikutnya = models.TextField(blank=True, default='')  # materi
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_assignmenttemplate'


class ReportCardAppLibraryitem(models.Model):
    """Perpustakaan LMS (global): konten baca/tonton/dengar untuk SEMUA murid aktif.
    Tabel berdiri sendiri (tak menyentuh data murid/nilai). Ditambah via DDL 2026-08-16.
    kind: artikel|video|audio|pdf. body: artikel→JSON blok (sama format materi), lainnya→deskripsi.
    category > subcategory = dua tingkat rak (mis. Grammar > Tenses); subcategory boleh kosong."""
    id = models.BigAutoField(primary_key=True)
    kind = models.CharField(max_length=15, default='artikel')
    category = models.CharField(max_length=80, default='Umum')
    subcategory = models.CharField(max_length=80, blank=True, default='')
    title = models.CharField(max_length=300)
    summary = models.CharField(max_length=500, blank=True, default='')
    body = models.TextField(blank=True, default='')
    media_url = models.CharField(max_length=500, blank=True, default='')
    cover_emoji = models.CharField(max_length=16, blank=True, default='')
    level = models.CharField(max_length=12, blank=True, default='')
    # --- dwibahasa (DDL 2026-09-23) ---
    # lang_asal = bahasa yang ADA DI KOLOM body (bukan "bahasa asli penulisan").
    # Artikel ID→EN: lang_asal tetap 'id', kolom _en yang diisi.
    lang_asal = models.CharField(max_length=2, default='id')
    title_en = models.CharField(max_length=300, blank=True, default='')
    summary_en = models.CharField(max_length=500, blank=True, default='')
    body_en = models.TextField(blank=True, null=True, default='')
    reading_minutes = models.IntegerField(default=5)
    is_featured = models.IntegerField(default=0)
    status = models.CharField(max_length=20, default='draft')
    sort_order = models.IntegerField(default=0)
    published_at = models.DateTimeField(blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    def __str__(self):
        return self.title

    class Meta:
        managed = False
        db_table = 'report_card_app_libraryitem'


class ReportCardAppLibrarytopic(models.Model):
    """Topik di dalam satu rak Perpustakaan (mis. Grammar > Tenses).

    Berdiri sendiri, BUKAN turunan dari isi: topik boleh belum punya satu pun
    konten dan tetap tampil di submenu murid. Urutan ditentukan guru —
    category_order mengurutkan rak, sort_order mengurutkan topik di dalam rak.
    Tabel ditambah via DDL 2026-09-02 (bash /root/apply_topik_pustaka.sh)."""
    id = models.BigAutoField(primary_key=True)
    category = models.CharField(max_length=80)
    category_order = models.IntegerField(default=0)
    name = models.CharField(max_length=80)
    sort_order = models.IntegerField(default=0)
    cover_emoji = models.CharField(max_length=16, blank=True, default='')
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_librarytopic'
        unique_together = (('category', 'name'),)


class BlogArticle(models.Model):
    id = models.BigAutoField(primary_key=True)
    slug = models.SlugField(max_length=255, unique=True)
    title = models.CharField('Judul', max_length=255)
    summary = models.TextField('Ringkasan')
    body = models.TextField('Isi artikel (Indonesia)')
    title_en = models.CharField('Judul Inggris', max_length=255, blank=True, null=True)
    summary_en = models.TextField('Ringkasan Inggris', blank=True, null=True)
    body_en = models.TextField('Isi artikel (Inggris)', blank=True, null=True)
    category = models.CharField('Topik', max_length=60, choices=[('karier', 'Karier & peluang'), ('pendidikan', 'Pendidikan'), ('belajar', 'Strategi belajar')], default='belajar')
    author_name = models.CharField('Penulis', max_length=255, default='Grovehill & Co')
    status = models.CharField(max_length=20, choices=[('draft', 'Draf'), ('published', 'Publikasi')], default='draft')
    is_featured = models.BooleanField('Artikel unggulan', default=False)
    published_at = models.DateTimeField('Tanggal publikasi', blank=True, null=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        managed = False
        db_table = 'blog_articles'
        verbose_name = 'Artikel Blog Publik'
        verbose_name_plural = 'Artikel Blog Publik'


class BlogArticleSource(models.Model):
    id = models.BigAutoField(primary_key=True)
    article = models.ForeignKey(BlogArticle, models.CASCADE, related_name='sources')
    title = models.CharField('Judul sumber', max_length=255)
    publisher = models.CharField('Penerbit', max_length=255)
    url = models.URLField('Tautan sumber', max_length=2000)
    published_on = models.DateField('Tanggal terbit sumber', blank=True, null=True)
    accessed_on = models.DateField('Tanggal akses', blank=True, null=True)
    sort_order = models.PositiveIntegerField('Urutan', default=0)

    class Meta:
        managed = False
        db_table = 'blog_article_sources'
        ordering = ['sort_order', 'id']
        verbose_name = 'Sumber Artikel Blog'
        verbose_name_plural = 'Sumber Artikel Blog'


def _auto_str(self):
    preferred = ('nama_lengkap', 'name', 'title', 'student_name', 'full_name', 'nama', 'panggilan', 'username', 'email', 'subject', 'topik')
    for fname in preferred:
        try:
            val = getattr(self, fname, None)
        except Exception:
            val = None
        if val:
            return str(val)
    for f in self._meta.fields:
        if isinstance(f, models.CharField):
            val = getattr(self, f.name, None)
            if val:
                return str(val)
    return f"{self.__class__.__name__} #{self.pk}"


import sys as _sys
_mod = _sys.modules[__name__]
for _n in list(dir(_mod)):
    _o = getattr(_mod, _n)
    if isinstance(_o, type) and issubclass(_o, models.Model) and _o.__module__ == __name__:
        _o.__str__ = _auto_str


_VERBOSE = {
    'Appointments': ('Appointment (Web Form)', 'Appointments (Web Form)'),
    'Courses': ('Course', 'Courses'),
    'Enrollments': ('Enrollment', 'Enrollments'),
    'Inquiries': ('Inquiry (Web Form)', 'Inquiries (Web Form)'),
    'LearningPlans': ('Learning Plan', 'Learning Plans'),
    'Lessons': ('Course Lesson', 'Course Lessons'),
    'Programs': ('Program', 'Programs'),
    'QuizAttempts': ('Legacy Quiz Attempt', 'Legacy Quiz Attempts'),
    'Quizzes': ('Legacy Quiz (unused)', 'Legacy Quizzes (unused)'),
    'Submissions': ('Submission', 'Submissions'),
    'Users': ('Website User', 'Website Users'),
    'ReportCardAppStudent': ('Student', 'Students'),
    'ReportCardAppInstructor': ('Instructor', 'Instructors'),
    'ReportCardAppLessonsession': ('Lesson Publication', 'Lesson Publications'),
    'ReportCardAppReportcard': ('Report Card', 'Report Cards'),
    'ReportCardAppPayment': ('Payment', 'Payments'),
    'ReportCardAppClasspayment': ('Class Payment', 'Class Payments'),
    'ReportCardAppIndividualassignment': ('Assignment & Quiz', 'Assignments & Quizzes'),
    'ReportCardAppLearningmaterial': ('Learning Material', 'Learning Materials'),
    'ReportCardAppSessionphoto': ('Session Photo', 'Session Photos'),
    'LessonPlanLessonplan': ('Lesson Plan', 'Lesson Plans'),
}

for _n in list(dir(_mod)):
    _o = getattr(_mod, _n)
    if isinstance(_o, type) and issubclass(_o, models.Model) and _o.__module__ == __name__:
        if _o.__name__ in _VERBOSE:
            _o._meta.verbose_name, _o._meta.verbose_name_plural = _VERBOSE[_o.__name__]

class BloomSessionSkill(models.Model):
    id = models.BigAutoField(primary_key=True)
    student = models.ForeignKey(Users, models.DO_NOTHING, related_name='+')
    session = models.ForeignKey(ReportCardAppLessonsession, models.DO_NOTHING, related_name='+')
    skill_key = models.CharField(max_length=100)
    assessment = models.ForeignKey(BloomSkillAssessment, models.DO_NOTHING, null=True, blank=True, related_name='+')
    basis = models.TextField(null=True, blank=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    def clean(self):
        super().clean()
        if self.assessment_id:
            assessment = self.assessment
            if assessment.student_id != self.student_id or assessment.skill_key != self.skill_key:
                raise ValidationError({'assessment': 'Penilaian harus milik pelajar dan kemampuan yang sama.'})
            if self.session.status != 'completed':
                raise ValidationError({'assessment': 'Nilai hasil belajar hanya boleh ditautkan ke sesi yang sudah selesai.'})
        if self.student_id and self.session_id:
            student = self.student
            session = self.session
            own = session.student_id == student.backend_student_id and not session.class_group_id
            backend = ReportCardAppStudent.objects.filter(pk=student.backend_student_id).first()
            classroom = bool(backend and backend.class_group_id and session.class_group_id == backend.class_group_id)
            if not own and not classroom:
                raise ValidationError({'session': 'Sesi harus milik pelajar atau classroom pelajar tersebut.'})

    class Meta:
        managed = False
        db_table = 'bloom_session_skills'
        unique_together = (('student', 'session', 'skill_key'),)


class StudentLearningProfile(models.Model):
    id = models.BigAutoField(primary_key=True)
    user = models.OneToOneField(Users, models.DO_NOTHING, related_name='+', limit_choices_to={'role': 'student'}, verbose_name='Pelajar')
    learning_started_on = models.DateField('Mulai belajar', null=True, blank=True)
    cefr_level = models.CharField('Level CEFR', max_length=20, null=True, blank=True, choices=[(v,v) for v in ['PRE-A1','A1','A2','B1','B2','C1','C2']])
    assessed_on = models.DateField('Tanggal penilaian CEFR', null=True, blank=True)
    vocabulary_estimate = models.PositiveIntegerField('Perkiraan kosakata', null=True, blank=True)
    vocabulary_assessed_on = models.DateField('Tanggal pencatatan kosakata', null=True, blank=True)
    vocabulary_is_lower_bound = models.BooleanField('Jumlah kosakata merupakan batas bawah (+)', default=False)
    summary = models.TextField('Catatan instruktur', null=True, blank=True)
    created_at = models.DateTimeField(null=True, blank=True)
    updated_at = models.DateTimeField(null=True, blank=True)

    class Meta:
        managed = False
        db_table = 'student_learning_profiles'
        verbose_name = 'Profil perkembangan'
        verbose_name_plural = 'Profil perkembangan pelajar'

    def __str__(self):
        return str(self.user.name)


class StudentMonthlyRecap(models.Model):
    id = models.BigAutoField(primary_key=True)
    user = models.ForeignKey(Users, models.DO_NOTHING, related_name='+', limit_choices_to={'role': 'student'}, verbose_name='Pelajar')
    period_start = models.DateField('Bulan laporan (tanggal 1)')
    data = models.JSONField(default=dict)
    created_at = models.DateTimeField(null=True, blank=True)
    updated_at = models.DateTimeField(null=True, blank=True)

    class Meta:
        managed = False
        db_table = 'student_monthly_recaps'
        unique_together = (('user', 'period_start'),)
        verbose_name = 'Rekap bulanan'
        verbose_name_plural = 'Rekap bulanan orang tua/wali'

    def __str__(self):
        return f'{self.user.name} — {self.period_start:%Y-%m}'


class StudentSkillProgress(models.Model):
    id = models.BigAutoField(primary_key=True)
    user = models.ForeignKey(Users, models.DO_NOTHING, related_name='+', limit_choices_to={'role': 'student'}, verbose_name='Pelajar')
    skill_key = models.CharField(max_length=40, choices=[(v,v) for v in ['listening','speaking','reading','writing','grammar','vocabulary']])
    percentage = models.DecimalField(max_digits=5, decimal_places=2, null=True, blank=True)
    status = models.CharField(max_length=30, null=True, blank=True, choices=[('mastered','Dikuasai'),('developing','Sedang dikembangkan')])
    assessed_on = models.DateField(null=True, blank=True)
    note = models.TextField(null=True, blank=True)
    created_at = models.DateTimeField(null=True, blank=True)
    updated_at = models.DateTimeField(null=True, blank=True)

    class Meta:
        managed = False
        db_table = 'student_skill_progress'
        unique_together = (('user', 'skill_key'),)
        verbose_name = 'Catatan skill pendukung'
        verbose_name_plural = 'Catatan skill pendukung'

class LibraryGuide(models.Model):
    article = models.OneToOneField(ReportCardAppLibraryitem, models.PROTECT, db_column='library_item_id', related_name='practice_guide', verbose_name='Artikel utama')
    title = models.CharField(max_length=200, verbose_name='Judul panduan (Indonesia)')
    title_en = models.CharField(max_length=200, blank=True, default='', verbose_name='Judul panduan (Inggris)')
    introduction = models.TextField(blank=True, null=True, verbose_name='Pengantar (Indonesia)')
    introduction_en = models.TextField(blank=True, null=True, verbose_name='Pengantar (Inggris)')
    status = models.CharField(max_length=20, choices=[('draft','Draft'),('published','Terbit')], default='draft')
    revision = models.PositiveIntegerField(default=1)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)
    class Meta:
        managed=False
        db_table='library_guides'
        verbose_name='Panduan praktik Pustaka'
        verbose_name_plural='Panduan praktik Pustaka'
    def __str__(self): return self.title
    def clean(self):
        if self.article_id and self.article.kind!='artikel':
            raise ValidationError({'article':'Panduan hanya dapat ditautkan ke artikel.'})
        if self.status=='published' and self.article_id and self.article.status!='published':
            raise ValidationError({'article':'Artikel utama harus terbit sebelum panduannya diterbitkan.'})

class LibraryGuideStep(models.Model):
    guide = models.ForeignKey(LibraryGuide, models.CASCADE, related_name='steps')
    position = models.PositiveIntegerField(default=1, verbose_name='Urutan')
    title = models.CharField(max_length=200, verbose_name='Judul langkah (Indonesia)')
    title_en = models.CharField(max_length=200, blank=True, default='', verbose_name='Judul langkah (Inggris)')
    instructions = models.TextField(verbose_name='Instruksi dan contoh (Indonesia)')
    instructions_en = models.TextField(blank=True, null=True, verbose_name='Instruksi dan contoh (Inggris)')
    prompt = models.TextField(verbose_name='Pertanyaan untuk kolom jawaban (Indonesia)')
    prompt_en = models.TextField(blank=True, null=True, verbose_name='Pertanyaan untuk kolom jawaban (Inggris)')
    placeholder = models.CharField(max_length=300, blank=True, default='', verbose_name='Petunjuk dalam kolom (Indonesia)')
    placeholder_en = models.CharField(max_length=300, blank=True, default='', verbose_name='Petunjuk dalam kolom (Inggris)')
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)
    class Meta:
        managed=False
        db_table='library_guide_steps'
        ordering=('position','id')
        verbose_name='Langkah panduan'
        verbose_name_plural='Langkah panduan'
    def __str__(self):return f'{self.position}. {self.title}'
    def clean(self):
        if self.position<1:raise ValidationError({'position':'Urutan dimulai dari 1.'})
        for field in ['title','instructions','prompt']:
            if not str(getattr(self,field,'')).strip():raise ValidationError({field:'Kolom ini harus diisi.'})

class LibraryGuideProgress(models.Model):
    user = models.ForeignKey(Users, models.PROTECT)
    guide = models.ForeignKey(LibraryGuide, models.PROTECT, related_name='responses')
    answers = models.JSONField(default=dict)
    completed_step_ids = models.JSONField(default=list)
    current_step_id = models.PositiveBigIntegerField(blank=True, null=True)
    version = models.PositiveIntegerField(default=0)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)
    class Meta:
        managed=False
        db_table='library_guide_progress'
        unique_together=(('user','guide'),)
        verbose_name='Jawaban panduan pelajar'
        verbose_name_plural='Jawaban panduan pelajar'


class HomePoster(models.Model):
    """Poster di bagian "Publikasi" beranda grovehill.co.id. Dibaca langsung oleh
    home.blade.php (yang aktif, urut sort_order). Gambar disimpan di storage Hostinger."""
    id = models.BigAutoField(primary_key=True)
    title = models.CharField('Judul', max_length=200)
    title_en = models.CharField('Judul Inggris', max_length=200, blank=True, null=True)
    image_url = models.CharField(max_length=500)
    thumb_url = models.CharField(max_length=500)
    thumb_width = models.PositiveIntegerField(default=0)
    thumb_height = models.PositiveIntegerField(default=0)
    sort_order = models.IntegerField(default=0)
    is_active = models.BooleanField('Tampil di beranda', default=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_homeposter'
        verbose_name = 'Poster beranda'
        verbose_name_plural = 'Poster beranda'


class LearningActivity(models.Model):
    """Latihan mandiri LMS (/portal/latihan) — dibuat seeder Laravel; panel hanya melihat & mengatur tayang."""
    id = models.BigAutoField(primary_key=True)
    category = models.CharField(max_length=40)
    level = models.CharField(max_length=20)
    title = models.CharField(max_length=255)
    summary = models.TextField(blank=True, null=True)
    instructions = models.TextField(blank=True, null=True)
    estimated_minutes = models.PositiveSmallIntegerField(default=10)
    questions = models.TextField(blank=True, null=True)
    is_published = models.BooleanField(default=True)
    sort_order = models.IntegerField(default=0)
    created_at = models.DateTimeField(blank=True, null=True)
    updated_at = models.DateTimeField(blank=True, null=True)

    class Meta:
        managed = False
        db_table = 'learning_activities'


class CarouselSlide(models.Model):
    """Slide carousel di beranda LMS murid (baris ber-link_url); sisanya dari slides.json di server."""
    id = models.BigAutoField(primary_key=True)
    label = models.CharField(max_length=200, blank=True)
    image = models.CharField(max_length=255)
    order = models.IntegerField(default=0)
    is_active = models.BooleanField(default=True)
    uploaded_at = models.DateTimeField(blank=True, null=True)
    link_url = models.CharField(max_length=500, blank=True, default='')

    class Meta:
        managed = False
        db_table = 'report_card_app_carouselslide'


class Expense(models.Model):
    """Pengeluaran les (gaji tutor, sewa, internet, cetak, …) — untuk laba bersih di menu Keuangan."""
    id = models.BigAutoField(primary_key=True)
    tanggal = models.DateField()
    kategori = models.CharField(max_length=30)
    keterangan = models.CharField(max_length=255)
    jumlah = models.PositiveIntegerField(default=0)
    via = models.CharField(max_length=20, blank=True, default='')
    penerima = models.CharField(max_length=200, blank=True, default='')
    bukti_url = models.CharField(max_length=500, blank=True, default='')
    catatan = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_expense'


class Partner(models.Model):
    """Mitra pembiaya Kelas Mitra (lembaga atau perorangan) + isi kesepakatannya."""
    id = models.BigAutoField(primary_key=True)
    nama = models.CharField(max_length=200)
    jenis = models.CharField(max_length=20, default='lembaga')          # lembaga | perorangan
    kontak_nama = models.CharField(max_length=200, blank=True, default='')
    telp = models.CharField(max_length=30, blank=True, default='')
    email = models.CharField(max_length=200, blank=True, default='')
    alamat = models.CharField(max_length=255, blank=True, default='')
    nilai_kesepakatan = models.PositiveIntegerField(default=0)          # Rp per siklus
    pertemuan_per_siklus = models.PositiveSmallIntegerField(default=1)
    siklus = models.CharField(max_length=20, default='bulanan')         # legacy bulanan=per-paket; kalender=bulanan; per_sesi
    calendar_billing_start = models.DateField('Mulai tagihan bulanan kalender', blank=True, null=True)
    mulai = models.DateField(blank=True, null=True)
    catatan = models.TextField(blank=True, null=True)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_partner'

    def __str__(self):
        return self.nama

    @property
    def per_pertemuan(self):
        return round(self.nilai_kesepakatan / self.pertemuan_per_siklus) if self.pertemuan_per_siklus else 0


class PartnerBill(models.Model):
    billing_package_id = models.BigIntegerField(null=True, blank=True, unique=True, editable=False)
    """Tagihan ke mitra: satu per bulan (siklus bulanan) atau satu per sesi (siklus per_sesi)."""
    id = models.BigAutoField(primary_key=True)
    partner = models.ForeignKey(Partner, models.DO_NOTHING)
    class_group_id = models.BigIntegerField(blank=True, null=True)
    siklus = models.CharField(max_length=20, default='bulanan')
    bulan = models.CharField(max_length=20)
    tahun = models.IntegerField()
    sesi_tanggal = models.DateField(blank=True, null=True)
    pertemuan = models.PositiveSmallIntegerField(default=1)
    jumlah = models.PositiveIntegerField(default=0)
    jumlah_dibayar = models.PositiveIntegerField(default=0)
    status = models.CharField(max_length=10, default='belum')
    tanggal_bayar = models.DateField(blank=True, null=True)
    via = models.CharField(max_length=20, blank=True, default='')
    catatan = models.TextField(blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_partnerbill'

    @property
    def periode(self):
        if self.siklus == 'kalender':
            return f'{self.bulan} {self.tahun}'
        if self.billing_package_id:
            pkg = (self._package_for_display if hasattr(self, '_package_for_display')
                   else BillingPackage.objects.filter(pk=self.billing_package_id).first())
            if pkg:return f'Paket {pkg.package_no} · {pkg.session_quota} pertemuan'

        return f"{self.sesi_tanggal.day} {self.bulan} {self.tahun}" if self.sesi_tanggal else f"{self.bulan} {self.tahun}"


class ReportCardAppClassschedule(models.Model):
    """Satu slot jadwal tetap kelas, mis. Kamis 16.30. hari: 0=Senin … 6=Minggu."""
    id = models.BigAutoField(primary_key=True)
    class_group_id = models.BigIntegerField()
    hari = models.PositiveSmallIntegerField()
    jam_mulai = models.TimeField()
    durasi_menit = models.PositiveSmallIntegerField(blank=True, null=True)
    created_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'report_card_app_classschedule'


class BillingAccount(models.Model):
    source_key = models.CharField(max_length=100, unique=True, editable=False)
    student_id = models.BigIntegerField(null=True, blank=True, editable=False)
    class_group_id = models.BigIntegerField(null=True, blank=True, editable=False)
    partner_id = models.BigIntegerField(null=True, blank=True, editable=False)
    label = models.CharField('Program / kelas', max_length=200)
    anchor_date = models.DateField('Tanggal mulai belajar')
    session_quota = models.PositiveSmallIntegerField('Pertemuan per paket', default=8)
    price = models.PositiveIntegerField('Biaya paket berikutnya', default=0)
    excused_limit = models.PositiveSmallIntegerField('Batas izin tanpa potong jatah per paket', default=2)
    enabled = models.BooleanField('Aktif', default=True)
    note = models.TextField('Catatan', blank=True, null=True)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    class Meta:
        managed=False
        db_table='report_card_app_billingaccount'
        verbose_name='Pengaturan paket belajar'
        verbose_name_plural='Pengaturan paket belajar'


class BillingPackage(models.Model):
    account = models.ForeignKey(BillingAccount, models.DO_NOTHING)
    package_no = models.PositiveIntegerField()
    session_quota = models.PositiveSmallIntegerField()
    price = models.PositiveIntegerField()
    is_free = models.BooleanField(default=False)
    starts_on = models.DateField(null=True, blank=True)
    projected_end_on = models.DateField(null=True, blank=True)
    completed_on = models.DateField(null=True, blank=True)
    used_sessions = models.PositiveSmallIntegerField(default=0)
    excused_sessions = models.PositiveSmallIntegerField(default=0)
    state = models.CharField(max_length=20)
    legacy_anchor = models.BooleanField(default=False)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    class Meta:
        managed=False
        db_table='report_card_app_billingpackage'
        unique_together=(('account','package_no'),)
        verbose_name='Paket belajar'
        verbose_name_plural='Paket belajar'


class BillingGrant(models.Model):
    account = models.ForeignKey(BillingAccount, models.DO_NOTHING)
    from_package = models.PositiveIntegerField('Mulai paket ke-')
    package_count = models.PositiveSmallIntegerField('Jumlah paket gratis',default=1,help_text='0 = gratis tanpa batas paket; 1 atau 2 = gratis terbatas.')
    enabled = models.BooleanField('Aktif',default=True)
    note = models.CharField('Catatan',max_length=500,blank=True,default='')
    legacy_source = models.CharField(max_length=100,null=True,blank=True,unique=True,editable=False)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    class Meta:
        managed=False
        db_table='report_card_app_billinggrant'
        verbose_name='Gratis paket'
        verbose_name_plural='Gratis paket'


class BillingOverride(models.Model):
    account = models.ForeignKey(BillingAccount,models.DO_NOTHING)
    session_id = models.BigIntegerField()
    treatment = models.CharField(max_length=12,choices=[('count','Dihitung'),('excuse','Izin disetujui, tidak dipotong'),('cancel','Sesi batal / tidak diikuti sebelum bergabung')])
    note = models.CharField(max_length=500,blank=True,default='')
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()
    class Meta:
        managed=False
        db_table='report_card_app_billingoverride'
        unique_together=(('account','session_id'),)
        verbose_name='Ketentuan hitung sesi'
        verbose_name_plural='Ketentuan hitung sesi'


class BillingUsage(models.Model):
    account = models.ForeignKey(BillingAccount,models.DO_NOTHING)
    package = models.ForeignKey(BillingPackage,models.DO_NOTHING)
    session_id = models.BigIntegerField()
    session_date = models.DateField()
    is_actual = models.BooleanField()
    is_counted = models.BooleanField()
    reason = models.CharField(max_length=100)
    current_row = models.BooleanField(default=True)
    class Meta:
        managed=False
        db_table='report_card_app_billingusage'
        unique_together=(('account','session_id'),)
        verbose_name='Pemakaian paket'
        verbose_name_plural='Pemakaian paket'


class GalleryPhoto(models.Model):
    title = models.CharField('Judul', max_length=200)
    caption = models.CharField('Keterangan', max_length=600, blank=True, default='')
    alt_text = models.CharField('Deskripsi aksesibilitas', max_length=300, blank=True, default='')
    category = models.CharField('Kategori', max_length=40, default='kelas', choices=[('kelas','Suasana kelas'),('praktik','Praktik belajar'),('kegiatan','Kebersamaan')])
    photo_date = models.DateField('Tanggal foto', blank=True, null=True)
    source_name = models.CharField(max_length=255, blank=True, default='')
    source_hash = models.CharField(max_length=64, blank=True, null=True, unique=True)
    image_path = models.CharField(max_length=500)
    thumb_path = models.CharField(max_length=500)
    width = models.PositiveIntegerField(default=0)
    height = models.PositiveIntegerField(default=0)
    sort_order = models.PositiveIntegerField('Urutan', default=0)
    is_visible = models.BooleanField('Tampil di galeri publik', default=False)
    created_at = models.DateTimeField()
    updated_at = models.DateTimeField()

    class Meta:
        managed = False
        db_table = 'gallery_photos'
        ordering = ['sort_order', 'id']
        verbose_name = 'Foto galeri'
        verbose_name_plural = 'Galeri website'

    def __str__(self):
        return self.title

    @property
    def image_url(self):
        return 'https://grovehill.co.id/storage/' + self.image_path

    @property
    def thumb_url(self):
        return 'https://grovehill.co.id/storage/' + self.thumb_path
