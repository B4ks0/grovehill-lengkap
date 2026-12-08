<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MonthlyLearningHistory
{
    public static function forStudent(User $student): array
    {
        if (!Schema::hasTable('student_monthly_recaps')) return [];
        $lastClosedMonth = CarbonImmutable::now(MonthlyParentRecap::TIMEZONE)->startOfMonth()->subMonth()->toDateString();
        $rows = DB::table('student_monthly_recaps')->where('user_id', $student->id)
            ->where('period_start', '<=', $lastClosedMonth)->orderBy('period_start')->get(['period_start','data']);
        $history = [];
        $achieved = [];
        $previous = [];
        $previousVocabulary = null;
        $previousLowerBound = false;
        $previousPeriod = null;

        foreach ($rows as $row) {
            $data = json_decode($row->data, true);
            if (!is_array($data)) continue;
            $data = app(MonthlyParentRecap::class)->refresh($student, CarbonImmutable::parse($row->period_start), $data);
            $metrics = $data['metrics'] ?? [];
            $bloom = $data['monthlyBloom'] ?? [];
            $baseline = (bool)($metrics['history_baseline'] ?? false);
            $vocabulary = isset($metrics['vocabulary_estimate']) && is_numeric($metrics['vocabulary_estimate']) && $metrics['vocabulary_estimate'] >= 0
                ? (int)$metrics['vocabulary_estimate'] : null;
            $cefr = strtoupper((string)($metrics['cefr_level'] ?? $data['report']['cefr_level'] ?? ''));
            if (!in_array($cefr, ['PRE-A1','A1','A2','B1','B2','C1','C2'], true)) $cefr = null;
            $skills = $bloom['skills'] ?? [];
            if ($vocabulary === null && $cefr === null && !$skills && !$baseline) continue;
            $beforeCount = count($achieved);
            $simulated = (bool)($metrics['is_simulated'] ?? false);
            foreach ($skills as $skill) {
                if (is_numeric($skill['score'] ?? null) && $skill['score'] >= 80 && $skill['score'] <= 100) $achieved[$skill['key']] = true;
                $evidence = mb_strtolower($skill['evidence'] ?? '');
                if (str_contains($evidence,'simulasi perkembangan historis') || str_contains($evidence,'simulasi riwayat') || str_contains($evidence,'estimasi retrospektif')) $simulated = true;
            }
            $hasRatings = ($bloom['rated_count'] ?? 0) > 0;
            $month = CarbonImmutable::parse($row->period_start)->locale('id');
            $contiguous = $month->subMonth()->format('Y-m') === $previousPeriod;
            $comparison = MonthlyBloomComparison::between($bloom, $contiguous ? $previous : []);
            $history[] = [
                'period'=>$month->format('Y-m'), 'label'=>$month->translatedFormat('F Y'),
                'short_label'=>$month->translatedFormat('M').' '.$month->format('y'),
                'cefr'=>$cefr, 'vocabulary'=>$vocabulary,
                'vocabulary_gain'=>$contiguous && !($metrics['vocabulary_is_lower_bound'] ?? false) && !$previousLowerBound && $vocabulary !== null && $previousVocabulary !== null ? $vocabulary-$previousVocabulary : null,
                'monthly_achieved'=>$hasRatings || $baseline ? (int)($bloom['achieved_count'] ?? 0) : null,
                'rated_count'=>(int)($bloom['rated_count'] ?? 0),
                'cumulative_achieved'=>$hasRatings || $baseline || $achieved ? count($achieved) : null,
                'first_achieved'=>$hasRatings || $baseline ? count($achieved)-$beforeCount : null,
                'improved_count'=>$comparison['has_baseline'] ? count($comparison['improved']) : null,
                'rating'=>isset($bloom['average']) ? round((float)$bloom['average'], 2) : null,
                'sessions'=>$data['completedCount'] ?? null, 'theme'=>$metrics['learning_theme'] ?? null,
                'baseline'=>$baseline, 'simulated'=>$simulated,
            ];
            $previous = $bloom;
            $previousVocabulary = $vocabulary;
            $previousLowerBound = (bool)($metrics['vocabulary_is_lower_bound'] ?? false);
            $previousPeriod = $month->format('Y-m');
        }

        return $history;
    }
}
