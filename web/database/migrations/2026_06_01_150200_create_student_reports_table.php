<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('report_number')->unique();
            $table->string('title');
            $table->string('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->string('cefr_level');
            $table->string('target_level')->nullable();
            $table->string('final_grade');
            $table->json('score_summary');
            $table->json('can_do')->nullable();
            $table->text('instructor_note')->nullable();
            $table->text('recommendation')->nullable();
            $table->date('published_on');
            $table->string('status')->default('published');
            $table->timestamps();

            $table->index(['user_id', 'period_year', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_reports');
    }
};
