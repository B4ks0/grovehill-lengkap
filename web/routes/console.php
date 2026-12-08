<?php

use App\Support\BackendProgressSync;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('backend:sync-real-progress', function () {
    $result = BackendProgressSync::sync();

    $this->info('Backend progress sync complete.');
    $this->line('Source: '.$result['source']);
    $this->line('Students: '.$result['students']);
    $this->line('Reports: '.$result['reports']);
    $this->line('Lesson sessions: '.$result['sessions']);
    $this->line('Payments: '.$result['payments']);
    $this->line('Lesson plans: '.$result['plans']);
    $this->line('Materials: '.($result['materials'] ?? 0));
    $this->line('Assignments: '.($result['assignments'] ?? 0));
    $this->line('Staff accounts: '.$result['staff']);
})->purpose('Sync real student LMS records from the Django backend database');


Artisan::command('parent:archive-monthly', function () {
    $count = app(\App\Support\MonthlyParentRecap::class)->archiveAll();
    $this->info("Monthly recaps saved for {$count} students.");
})->purpose('Archive current-month observations and prepare the previous-month parent recap');

\Illuminate\Support\Facades\Schedule::command('parent:archive-monthly')
    ->dailyAt('00:10')->timezone(\App\Support\MonthlyParentRecap::TIMEZONE)->withoutOverlapping();

// Calendar partner invoices. Regular classes still use their eight-lesson package.
Artisan::command('billing:monthly-partners', function () {
    \App\Support\MonthlyPartnerBilling::issueDue();
    $this->info('Calendar partner invoices checked. Regular packages unchanged.');
})->purpose('Issue due month-start partner invoices without duplicating receipts');

\Illuminate\Support\Facades\Schedule::command('billing:monthly-partners')
    ->hourly()->timezone('Asia/Makassar')->withoutOverlapping(5);
