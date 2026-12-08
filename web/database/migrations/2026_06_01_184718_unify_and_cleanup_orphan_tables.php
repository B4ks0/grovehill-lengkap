<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // View di bawah ini memakai sintaks khusus MySQL dan membaca tabel
        // milik Django. Di driver lain (SQLite saat tes) migrasi dilewati.
        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        // 1. View: v_resource_items — reads directly from Django learningmaterial
        DB::statement("
            CREATE OR REPLACE VIEW v_resource_items AS
            SELECT
                m.id,
                NULL                                                     AS course_id,
                NULL                                                     AS lesson_id,
                u.id                                                     AS assigned_user_id,
                m.title,
                m.material_type                                          AS type,
                m.level,
                m.summary,
                m.content_text,
                m.skill_focus,
                m.estimated_minutes,
                m.published_on,
                m.unlock_on,
                m.url,
                CASE WHEN m.file IS NOT NULL AND m.file != ''
                     THEN m.file ELSE NULL END                           AS file_path,
                m.is_required,
                m.status,
                COALESCE(i.panggilan, i.nama_lengkap)                   AS instructor_name,
                m.created_at,
                m.updated_at
            FROM report_card_app_learningmaterial m
            INNER JOIN users u ON u.backend_student_id = m.student_id
            LEFT  JOIN report_card_app_instructor i ON i.id = m.instructor_id
        ");

        // 2. Drop FK constraint on submissions FIRST so we can freely remap IDs
        Schema::table('submissions', function ($table) {
            $table->dropForeign(['assignment_id']);
        });

        // 3. Remap submissions: old assignments.id → new Django assignment id (match by title + student)
        Schema::disableForeignKeyConstraints();
        $rows = DB::select("
            SELECT a.id AS old_id, da.id AS new_id
            FROM assignments a
            JOIN users u ON u.id = a.assigned_user_id
            JOIN report_card_app_individualassignment da
                ON da.student_id = u.backend_student_id AND da.title = a.title
        ");
        foreach ($rows as $row) {
            DB::statement("UPDATE submissions SET assignment_id = ? WHERE assignment_id = ?", [$row->new_id, $row->old_id]);
        }
        Schema::enableForeignKeyConstraints();

        // 4. Drop orphaned tables — all data now in Django / covered by views
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lesson_sessions');
        Schema::dropIfExists('student_invoices');
        Schema::dropIfExists('student_reports');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('resource_items');
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // View di bawah ini memakai sintaks khusus MySQL dan membaca tabel
        // milik Django. Di driver lain (SQLite saat tes) migrasi dilewati.
        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement('DROP VIEW IF EXISTS v_resource_items');
    }
};
