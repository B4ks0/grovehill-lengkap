<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireParentArea
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && grovehill_is_staff()) {
            return redirect()->route('admin');
        }
        if (! $request->user() || $request->session()->get('portal_mode') !== 'parent') {
            if ($request->expectsJson()) {
                abort(403, 'Silakan masuk sebagai orang tua / wali.');
            }
            return redirect()->route('login', ['mode' => 'parent']);
        }
        return $next($request)->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
