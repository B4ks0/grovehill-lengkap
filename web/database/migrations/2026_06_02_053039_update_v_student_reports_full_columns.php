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
                r.predikat,
                r.status_level,
                r.listening_grade,
                r.reading_grade,
                r.writing_grade,
                r.speaking_grade,
                r.grammar_grade,
                r.vocabulary_grade,
                JSON_OBJECT(
                    'listening',   r.listening_grade,
                    'reading',     r.reading_grade,
                    'writing',     r.writing_grade,
                    'speaking',    r.speaking_grade,
                    'grammar',     r.grammar_grade,
                    'vocabulary',  r.vocabulary_grade
                )                                                                AS score_summary,
                r.cando_data                                                     AS can_do,
                r.catatan                                                        AS catatan_instruktur,
                r.catatan_perkembangan                                           AS instructor_note,
                r.rekomendasi                                                    AS recommendation,
                r.nama_guru,
                r.hubungan_wali,
                r.nama_lembaga,
                r.periode_belajar,
                r.tanggal_pengesahan,
                COALESCE(r.tanggal_laporan, DATE(r.created_at))                 AS published_on,
                'published'                                                      AS status,
                r.created_at,
                r.updated_at
            FROM report_card_app_reportcard r
            INNER JOIN users u ON u.backend_student_id = r.student_id
        ");
    }

    public function down(): void
    {
        // View di bawah ini memakai sintaks khusus MySQL dan membaca tabel
        // milik Django. Di driver lain (SQLite saat tes) migrasi dilewati.
        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        // revert to old view omitted for brevity
    }
};
