<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Psychological profiling is not part of every build.
 *
 * It was written for the custodial deployment, where a counsellor plans
 * support around it. The same screens in a defence or enforcement build
 * would be an assessment of staff by their employer, which is a different
 * thing entirely and not one anybody has asked for — so the profile has to
 * say so before any of it is reachable.
 *
 * A 404 rather than a 403: where the feature is off, these routes do not
 * exist, and saying "forbidden" would advertise a screen that is not there.
 */
class ProfilingMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        abort_unless(config('tenant.features.profiling', false), 404);

        return $next($request);
    }
}
