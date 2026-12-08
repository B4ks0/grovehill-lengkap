<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictParentPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        // Old child-portal URLs must never expose family administration.
        $familyRoutes = [
            'portal.plan' => 'parent.plan', 'portal.plan.view' => 'parent.plan.view', 'portal.plan.pdf' => 'parent.plan.pdf',
            'portal.billing' => 'parent.billing', 'portal.billing.show' => 'parent.billing.show',
            'portal.billing.invoice.pdf' => 'parent.billing.invoice.pdf', 'portal.billing.receipt.pdf' => 'parent.billing.receipt.pdf',
            'portal.reports' => 'parent.reports', 'portal.reports.view' => 'parent.reports.view',
            'portal.reports.preview' => 'parent.reports.view', 'portal.reports.pdf' => 'parent.reports.pdf',
        ];
        $familyRoute = $familyRoutes[$request->route()?->getName() ?? ''] ?? null;
        if ($familyRoute && ! grovehill_is_staff()) {
            if (! $request->user() || $request->session()->get('portal_mode') !== 'parent') {
                if ($request->expectsJson()) {
                    abort(403, 'Silakan masuk sebagai orang tua / wali.');
                }
                return redirect()->route('login', ['mode' => 'parent']);
            }
            return redirect()->route($familyRoute, array_merge($request->query(), $request->route()->parameters()));
        }

        if ($request->user() && ! grovehill_is_staff() && $request->session()->get('portal_mode') === 'parent') {
            $studentRoute = $request->routeIs('portal', 'portal.*', 'admin', 'admin.*') || $request->is('portal', 'portal/*', 'admin', 'admin/*', 'login', 'submissions');
            if ($studentRoute || (! $request->isMethodSafe() && ! $request->routeIs('logout'))) {
                if (! $request->isMethodSafe() || $request->expectsJson()) {
                    abort(403, 'Mode orang tua hanya dapat mengakses dashboard dan laporan anak.');
                }
                return redirect()->route('parent.dashboard');
            }
        }

        return $next($request);
    }
}
