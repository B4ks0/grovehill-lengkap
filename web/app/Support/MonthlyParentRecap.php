<?php

namespace App\Support;

use App\Models\Enrollment;
use App\Models\StudentReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonthlyParentRecap
{
    public const TIMEZONE = 'Asia/Makassar';

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public function reportMonth($value): ?int
    {
        $value = strtolower(trim((string) $value));
        if (ctype_digit($value) && (int) $value >= 1 && (int) $value <= 12) return (int) $value;
        return ['januari'=>1,'january'=>1,'februari'=>2,'february'=>2,'maret'=>3,'march'=>3,
            'april'=>4,'mei'=>5,'may'=>5,'juni'=>6,'june'=>6,'juli'=>7,'july'=>7,'agustus'=>8,'august'=>8,
            'september'=>9,'oktober'=>10,'october'=>10,'november'=>11,'desember'=>12,'december'=>12][$value] ?? null;
    }

    private function inPeriod($date, CarbonImmutable $month): bool
    {
        if (! $date) return false;
        try {
            return $this->recordedDate($date)->format('Y-m') === $month->format('Y-m');
        } catch (\Throwable) {
            return false;
        }
    }

    private function recordedDate($date): CarbonImmutable
    {
        return strlen((string) $date) > 10
            ? CarbonImmutable::parse($date, config('app.timezone'))->setTimezone(self::TIMEZONE)
            : CarbonImmutable::parse($date, self::TIMEZONE);
    }

    /** Retain monthly observations even after the live profile advances to a new month. */
    public function capture(User $student, CarbonImmutable $month): array
    {
        $month = CarbonImmutable::parse($month->format('Y-m').'-01', self::TIMEZONE);
        if ($month->greaterThan($this->now()->startOfMonth())) {
            throw new \InvalidArgumentException('Cannot capture a future month.');
        }
        return DB::transaction(function () use ($student, $month) {
            $key = ['user_id'=>$student->id, 'period_start'=>$month->toDateString()];
            DB::table('student_monthly_recaps')->insertOrIgnore($key + ['data'=>'{}','created_at'=>now(),'updated_at'=>now()]);
            $row = DB::table('student_monthly_recaps')->where($key)->lockForUpdate()->first();
            $previous = json_decode($row->data, true) ?: [];
            $data = $this->refresh($student, $month, $previous);
            DB::table('student_monthly_recaps')->where($key)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'updated_at'=>now()]);
            return $data;
        });
    }

    /** Rebuild derived values from current database sources without writing a snapshot. */
    public function refresh(User $student, CarbonImmutable $month, array $previous): array
    {
        $month = CarbonImmutable::parse($month->format('Y-m').'-01', self::TIMEZONE);
        if ($month->greaterThan($this->now()->startOfMonth())) {
            throw new \InvalidArgumentException('Cannot read a future reporting month.');
        }
        $metrics = $previous['metrics'] ?? [];
        $manualFields = (array) ($metrics['manual_fields'] ?? []);
        $profile = DB::table('student_learning_profiles')->where('user_id', $student->id)->first();
        // An explicit assessment date wins. Undated values belong only to the
        // month in which they were recorded, never to an earlier reporting month.
        if ($profile && !in_array('vocabulary_estimate', $manualFields, true) && $this->inPeriod($profile->vocabulary_assessed_on ?: $profile->updated_at, $month)) {
            $metrics['vocabulary_estimate'] = $profile->vocabulary_estimate;
            $metrics['vocabulary_is_lower_bound'] = (bool) $profile->vocabulary_is_lower_bound;
            $metrics['vocabulary_date'] = $profile->vocabulary_assessed_on ?: $this->recordedDate($profile->updated_at)->toDateString();
        }
        if ($profile && !in_array('cefr_level', $manualFields, true) && $profile->assessed_on && $this->inPeriod($profile->assessed_on, $month)) {
            $metrics['cefr_level'] = $profile->cefr_level;
            $metrics['cefr_date'] = $profile->assessed_on;
        }
        $observations = $previous['observations'] ?? [];
        foreach (DB::table('student_skill_progress')->where('user_id', $student->id)->get() as $skill) {
            if ($this->inPeriod($skill->assessed_on ?: $skill->updated_at, $month)) {
                $observations[$skill->skill_key] = [
                    'percentage'=>is_numeric($skill->percentage) && $skill->percentage >= 0 && $skill->percentage <= 100 ? (float) $skill->percentage : null,
                    'status'=>['mastered'=>'Dikuasai','developing'=>'Sedang dikembangkan'][$skill->status ?? ''] ?? 'Belum dinilai',
                    'date'=>$skill->assessed_on ?: $this->recordedDate($skill->updated_at)->toDateString(), 'note'=>$skill->note,
                ];
            }
        }
        // The report period, not its publication month, identifies the recap.
        $report = StudentReport::where('user_id', $student->id)->where('status','published')
            ->where('period_year',$month->year)->whereDate('published_on','<=',$this->now()->toDateString())
            ->orderByDesc('published_on')->orderByDesc('id')->get()
            ->first(fn($report)=>$this->reportMonth($report->period_month) === $month->month);
        $reportData = $report ? [
            'id'=>$report->id,'title'=>$report->title,'published_on'=>$report->published_on->toDateString(),
            'cefr_level'=>$report->cefr_level,'score_summary'=>$report->score_summary ?? [],
            'can_do'=>$report->can_do ?? [],'instructor_note'=>$report->instructor_note,'recommendation'=>$report->recommendation,
        ] : null;
        $end = $month->endOfMonth()->min($this->now())->toDateString();
        $sessions = collect();
        $completedCount = null;
        $firstSession = null;
        if ($student->backend_student_id && Schema::hasTable('report_card_app_lessonsession')) {
            $all = DB::table('report_card_app_lessonsession')->where('student_id',$student->backend_student_id)->where('status','completed');
            $firstSession = (clone $all)->whereDate('tanggal','<=',$end)->min('tanggal');
            $monthly = (clone $all)->whereBetween('tanggal',[$month->toDateString(),$end]);
            $completedCount = (clone $monthly)->count();
            $sessions = (clone $monthly)->orderByDesc('tanggal')->orderByDesc('id')->limit(6)->get(['tanggal','topik','progress','durasi']);
        }
        $start = $profile->learning_started_on ?? null;
        $startSource = 'Tanggal mulai belajar';
        if (! $start) {
            $start = Enrollment::where('user_id',$student->id)->whereDate('started_on','<=',$end)->min('started_on');
            $startSource = 'Tanggal mulai program';
        }
        if (! $start) { $start = $firstSession; $startSource = 'Sejak catatan sesi selesai pertama'; }
        $duration = null;
        if ($start && $start <= $end) {
            $diff = CarbonImmutable::parse($start)->diff(CarbonImmutable::parse($end));
            $duration = $diff->y ? $diff->y.' tahun '.$diff->m.' bulan' : ($diff->m ? $diff->m.' bulan '.$diff->d.' hari' : $diff->d.' hari');
        } else { $start = null; }
        $data = ['metrics'=>$metrics,'observations'=>$observations,'report'=>$reportData,
            'completedCount'=>$completedCount,'sessions'=>$sessions->toArray(),
            'startedOn'=>$start,'startSource'=>$startSource,'duration'=>$duration,
            'monthlyBloom'=>$student->backend_student_id && Schema::hasTable('bloom_session_skills')
                ? MonthlyBloomProgress::forStudent($student, $month)
                : ($previous['monthlyBloom'] ?? MonthlyBloomProgress::forStudent($student, $month))];
        return $data;
    }

    public function viewData(array $data, ?array $previous = null): array
    {
        $report = isset($data['report']) ? (object) $data['report'] : null;
        if ($report) $report->published_on = CarbonImmutable::parse($report->published_on)->locale('id');
        $metrics = $data['metrics'] ?? [];
        $priorMetrics = $previous['metrics'] ?? [];
        $vocabularyChange = isset($metrics['vocabulary_estimate'], $priorMetrics['vocabulary_estimate'])
            && !($metrics['vocabulary_is_lower_bound'] ?? false) && !($priorMetrics['vocabulary_is_lower_bound'] ?? false)
            ? (int) $metrics['vocabulary_estimate'] - (int) $priorMetrics['vocabulary_estimate'] : null;
        $skills = collect(['listening','speaking','reading','writing','grammar','vocabulary'])->map(function ($key) use ($data, $report) {
            $record = $data['observations'][$key] ?? [];
            $grade = $report?->score_summary[$key] ?? $report?->score_summary[ucfirst($key)] ?? null;
            return ['label'=>ucfirst($key),'percentage'=>$record['percentage'] ?? null,
                'status'=>$record['status'] ?? 'Belum dinilai','grade'=>is_scalar($grade) ? $grade : null];
        });
        $canDo = collect($report?->can_do ?? [])->map(fn($item)=>[
            'key'=>is_array($item) ? ($item['skill'] ?? null) : null,
            'text'=>is_array($item) ? ($item['desc'] ?? $item['description'] ?? '') : (is_string($item)?$item:''),
            'achieved'=>is_array($item) && ($item['status'] ?? '') === 'ok',
            'percentage'=>null, 'developing'=>is_array($item) && in_array($item['status'] ?? '', ['progress','developing','partial'], true),
            'detail'=>is_array($item) ? ($item['note'] ?? $item['detail'] ?? null) : null,
            'assessment_basis'=>is_array($item) ? ($item['assessment_basis'] ?? null) : null,
        ])->filter(fn($item)=>filled($item['text']));
        // Standalone instructor notes are also valid skill descriptions; scores alone are not.
        $canDo = $canDo->concat(collect($data['observations'] ?? [])->filter(fn($record)=>filled($record['note'] ?? null))
            ->map(fn($record, $skillKey)=>['key'=>$skillKey, 'text'=>$record['note'], 'achieved'=>($record['status'] ?? '') === 'Dikuasai', 'percentage'=>$record['percentage'] ?? null, 'segments'=>$record['segments'] ?? null, 'developing'=>($record['status'] ?? '') === 'Sedang dikembangkan', 'detail'=>$record['detail'] ?? null, 'assessment_basis'=>$record['assessment_basis'] ?? null]))
            ->unique('text')->values();
        $cefr = strtoupper(trim((string) ($metrics['cefr_level'] ?? $report?->cefr_level)));
        if (! in_array($cefr,['PRE-A1','A1','A2','B1','B2','C1','C2'],true)) $cefr = null;
        // Kemampuan yang sudah dikuasai bulan sebelumnya. Dipakai untuk memisahkan apa
        // yang BARU terbuka bulan ini dari apa yang memang sudah terbuka sejak dulu.
        $masteredBefore = collect($previous['observations'] ?? [])
            ->filter(fn($record)=>($record['status'] ?? '') === 'Dikuasai')->keys()->all();
        return ['profile'=>(object)$metrics,'latestReport'=>$report,'plan'=>null,'skills'=>$skills,'canDo'=>$canDo,'vocabularyChange'=>$vocabularyChange,
            'masteredBefore'=>$masteredBefore,'cefrBefore'=>$priorMetrics['cefr_level'] ?? null,
            'cefr'=>$cefr,'cefrSource'=>isset($metrics['cefr_level'])?'Penilaian instruktur pada bulan ini':'Laporan untuk bulan ini',
            'completedCount'=>$data['completedCount'],'sessions'=>collect($data['sessions'])->map(fn($row)=>(object)$row),
            'startedOn'=> $data['startedOn'] ? CarbonImmutable::parse($data['startedOn'])->locale('id') : null,
            'startSource'=>$data['startSource'],'duration'=>$data['duration'],
            'previousVocabulary'=>isset($vocabularyChange) ? (int) $priorMetrics['vocabulary_estimate'] : null,
            'bloomComparison'=>MonthlyBloomComparison::between($data['monthlyBloom'] ?? [], $previous['monthlyBloom'] ?? []),
            'monthlyBloom'=>$data['monthlyBloom'] ?? ['skills'=>[], 'target_count'=>0, 'rated_count'=>0, 'achieved_count'=>0, 'average'=>null, 'session_count'=>0, 'material_count'=>0]];
    }

    public function archiveAll(): int
    {
        $month = $this->now()->startOfMonth();
        $count = 0;
        User::where('role', 'student')->chunkById(100, function ($students) use ($month, &$count) {
            foreach ($students as $student) {
                $this->capture($student, $month);
                $this->capture($student, $month->subMonth());
                $count++;
            }
        });
        return $count;
    }

    public function options(User $student): array
    {
        $latest = $this->now()->startOfMonth()->subMonth();
        $months = [];
        for ($i=0;$i<12;$i++) $months[] = $latest->subMonths($i)->format('Y-m');
        foreach (DB::table('student_monthly_recaps')->where('user_id',$student->id)->pluck('period_start') as $date) $months[] = substr($date,0,7);
        foreach (StudentReport::where('user_id',$student->id)->where('status','published')->get(['period_month','period_year']) as $report) {
            if ($month=$this->reportMonth($report->period_month)) $months[] = sprintf('%04d-%02d',$report->period_year,$month);
        }
        $months = array_unique(array_filter($months,fn($month)=>$month <= $latest->format('Y-m')));
        rsort($months);
        return collect($months)->mapWithKeys(fn($month)=>[$month=>CarbonImmutable::parse($month.'-01')->locale('id')->translatedFormat('F Y')])->all();
    }
}
