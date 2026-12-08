<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class MonthlyPartnerBilling
{
    /** No user-supplied dates/accounts; issue only configured calendar partner bills. */
    public static function issueDue(): void
    {
        DB::transaction(function () {
            DB::statement('CALL gh_refresh_calendar_partner_billing(?,?)', [null, now('Asia/Makassar')->toDateString()]);
        });
    }

    /** Month-keyed fallback: first website visit in a new month sees its invoice. */
    public static function ensureCurrentMonth(): void
    {
        $key='gh.calendar-partners.'.now('Asia/Makassar')->format('Y-m');
        if (Cache::has($key)) return;
        Cache::lock($key.'.lock',60)->get(function () use ($key) {
            if (Cache::has($key)) return;
            self::issueDue();
            Cache::put($key,true,now()->addMinutes(5));
        });
    }
}
