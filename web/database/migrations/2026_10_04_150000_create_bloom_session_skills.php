<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('bloom_session_skills',function(Blueprint $t){
   $t->id();$t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
   $t->unsignedBigInteger('session_id');$t->string('skill_key',100);
   $t->foreignId('assessment_id')->nullable()->constrained('bloom_skill_assessments')->nullOnDelete();
   $t->text('basis')->nullable();$t->timestamps();
   $t->unique(['student_id','session_id','skill_key'],'bloom_session_student_skill_unique');
   $t->index('session_id');
  });
 }
 public function down(): void {Schema::dropIfExists('bloom_session_skills');}
};
