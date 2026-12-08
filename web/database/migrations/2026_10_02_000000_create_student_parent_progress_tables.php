<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Deliberately empty: these are instructor-supplied observations, not
        // estimates calculated from page views, catalog size or letter grades.
        Schema::create('student_learning_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('learning_started_on')->nullable();
            $table->string('cefr_level', 20)->nullable();
            $table->date('assessed_on')->nullable();
            $table->unsignedInteger('vocabulary_estimate')->nullable();
            $table->date('vocabulary_assessed_on')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
        });
        Schema::create('student_skill_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('skill_key', 40);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->string('status', 30)->nullable();
            $table->date('assessed_on')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'skill_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_skill_progress');
        Schema::dropIfExists('student_learning_profiles');
    }
};
