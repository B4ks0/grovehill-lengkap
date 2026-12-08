<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_activities', function (Blueprint $table) {
            $table->string('level', 12)->change();
        });
    }

    public function down(): void
    {
        Schema::table('learning_activities', function (Blueprint $table) {
            $table->string('level', 5)->change();
        });
    }
};
