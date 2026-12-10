<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The caseload screens belong to the counsellor, not to every lecturer.
 *
 * A lecturer reads the profile of a student they teach, because they teach
 * them. A counsellor reads everybody's, plans for them and signs the plan
 * off -- a different job, and one the institution gives to one or two
 * people. 404 rather than 403, so a lecturer who guesses the URL learns
 * nothing about who else is on the system.
 */
class CounsellorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        abort_unless(Auth::user()->isCounsellor(), 404);

        return $next($request);
    }
}
