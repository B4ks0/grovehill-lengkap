<?php

use App\Support\BloomCatalog;
use App\Support\BloomCurriculum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bloom_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('skill_key',100)->unique();
            $table->string('cefr_level',10)->index();
            $table->string('bloom_level',20)->index();
            $table->string('area',30)->index();
            $table->string('title',255);
            $table->text('description');
            $table->json('criteria');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        $now=now();
        $all=BloomCatalog::legacy()->concat(BloomCurriculum::all())->values();
        foreach ($all->map(fn ($skill,$index)=>[
                'skill_key'=>$skill['key'], 'cefr_level'=>$skill['cefr'], 'bloom_level'=>$skill['level'],
                'area'=>$skill['area'], 'title'=>$skill['title'], 'description'=>$skill['description'],
                'criteria'=>json_encode($skill['criteria'],JSON_UNESCAPED_UNICODE),
                'sort_order'=>$index,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now,
            ])->chunk(100) as $chunk) {
            DB::table('bloom_indicators')->insert($chunk->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bloom_indicators');
    }
};
