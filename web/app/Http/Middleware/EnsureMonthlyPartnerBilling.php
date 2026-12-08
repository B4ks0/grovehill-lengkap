<?php
namespace App\Http\Middleware;

use App\Support\MonthlyPartnerBilling;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class EnsureMonthlyPartnerBilling
{
    public function handle(Request $request, Closure $next)
    {
        try {
            MonthlyPartnerBilling::ensureCurrentMonth();
        } catch (\Throwable $error) {
            // The billing command still reports failures and retries. A temporary
            // billing connection issue must not take the public website offline.
            Log::warning('Calendar partner invoice refresh failed.', ['exception'=>get_class($error)]);
        }
        return $next($request);
    }
}
