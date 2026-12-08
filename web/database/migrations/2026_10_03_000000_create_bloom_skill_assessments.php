<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bloom_skill_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('skill_key', 100);
            $table->unsignedTinyInteger('score');
            $table->date('assessed_on');
            $table->text('evidence');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['student_id','skill_key','assessed_on','id'], 'bloom_student_skill_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloom_skill_assessments');
    }
};
