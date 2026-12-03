<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language each request renders in.
 *
 * The choice lives in the session rather than on the user row on purpose:
 * the sign-in screen has to be switchable too, and at that point there is
 * nobody to hang a preference on. It also means a demonstrator can flip the
 * language in front of a room without writing to anyone's account.
 *
 * Anything the institution does not offer is ignored rather than rejected.
 * A stale session from a tenant that used to offer Malay should quietly fall
 * back to English, not throw.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $offered = array_keys(config('tenant.locales', []));
        $chosen = $request->session()->get('locale');

        if ($chosen && in_array($chosen, $offered, true)) {
            App::setLocale($chosen);
        }

        return $next($request);
    }
}
