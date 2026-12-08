<?php

use App\Support\BloomCurriculum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bloom_indicators', function (Blueprint $table) {
            $table->json('topics')->nullable()->after('criteria');
        });
        DB::table('bloom_indicators')->select('id','cefr_level','area')->orderBy('id')
            ->chunkById(100,function ($rows) {
                foreach ($rows as $row) {
                    DB::table('bloom_indicators')->where('id',$row->id)->update([
                        'topics'=>json_encode(BloomCurriculum::topicsFor($row->cefr_level,$row->area),JSON_UNESCAPED_UNICODE),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('bloom_indicators', fn (Blueprint $table) => $table->dropColumn('topics'));
    }
};
