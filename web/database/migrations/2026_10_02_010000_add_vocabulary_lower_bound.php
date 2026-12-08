<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('student_learning_profiles', function (Blueprint $table) {
            $table->boolean('vocabulary_is_lower_bound')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('student_learning_profiles', function (Blueprint $table) {
            $table->dropColumn('vocabulary_is_lower_bound');
        });
    }
};
