<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The chat endpoints are role-neutral — participation in a conversation is the
 * access rule, not which area you came from — so they are mounted once rather
 * than duplicated under /inbox and /lecturer/inbox.
 *
 * This is what keeps admins out. The admin area deliberately has no chat
 * screen: an admin oversees both departments and is not a party to either
 * one's conversations. Without this, `auth` alone would let them post.
 */
class ChatMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        abort_unless($user->isStudent() || $user->isLecturer(), 403);

        return $next($request);
    }
}
