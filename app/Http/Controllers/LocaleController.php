<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switching language.
 *
 * POST rather than GET: this changes what every later page renders as, and a
 * link that does that can be followed by a prefetcher or a crawler without
 * anyone clicking it.
 *
 * Open to guests, because the sign-in screen is the first thing a visitor
 * sees and is the most likely place to want another language.
 */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $offered = array_keys(config('tenant.locales', []));

        $validated = $request->validate([
            // Rejected rather than ignored. A locale that is not on offer in
            // the posted form did not come from the switcher, and silently
            // accepting it would let any string reach App::setLocale().
            'locale' => ['required', 'string', 'in:'.implode(',', $offered)],
        ]);

        $request->session()->put('locale', $validated['locale']);

        // Back where they were, in the new language. The switcher sits in the
        // chrome of every screen, so there is always a sensible page to
        // return to.
        return back();
    }
}
