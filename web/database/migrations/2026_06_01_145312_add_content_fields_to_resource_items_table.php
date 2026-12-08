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
        Schema::table('resource_items', function (Blueprint $table) {
            $table->text('content_text')->nullable()->after('summary');
            $table->string('file_path')->nullable()->after('url');
            $table->date('published_on')->nullable()->after('unlock_on');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('resource_items', function (Blueprint $table) {
            $table->dropColumn(['content_text', 'file_path', 'published_on']);
        });
    }
};
