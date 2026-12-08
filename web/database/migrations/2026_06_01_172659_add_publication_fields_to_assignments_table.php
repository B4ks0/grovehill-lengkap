<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedInteger('publication_days')->default(7)->after('status');
            $table->dateTime('published_at')->nullable()->after('publication_days');
        });

        // Update existing 'published' records to have a published_at
        DB::statement("UPDATE assignments SET published_at = created_at WHERE status = 'published' AND published_at IS NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['publication_days', 'published_at']);
        });
    }
};
