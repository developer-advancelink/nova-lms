<?php

namespace App\Http\Middleware;

use App\Services\AdminDirectory;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Guards the admin screens that manage a department's content.
 *
 * Open to the admins who run a department — one of them or all of them — and
 * closed to the system admin, who appoints those admins and reads the totals
 * but runs no department themselves. Course::scopeVisibleTo() already returns
 * nothing for them, so without this they would meet an empty list and a create
 * form that could not produce anything valid: a worse answer than being told
 * the screen is not theirs.
 *
 * Note that a route naming a {course} is stopped a step earlier still. Laravel
 * substitutes bindings in the web group, before route middleware, so the 404
 * from resolveRouteBinding() wins — which is the better answer anyway, since
 * it says nothing about whether that module exists.
 */
class ManagesModulesMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        abort_unless(app(AdminDirectory::class)->managesModules($user), 403);

        return $next($request);
    }
}
