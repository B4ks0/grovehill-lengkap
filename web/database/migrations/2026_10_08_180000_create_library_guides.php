<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('library_guides',function(Blueprint $t){$t->id();$t->bigInteger('library_item_id')->unique();$t->string('title',200);$t->string('title_en',200)->default('');$t->text('introduction')->nullable();$t->text('introduction_en')->nullable();$t->string('status',20)->default('draft')->index();$t->unsignedInteger('revision')->default(1);$t->timestamps();$t->foreign('library_item_id')->references('id')->on('report_card_app_libraryitem')->restrictOnDelete();});
  Schema::create('library_guide_steps',function(Blueprint $t){$t->id();$t->foreignId('guide_id')->constrained('library_guides')->cascadeOnDelete();$t->unsignedInteger('position')->default(1);$t->string('title',200);$t->string('title_en',200)->default('');$t->text('instructions');$t->text('instructions_en')->nullable();$t->text('prompt');$t->text('prompt_en')->nullable();$t->string('placeholder',300)->default('');$t->string('placeholder_en',300)->default('');$t->timestamps();$t->index(['guide_id','position']);});
  Schema::create('library_guide_progress',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->foreignId('guide_id')->constrained('library_guides')->restrictOnDelete();$t->json('answers');$t->json('completed_step_ids');$t->unsignedBigInteger('current_step_id')->nullable();$t->unsignedInteger('version')->default(0);$t->timestamps();$t->unique(['user_id','guide_id']);});
 }
 public function down():void {Schema::dropIfExists('library_guide_progress');Schema::dropIfExists('library_guide_steps');Schema::dropIfExists('library_guides');}
};
