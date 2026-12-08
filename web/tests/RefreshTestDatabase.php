<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/**
 * Dipakai menggantikan RefreshDatabase pada tes yang menyentuh basis data.
 *
 * Produksi memakai MySQL: tabel report_card_app_* milik panel Django dan lima
 * view v_* menjembatani ke sana. View itu memakai sintaks khusus MySQL, jadi
 * migrasinya dilewati kalau drivernya bukan MySQL (lihat penjaga di tiap
 * migrasi). Akibatnya di SQLite tabel dasar Laravel tetap hidup — dan di sini
 * view v_* dibuat ulang sebagai alias di atas tabel itu, supaya model yang
 * menunjuk ke nama v_* tetap menemukan tabelnya saat tes berjalan.
 */
trait RefreshTestDatabase
{
    use RefreshDatabase {
        afterRefreshingDatabase as protected afterRefreshingDatabaseBawaan;
    }

    protected function afterRefreshingDatabase()
    {
        $this->afterRefreshingDatabaseBawaan();

        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $peta = [
            'v_assignments'      => 'assignments',
            'v_resource_items'   => 'resource_items',
            'v_lesson_sessions'  => 'lesson_sessions',
            'v_student_invoices' => 'student_invoices',
            'v_student_reports'  => 'student_reports',
        ];

        foreach ($peta as $view => $tabel) {
            DB::statement("DROP VIEW IF EXISTS {$view}");
            DB::statement("CREATE VIEW {$view} AS SELECT * FROM {$tabel}");
        }
    }
}
