<?php

namespace App\Http\Middleware;

use App\Support\MonthlyParentRecap;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ArchiveMonthlyRecaps
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        // Shared hosting may not run schedule:run. Archive after the response
        // on the first authenticated visit each local day, guarded by a lock.
        if (! app()->runningUnitTests() && $request->user() && $request->isMethodSafe() && $response->getStatusCode() < 400) {
            try {
                $day = app(MonthlyParentRecap::class)->now()->toDateString();
                if (Cache::get('gh_monthly_recaps_archived_day') !== $day) {
                    $lock = Cache::lock('gh_monthly_recaps_archive', 300);
                    if ($lock->get()) {
                        app()->terminating(function () use ($day, $lock) {
                            try {
                                app(MonthlyParentRecap::class)->archiveAll();
                                Cache::put('gh_monthly_recaps_archived_day', $day, 172800);
                            } catch (\Throwable $error) {
                                report($error);
                            } finally {
                                $lock->release();
                            }
                        });
                    }
                }
            } catch (\Throwable $error) {
                report($error);
            }
        }
        return $response;
    }
}
