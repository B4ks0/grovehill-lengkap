<?php
namespace App\Http\Controllers;

use App\Support\MonthlyParentRecap;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ParentWrappedPrintController extends Controller
{
    public function __invoke(Request $request)
    {
        $service = app(MonthlyParentRecap::class);
        $month = $request->query('month', $service->now()->startOfMonth()->subMonth()->format('Y-m'));
        validator(['month'=>$month], ['month'=>['required','string','regex:/^20\d{2}-(0[1-9]|1[0-2])$/']])->validate();
        $period = CarbonImmutable::parse($month.'-01', MonthlyParentRecap::TIMEZONE);
        abort_unless($period->lessThan($service->now()->startOfMonth()), 422, 'Rekap tersedia setelah bulan selesai.');
        $student = $request->user();
        $read = fn ($date) => json_decode(DB::table('student_monthly_recaps')
            ->where('user_id', $student->id)->where('period_start', $date->toDateString())->value('data') ?? 'null', true);
        $snapshot = $read($period);
        abort_unless(is_array($snapshot) && isset($snapshot['metrics']), 404, 'Rekap bulan ini belum tersedia.');
        $instructorFullName = null;
        if ($student->backend_student_id && Schema::hasTable('report_card_app_instructor') && Schema::hasTable('report_card_app_student')) {
            $instructorFullName = trim((string) DB::table('report_card_app_student as s')
                ->join('report_card_app_instructor as i', 'i.id', '=', 's.instructor_id')
                ->where('s.id', $student->backend_student_id)->value('i.nama_lengkap')) ?: null;
        }
        $snapshot = $service->refresh($student, $period, $snapshot);
        $previous = $read($period->subMonth());
        if (is_array($previous)) $previous = $service->refresh($student, $period->subMonth(), $previous);
        $data = $service->viewData($snapshot, $previous);
        $data += ['student'=>$student, 'recapPeriod'=>$period, 'recapLabel'=>$period->locale('id')->translatedFormat('F Y'),
            'snapshot'=>$snapshot, 'cetak'=>config('grovehill_info.cetak', []),
            'instructor'=>$instructorFullName];
        return response()->view('parent.wrapped-print', $data)
            ->header('Cache-Control', 'private, no-store, max-age=0')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
