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
            CREATE OR REPLACE VIEW v_assignments AS
            SELECT
                a.id,
                (SELECT id FROM courses ORDER BY id LIMIT 1) AS course_id,
                NULL                                          AS lesson_id,
                u.id                                          AS assigned_user_id,
                a.title,
                a.assignment_type                             AS type,
                a.skill_focus,
                a.brief,
                a.due_on,
                a.unlock_on,
                a.prompt_audio_path,
                a.estimated_minutes,
                a.points,
                a.status,
                a.publication_days,
                a.published_at,
                a.created_at,
                a.updated_at
            FROM report_card_app_individualassignment a
            INNER JOIN users u ON u.backend_student_id = a.student_id
        ");
    }

    public function down(): void
    {
        // View di bawah ini memakai sintaks khusus MySQL dan membaca tabel
        // milik Django. Di driver lain (SQLite saat tes) migrasi dilewati.
        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement("
            CREATE OR REPLACE VIEW v_assignments AS
            SELECT
                a.id,
                (SELECT id FROM courses ORDER BY id LIMIT 1) AS course_id,
                NULL                                          AS lesson_id,
                u.id                                          AS assigned_user_id,
                a.title,
                a.assignment_type                             AS type,
                a.skill_focus,
                a.brief,
                a.due_on,
                a.unlock_on,
                a.estimated_minutes,
                a.points,
                a.status,
                a.publication_days,
                a.published_at,
                a.created_at,
                a.updated_at
            FROM report_card_app_individualassignment a
            INNER JOIN users u ON u.backend_student_id = a.student_id
        ");
    }
};
