<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('gallery_photos',function(Blueprint $t){$t->id();$t->string('title',200);$t->string('caption',600)->default('');$t->string('alt_text',300)->default('');$t->string('category',40)->default('kelas');$t->date('photo_date')->nullable();$t->string('source_name',255)->default('');$t->string('source_hash',64)->nullable()->unique();$t->string('image_path',500);$t->string('thumb_path',500);$t->unsignedInteger('width')->default(0);$t->unsignedInteger('height')->default(0);$t->unsignedInteger('sort_order')->default(0);$t->boolean('is_visible')->default(false);$t->timestamps();$t->index(['is_visible','sort_order','id'],'gallery_public_order');$t->index('category');});}
 public function down(): void {Schema::dropIfExists('gallery_photos');}
};
