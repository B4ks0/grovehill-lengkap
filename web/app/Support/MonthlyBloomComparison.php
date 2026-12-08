<?php

namespace App\Support;

final class MonthlyBloomComparison
{
    public static function between(array $current, array $previous): array
    {
        $before = collect($previous['skills'] ?? [])->keyBy('key');
        $hasBaseline = $before->contains(fn ($skill) => is_numeric($skill['score'] ?? null));
        $new = [];
        $improved = [];
        $changes = [];
        $estimated = false;

        if ($hasBaseline) {
            foreach ($current['skills'] ?? [] as $skill) {
                if (!is_numeric($skill['score'] ?? null)) continue;
                $prior = $before->get($skill['key']);
                $priorScore = $prior['score'] ?? null;
                if ($skill['score'] >= 80 && (!is_numeric($priorScore) || $priorScore < 80)) {
                    $new[] = $skill;
                    $changes[$skill['key']] = ['kind' => 'new'];
                }
                if (is_numeric($priorScore) && $skill['score'] > $priorScore) {
                    $entry = $skill + ['before_score' => $priorScore, 'before_stars' => $priorScore / 20];
                    $improved[] = $entry;
                    $changes[$skill['key']] = ['kind' => 'improved', 'before_stars' => $priorScore / 20];
                }
            }
            $estimated = $before->contains(fn ($skill) => str_contains(mb_strtolower($skill['evidence'] ?? ''), 'estimasi retrospektif') || str_contains(mb_strtolower($skill['evidence'] ?? ''), 'simulasi perkembangan historis') || str_contains(mb_strtolower($skill['evidence'] ?? ''), 'simulasi riwayat'));
        }

        return ['has_baseline' => $hasBaseline, 'new' => $new, 'improved' => $improved,
            'changes' => $changes, 'baseline_estimated' => $estimated];
    }
}
