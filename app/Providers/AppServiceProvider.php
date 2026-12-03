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
        View::composer('partials.sidebar', function ($view) {
            $view->with(
                'unreadChats',
                Auth::check() ? app(InboxService::class)->unreadTotal(Auth::user()) : 0
            );
        });
    }
}
