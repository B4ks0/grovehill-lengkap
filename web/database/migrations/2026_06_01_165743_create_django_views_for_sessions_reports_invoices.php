<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // View di bawah ini memakai sintaks khusus MySQL dan membaca tabel
        // milik Django. Di driver lain (SQLite saat tes) migrasi dilewati.
        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        // View: v_lesson_sessions — reads directly from Django report_card_app_lessonsession
        DB::statement("
            CREATE OR REPLACE VIEW v_lesson_sessions AS
            SELECT
                s.id,
                u.id                                                                              AS user_id,
                (SELECT id FROM courses ORDER BY id LIMIT 1)                                     AS course_id,
                NULL                                                                              AS lesson_id,
                CAST(ROW_NUMBER() OVER (PARTITION BY s.student_id ORDER BY s.tanggal, s.id)
                     AS UNSIGNED)                                                                 AS session_number,
                CAST(CONCAT(s.tanggal, ' 17:00:00') AS DATETIME)                                AS scheduled_at,
                CAST(IFNULL(s.durasi, 60) AS UNSIGNED)                                          AS minutes,
                CASE WHEN s.tanggal < CURDATE() THEN 'completed' ELSE 'scheduled' END           AS status,
                IFNULL(s.topik, CONCAT('Sesi #', s.id))                                         AS focus,
                s.mode                                                                            AS mode,
                s.catatan                                                                         AS teacher_note,
                s.created_at,
                s.updated_at
            FROM report_card_app_lessonsession s
            INNER JOIN users u ON u.backend_student_id = s.student_id
        ");

        // View: v_student_reports — reads directly from Django report_card_app_reportcard
        DB::statement("
            CREATE OR REPLACE VIEW v_student_reports AS
            SELECT
                r.id,
                u.id                                                             AS user_id,
                (SELECT id FROM courses ORDER BY id LIMIT 1)                    AS course_id,
                IFNULL(r.no_laporan, CONCAT('RPT-', r.id))                      AS report_number,
                CONCAT('Laporan ', r.bulan, ' ', r.tahun)                       AS title,
                r.bulan                                                          AS period_month,
                CAST(r.tahun AS UNSIGNED)                                        AS period_year,
                r.cefr_level,
                r.target_level,
                r.final_grade,
                JSON_OBJECT(
                    'listening',   r.listening_grade,
                    'reading',     r.reading_grade,
                    'writing',     r.writing_grade,
                    'speaking',    r.speaking_grade,
                    'grammar',     r.grammar_grade,
                    'vocabulary',  r.vocabulary_grade
                )                                                                AS score_summary,
                r.cando_data                                                     AS can_do,
                r.catatan_perkembangan                                           AS instructor_note,
                r.rekomendasi                                                    AS recommendation,
                COALESCE(r.tanggal_laporan, DATE(r.created_at))                 AS published_on,
                'published'                                                      AS status,
                r.created_at,
                r.updated_at
            FROM report_card_app_reportcard r
            INNER JOIN users u ON u.backend_student_id = r.student_id
        ");

        // View: v_student_invoices — reads directly from Django report_card_app_payment
        DB::statement("
            CREATE OR REPLACE VIEW v_student_invoices AS
            SELECT
                p.id,
                u.id                                                             AS user_id,
                CONCAT('INV-', p.id)                                            AS invoice_number,
                CASE WHEN p.status = 'lunas' THEN CONCAT('RCP-', p.id)
                     ELSE NULL END                                               AS receipt_number,
                p.bulan                                                          AS period_month,
                CAST(p.tahun AS UNSIGNED)                                        AS period_year,
                COALESCE(p.tanggal_bayar, DATE(p.created_at))                   AS issued_on,
                NULL                                                             AS due_on,
                CONCAT('Les English ', p.bulan, ' ', p.tahun)                   AS item_name,
                p.catatan                                                        AS description,
                p.jumlah                                                         AS amount,
                p.jumlah_dibayar                                                 AS paid_amount,
                p.status,
                p.via                                                            AS payment_method,
                p.tanggal_bayar                                                  AS paid_on,
                p.catatan                                                        AS notes,
                p.created_at,
                p.updated_at
            FROM report_card_app_payment p
            INNER JOIN users u ON u.backend_student_id = p.student_id
        ");
    }

    public function down(): void
    {
        // View di bawah ini memakai sintaks khusus MySQL dan membaca tabel
        // milik Django. Di driver lain (SQLite saat tes) migrasi dilewati.
        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement('DROP VIEW IF EXISTS v_lesson_sessions');
        DB::statement('DROP VIEW IF EXISTS v_student_reports');
        DB::statement('DROP VIEW IF EXISTS v_student_invoices');
    }
};
