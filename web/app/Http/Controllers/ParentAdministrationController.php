<?php

namespace App\Http\Controllers;

use App\Models\LearningPlan;
use App\Models\StudentInvoice;
use App\Models\StudentReport;
use Illuminate\Http\Request;

class ParentAdministrationController extends Controller
{
    public function plans(Request $request)
    {
        $start = now(config('app.timezone'))->startOfMonth();
        $end = $start->copy()->addMonthsNoOverflow(3);
        $sessions = $request->user()->backend_student_id
            ? \App\Models\BackendSession::with('linkedMaterials')
                ->where('student_id', $request->user()->backend_student_id)
                ->whereDate('tanggal', '>=', $start->toDateString())
                ->whereDate('tanggal', '<', $end->toDateString())
                ->orderBy('tanggal')->orderBy('id')->get()
            : collect();
        $months = collect(range(0, 2))->map(function ($offset) use ($start, $sessions) {
            $date = $start->copy()->addMonthsNoOverflow($offset);
            return [
                'key' => $date->format('Y-m'),
                'label' => $date->locale('id')->translatedFormat('F Y'),
                'current' => $offset === 0,
                'sessions' => $sessions->filter(fn ($session) => substr($session->tanggal, 0, 7) === $date->format('Y-m'))->values(),
            ];
        });
        return response()->view('parent.plan', ['student' => $request->user(), 'months' => $months])
            ->header('Cache-Control', 'private, no-store');
    }

    public function plan(Request $request, LearningPlan $plan)
    {
        $this->own($request, $plan);
        abort_unless($plan->status === 'active', 404);
        return view('parent.plan-view', ['student' => $request->user(), 'plan' => $plan]);
    }

    public function planPdf(Request $request, LearningPlan $plan)
    {
        $this->own($request, $plan);
        abort_unless($plan->status === 'active', 404);
        $student = $request->user();
        $lines = [
            'Student: '.$student->name,
            'Course: '.($plan->course?->title ?? 'Personal coaching'),
            'Level: '.$plan->current_level.' to '.$plan->target_level,
            'Goal: '.grovehill_student_text($plan->primary_goal), '', 'Focus skills:',
            ...collect($plan->focus_skills)->map(fn ($skill) => '- '.$skill)->all(),
            '', 'Weekly routine:',
            ...collect($plan->weekly_routine)->map(fn ($routine, $day) => $day.': '.grovehill_student_text($routine))->all(),
            '', 'Teacher note: '.grovehill_student_text($plan->teacher_note),
            'Review date: '.($plan->review_on?->format('d M Y') ?? '-'),
        ];
        return grovehill_pdf_download('learning-plan-'.$student->id.'-'.$plan->id.'.pdf', 'Grovehill Learning Plan', $lines);
    }

    public function billing(Request $request)
    {
        $student=$request->user();
        \App\Support\PackageBilling::refreshFor($student);
        if ($request->filled('package')) {
            $package=\App\Support\PackageBilling::packageFor($student,(int)$request->query('package'));
            $usage=\Illuminate\Support\Facades\DB::table('report_card_app_billingusage as bu')
                ->join('report_card_app_lessonsession as ls','ls.id','=','bu.session_id')
                ->where('bu.package_id',$package->package_id)->where('bu.current_row',1)
                ->orderBy('bu.session_date')->orderBy('bu.session_id')
                ->get(['bu.*','ls.topik']);
            return response()->view('parent.package-show',compact('student','package','usage'))->header('Cache-Control','private, no-store');
        }
        $rows=\App\Support\PackageBilling::rowsFor($student);
        $perPage=8;$page=max(1,min((int)$request->query('page',1),max(1,(int)ceil($rows->count()/$perPage))));
        $billingRows=new \Illuminate\Pagination\LengthAwarePaginator($rows->forPage($page,$perPage)->values(),$rows->count(),$perPage,$page,['path'=>route('parent.billing'),'query'=>$request->except('page','package')]);
        return response()->view('parent.billing',compact('student','billingRows'))->header('Cache-Control','private, no-store');
    }

    public function invoice(Request $request, StudentInvoice $invoice)
    {
        $this->own($request, $invoice);
        $backendPayment = grovehill_backend_payment($invoice);
        abort_unless($backendPayment, 404);
        return view('parent.billing-show', [
            'student' => $request->user(), 'invoice' => $invoice, 'backendPayment' => $backendPayment,
            'backendReceiptUrl' => grovehill_backend_receipt_url($backendPayment),
        ]);
    }

    public function invoicePdf(Request $request, StudentInvoice $invoice)
    {
        $this->own($request, $invoice);
        return grovehill_billing_pdf_download($invoice, $request->user(), 'invoice');
    }

    public function receiptPdf(Request $request, StudentInvoice $invoice)
    {
        $this->own($request, $invoice);
        abort_unless($invoice->paid_amount > 0, 404);
        return grovehill_billing_pdf_download($invoice, $request->user(), 'receipt');
    }

    public function reports(Request $request)
    {
        $history = collect(\App\Support\MonthlyLearningHistory::forStudent($request->user()))
            ->sortByDesc('period')->values();
        $perPage = 8;
        $page = min(max(1, (int) $request->query('page', 1)), max(1, (int) ceil($history->count() / $perPage)));
        $monthlyReports = new \Illuminate\Pagination\LengthAwarePaginator(
            $history->forPage($page, $perPage)->values(), $history->count(), $perPage, $page,
            ['path'=>route('parent.reports'), 'query'=>$request->except('page')]
        );
        return response()->view('parent.reports', ['student'=>$request->user(), 'monthlyReports'=>$monthlyReports])
            ->header('Cache-Control', 'private, no-store');
    }

    public function report(Request $request, StudentReport $report)
    {
        $this->own($request, $report);
        abort_unless($report->status === 'published' && $report->published_on && $report->published_on->lte(today()), 404);
        return view('parent.report-view', ['student' => $request->user(), 'report' => $report]);
    }

    private function own(Request $request, $record): void
    {
        abort_unless((int) $record->user_id === (int) $request->user()->id, 403);
    }
}
