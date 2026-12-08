<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class WrappedProgressChart
{
    public static function build(array $history, CarbonImmutable $period): array
    {
        $byMonth = collect($history)->keyBy('period');
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = $period->subMonths($i);
            $row = $byMonth->get($month->format('Y-m'), []);
            $months[] = ['period'=>$month->format('Y-m'), 'label'=>['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][$month->month-1], 'row'=>$row];
        }
        $definitions = [
            ['key'=>'monthly_achieved', 'label'=>'Skill tercapai', 'color'=>'#388551', 'decimals'=>0],
            ['key'=>'vocabulary', 'label'=>'Kosakata', 'color'=>'#299dc9', 'decimals'=>0],
            ['key'=>'rating', 'label'=>'Rating', 'color'=>'#c2982d', 'decimals'=>2],
        ];
        $series = [];
        $hasTrend = false;
        foreach ($definitions as $definition) {
            $values = array_map(function ($month) use ($definition) {
                $value = $month['row'][$definition['key']] ?? null;
                if (!is_numeric($value) || $value < 0 || ($definition['key']==='rating' && $value > 5)) return null;
                return (float)$value;
            }, $months);
            $known = array_filter($values, fn($v)=>$v !== null);
            $hasTrend = $hasTrend || count($known) >= 2;
            $scale = $definition['key']==='rating' ? 5 : max([1, ...array_values($known)]);
            $path = '';
            $points = [];
            $continuous = false;
            foreach ($values as $i=>$value) {
                if ($value === null) { $continuous = false; continue; }
                $x = 20 + $i*(280/11);
                $y = round(160 - $value/$scale*130, 2);
                $path .= ($continuous ? ' L' : ' M').$x.','.$y;
                $points[] = ['x'=>$x, 'y'=>$y, 'value'=>$value, 'label'=>$months[$i]['label']];
                $continuous = true;
            }
            $latest = $values[11];
            $series[] = $definition + ['path'=>trim($path), 'points'=>$points, 'value'=>$latest,
                'display'=>$latest === null ? '—' : number_format($latest, $definition['decimals'], ',', '.')];
        }
        return ['months'=>$months, 'series'=>$series, 'has_trend'=>$hasTrend,
            'simulated'=>collect($months)->contains(fn($m)=>(bool)($m['row']['simulated'] ?? false))];
    }
}
