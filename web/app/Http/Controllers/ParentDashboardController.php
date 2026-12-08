<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\LearningPlan;
use App\Models\StudentReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ParentDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $student = $request->user();
        if (! $student) {
            return redirect()->route('login', ['mode' => 'parent']);
        }
        if (grovehill_is_staff()) {
            return redirect()->route('admin');
        }
        $request->session()->put('portal_mode', 'parent');
        // Do not restore this shared identity into student mode via a remember cookie.
        \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::forget(\Illuminate\Support\Facades\Auth::guard()->getRecallerName()));

        $recaps = app(\App\Support\MonthlyParentRecap::class);
        $currentMonth = $recaps->now()->startOfMonth();
        $requestedMonth = $request->query('month', $currentMonth->subMonth()->format('Y-m'));
        validator(['month'=>$requestedMonth], ['month'=>['required','string','regex:/^20\d{2}-(0[1-9]|1[0-2])$/']])->validate();
        $recapPeriod = CarbonImmutable::parse($requestedMonth.'-01', \App\Support\MonthlyParentRecap::TIMEZONE);
        abort_unless($recapPeriod->lessThan($currentMonth), 422, 'Rekap tersedia setelah bulan selesai.');
        // Keep this month's observations before mutable live profiles advance.
        $recaps->capture($student, $currentMonth);
        $monthlyStory = $recaps->viewData($recaps->capture($student, $recapPeriod), $recaps->capture($student, $recapPeriod->subMonth()));
        $recapLabel = $recapPeriod->locale('id')->translatedFormat('F Y');
        $recapOptions = $recaps->options($student);

        // Every record is scoped to the authenticated child's identity.
        $profile = DB::table('student_learning_profiles')->where('user_id', $student->id)->first();
        $records = DB::table('student_skill_progress')->where('user_id', $student->id)->get()->keyBy('skill_key');
        $reports = StudentReport::where('user_id', $student->id)
            ->where('status', 'published')->whereDate('published_on', '<=', today())
            ->orderByDesc('published_on')->orderByDesc('id')->get();
        $latestReport = $reports->first();
        $plan = LearningPlan::where('user_id', $student->id)->where('status', 'active')->latest()->first();
        $backendStudent = null;
        $sessions = collect();
        $attendance = collect();
        $completedCount = null;
        $firstSessionDate = null;
        $nextSession = null;
        if ($student->backend_student_id && Schema::hasTable('report_card_app_student')) {
            $backendStudent = DB::table('report_card_app_student')->where('id', $student->backend_student_id)->first();
        }
        if ($student->backend_student_id && Schema::hasTable('report_card_app_lessonsession')) {
            $query = DB::table('report_card_app_lessonsession')->where('student_id', $student->backend_student_id);
            // Read actual status. The LMS compatibility view infers completion from dates.
            $completed = (clone $query)->where('status', 'completed')->whereDate('tanggal', '<=', today());
            $completedCount = (clone $completed)->count();
            $firstSessionDate = (clone $completed)->min('tanggal');
            $sessions = (clone $completed)->orderByDesc('tanggal')->orderByDesc('id')->limit(6)
                ->get(['tanggal', 'topik', 'progress', 'durasi']);
            $nextSession = (clone $query)->where('status', 'scheduled')->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')->first(['tanggal', 'topik', 'durasi', 'mode']);
        }
        if ($student->backend_student_id && Schema::hasTable('report_card_app_classattendance')) {
            $attendance = DB::table('report_card_app_classattendance')->where('student_id', $student->backend_student_id)
                ->whereDate('attendance_date', '<=', today())->orderByDesc('attendance_date')->limit(8)->get();
        }

        $cefr = null;
        $cefrSource = null;
        foreach ([
            [$profile->cefr_level ?? null, 'Penilaian instruktur'],
            [$latestReport?->cefr_level, 'Laporan perkembangan terbaru'],
            [$backendStudent->cefr_level ?? null, 'Level pada profil siswa'],
        ] as [$value, $source]) {
            $value = strtoupper(trim((string) $value));
            if (in_array($value, ['PRE-A1', 'A1', 'A2', 'B1', 'B2', 'C1', 'C2'], true)) {
                $cefr = $value;
                $cefrSource = $source;
                break;
            }
        }
        // users.english_level is intentionally omitted: sync defaults empty levels to A1.
        $start = $profile->learning_started_on ?? null;
        $startSource = 'Tanggal mulai belajar';
        if (! $start) {
            $start = Enrollment::where('user_id', $student->id)->whereDate('started_on', '<=', today())->min('started_on');
            $startSource = 'Tanggal mulai program';
        }
        if (! $start) {
            $start = $firstSessionDate;
            $startSource = 'Sejak catatan sesi selesai pertama';
        }
        $startedOn = $this->date($start);
        if ($startedOn?->isFuture()) {
            $startedOn = null;
        }
        $duration = null;
        if ($startedOn) {
            $diff = $startedOn->diff(CarbonImmutable::today());
            $duration = $diff->y ? $diff->y.' tahun '.$diff->m.' bulan' : ($diff->m ? $diff->m.' bulan '.$diff->d.' hari' : $diff->d.' hari');
        }
        $scores = $latestReport?->score_summary ?? [];
        $skills = collect([
            'listening' => ['Listening', 'Memahami percakapan dan informasi lisan'],
            'speaking' => ['Speaking', 'Menyampaikan ide dalam bahasa Inggris'],
            'reading' => ['Reading', 'Memahami bacaan dan menemukan informasi'],
            'writing' => ['Writing', 'Menyusun kalimat dan tulisan yang jelas'],
            'grammar' => ['Grammar', 'Menggunakan struktur bahasa dengan tepat'],
            'vocabulary' => ['Vocabulary', 'Memilih dan menggunakan kosakata'],
        ])->map(function ($labels, $key) use ($records, $scores) {
            $record = $records->get($key);
            $percentage = $record->percentage ?? null;
            $percentage = is_numeric($percentage) && $percentage >= 0 && $percentage <= 100 ? (float) $percentage : null;
            return [
                'key' => $key, 'label' => $labels[0], 'description' => $labels[1],
                'percentage' => $percentage,
                'grade' => is_array($scores) ? ($scores[$key] ?? $scores[$labels[0]] ?? null) : null,
                'status' => ['mastered' => 'Dikuasai', 'developing' => 'Sedang dikembangkan'][$record->status ?? ''] ?? 'Belum dinilai',
                'date' => $this->date($record->assessed_on ?? null), 'note' => $record->note ?? null,
            ];
        });
        $canDo = collect($latestReport?->can_do ?? [])->map(function ($item) {
            return [
                'text' => is_array($item) ? ($item['desc'] ?? $item['description'] ?? '') : (is_string($item) ? $item : ''),
                'achieved' => is_array($item) && ($item['status'] ?? '') === 'ok',
                'note' => is_array($item) ? ($item['notes'] ?? null) : null,
            ];
        })->filter(fn ($item) => filled($item['text']));
        $contact = grovehill_student_instructor_contact($student);
        $contact['url'] = 'https://wa.me/'.$contact['number'].'?text='.rawurlencode(
            'Halo '.$contact['name'].', saya orang tua/wali dari '.$student->name.'. Saya ingin membahas perkembangan belajarnya.'
        );

        $learningHistory = \App\Support\MonthlyLearningHistory::forStudent($student);

        return response()->view('parent.dashboard', compact(
            'student', 'profile', 'reports', 'latestReport', 'plan', 'sessions', 'attendance',
            'completedCount', 'nextSession', 'cefr', 'cefrSource', 'startedOn', 'startSource',
            'duration', 'skills', 'canDo', 'contact', 'recapPeriod', 'recapLabel', 'recapOptions', 'monthlyStory', 'learningHistory'
        ))->header('Cache-Control', 'private, no-store, max-age=0')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function date($value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }
        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
