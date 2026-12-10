<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\User;
use App\Services\InboxService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        /*
         * Returning null (not false) is essential for everyone this does not
         * decide for: false denies outright and the policies never run.
         *
         * Admins used to get a blanket true here, from when there was a single
         * admin who crossed every department. Now that an admin belongs to one,
         * a blanket true would let the PE admin pass ->can('update', $sptCourse).
         * So when the ability is about a module, the admin's own department has
         * to agree; otherwise this falls through to CoursePolicy, which denies
         * anyone who is not the owning lecturer.
         */
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if (! $user->isAdmin()) {
                return null;
            }

            $subject = $arguments[0] ?? null;

            if ($subject instanceof Course) {
                return $user->administersDepartment($subject->department) ? true : null;
            }

            return true;
        });

        /*
         * The sidebar is drawn on every screen, so the number behind its Chats
         * badge cannot come from the inbox controller. A composer asks for it
         * where it is used, which is what keeps every other controller from
         * having to pass a variable it has no interest in.
         *
         * One count query per page for a signed-in person. The partial is only
         * included behind an Auth::check(), and the guard here is for the
         * render that happens while logging out.
         */
        // The instrument's own shape, for every screen that draws it: how
        // many statements there are and what the five responses say. Views
        // should not be counting the questionnaire themselves, and three
        // controllers passing the same three values is how they drift.
        View::composer([
            'pages.student.profiling.*',
            'pages.lecturer.profiling.*',
            'partials.profiling-invitation',
        ], function ($view) {
            $view->with([
                'total' => \App\Support\Profiling\Instrument::count(),
                'parts' => count(\App\Support\Profiling\Instrument::PARTS),
                'responses' => \App\Support\Profiling\Instrument::RESPONSES,
            ]);
        });

        // The bell is in the shared topbar, so every screen carries it and
        // no controller has to know it exists.
        View::composer('partials.notification-bell', function ($view) {
            $user = \Illuminate\Support\Facades\Auth::user();
            $alerts = app(\App\Services\AlertService::class);

            $view->with([
                'alerts' => $user ? $alerts->for($user) : collect(),
                'unseenAlerts' => $user ? $alerts->unseenCount($user) : 0,
            ]);
        });

        View::composer('partials.sidebar', function ($view) {
            $view->with(
                'unreadChats',
                Auth::check() ? app(InboxService::class)->unreadTotal(Auth::user()) : 0
            );
        });
    }
}
