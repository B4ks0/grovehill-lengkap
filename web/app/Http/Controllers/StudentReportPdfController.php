<?php

namespace App\Http\Controllers;

use App\Models\StudentReport;
use Illuminate\Support\Facades\Auth;

class StudentReportPdfController extends Controller
{
    public function __invoke(StudentReport $report)
    {
        $student = Auth::user();

        abort_unless($student && $report->user_id === $student->id, 403);

        if (request()->routeIs('parent.reports.pdf')) {
            abort_unless($report->status === 'published' && $report->published_on && $report->published_on->lte(today()), 404);
        }

        $scoreLines = collect($report->score_summary)->map(fn ($score, $skill) => ucfirst((string) $skill).': '.$score)->all();
        $canDoLines = collect($report->can_do ?? [])->map(function ($item) {
            if (is_array($item)) {
                return '- '.($item['skill'] ?? 'Skill').': '.($item['desc'] ?? $item['description'] ?? '-').' ['.($item['status'] ?? 'noted').']';
            }

            return '- '.$item;
        })->all();

        $lines = [
            'Report number: '.$report->report_number,
            'Student: '.$student->name,
            'Course: '.($report->course?->title ?? 'Personal coaching'),
            'Period: '.$report->period_month.' '.$report->period_year,
            'Published on: '.$report->published_on->format('d M Y'),
            'CEFR: '.$report->cefr_level.' / Target: '.($report->target_level ?? $report->cefr_level),
            'Final grade: '.$report->final_grade,
            '',
            'Skill summary:',
            ...$scoreLines,
            '',
            'Can-do observations:',
            ...$canDoLines,
            '',
            'Instructor note: '.$report->instructor_note,
            'Recommendation: '.$report->recommendation,
        ];

        return grovehill_pdf_download('report-'.$report->report_number.'.pdf', 'Grovehill Progress Report', $lines);
    }
}
