<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StudentStarSummary
{
    public static function forStudent(User $student, ?string $asOf = null): array
    {
        if (!Schema::hasTable('bloom_skill_assessments')) return ['average' => null, 'count' => 0];
        $today = min($asOf ?? today()->toDateString(), today()->toDateString());
        $query = DB::table('bloom_skill_assessments as a')
            ->where('a.student_id', $student->id)
            ->where('a.assessed_on', '<=', $today)
            ->whereBetween('a.score', [0, 100])
            ->whereNotExists(function ($latest) use ($today) {
                $latest->selectRaw('1')->from('bloom_skill_assessments as newer')
                    ->whereColumn('newer.student_id', 'a.student_id')
                    ->whereColumn('newer.skill_key', 'a.skill_key')
                    ->where('newer.assessed_on', '<=', $today)
                    ->where(function ($date) {
                        $date->whereColumn('newer.assessed_on', '>', 'a.assessed_on')
                            ->orWhere(function ($sameDay) {
                                $sameDay->whereColumn('newer.assessed_on', 'a.assessed_on')->whereColumn('newer.id', '>', 'a.id');
                            });
                    });
            });
        if (Schema::hasTable('bloom_indicators')) {
            $query->whereExists(fn ($active) => $active->selectRaw('1')->from('bloom_indicators as i')
                ->whereColumn('i.skill_key', 'a.skill_key')->where('i.is_active', true));
        } else {
            $query->whereIn('a.skill_key', BloomCatalog::all()->pluck('key'));
        }
        $result = $query->selectRaw('COUNT(*) as rated_count, AVG(a.score) / 20.0 as average_stars')->first();
        return ['average' => $result->average_stars === null ? null : (float) $result->average_stars, 'count' => (int) $result->rated_count];
    }
}
