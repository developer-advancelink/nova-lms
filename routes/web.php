<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CourseMaterialController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SubmissionFileController;
use App\Http\Controllers\Chat;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Lecturer;
use App\Http\Controllers\Student;
use App\Http\Controllers\Profiling;

/*
|--------------------------------------------------------------------------
| Language
|--------------------------------------------------------------------------
| Outside the auth group: the sign-in screen carries the switcher too, and
| a visitor who cannot read the form yet is exactly who needs it.
*/
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

/*
|--------------------------------------------------------------------------
| Alerts
|--------------------------------------------------------------------------
| Opening the bell marks what is in it as seen. A POST rather than a link,
| so nothing that prefetches a URL can decide on somebody's behalf that
| they have looked.
*/
Route::post('/alerts/seen', function (\Illuminate\Http\Request $request, \App\Services\AlertService $alerts) {
    $alerts->markSeen(\Illuminate\Support\Facades\Auth::user());

    // The bell calls this in the background while its panel is open, so
    // there is nothing to redirect to; a redirect would only be followed
    // and thrown away.
    return $request->expectsJson() ? response()->noContent() : back();
})->middleware('auth')->name('alerts.seen');

/*
|--------------------------------------------------------------------------
| Root redirect
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect('/login');
    }

    // homePath() covers every role. The previous two-way ternary sent admins
    // to /dashboard, which StudentMiddleware then bounced.
    return redirect(Auth::user()->homePath());
});

/*
|--------------------------------------------------------------------------
| Role-neutral landing route
|--------------------------------------------------------------------------
| Named 'dashboard' because six Breeze controllers call route('dashboard'),
| which previously threw RouteNotFoundException — no route had that name.
| Laravel's `guest` middleware also falls back to a route NAMED dashboard
| before matching one by URI, so this is what stops an authenticated admin
| ping-ponging between /login and /dashboard.
*/
Route::get('/home', fn () => redirect(Auth::user()->homePath()))
    ->middleware('auth')
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Course materials
|--------------------------------------------------------------------------
| Shared by students and lecturers, so it sits outside both role groups. The
| controller applies Course::visibleTo() itself, which is what keeps a material
| from another department out of reach.
*/
Route::get('/materials/{material}', [CourseMaterialController::class, 'show'])
    ->middleware('auth')
    ->name('materials.show');

/*
|--------------------------------------------------------------------------
| Handed-in work
|--------------------------------------------------------------------------
| Read by the student who wrote it and by the staff who mark it, so it sits
| outside both role groups. The controller does its own checking, because
| Course::visibleTo() would also let a classmate through.
*/
Route::get('/submission-files/{file}', [SubmissionFileController::class, 'show'])
    ->middleware('auth')
    ->name('submissions.file');

// Taking one back out. The student's own, and only while the work is still
// unmarked — the controller checks both.
Route::delete('/submission-files/{file}', [SubmissionFileController::class, 'destroy'])
    ->middleware('auth')
    ->name('submissions.file.destroy');

/*
|--------------------------------------------------------------------------
| Chat
|--------------------------------------------------------------------------
| Mounted once rather than per role: being a participant in a conversation is
| what grants access to it, and that is identical for a student and a lecturer.
| Reading the screen stays per-role below, because the sidebar and the people
| picker differ. The `chat` middleware is what keeps admins out.
*/
Route::middleware('chat')->prefix('chat')->name('chat.')->group(function () {

    Route::post('/conversations', [Chat\ConversationController::class, 'store'])
        ->name('conversations.store');

    // Pin, archive and delete act on the caller's own copy of the list.
    Route::post('/conversations/{conversation}/pin', [Chat\ConversationController::class, 'pin'])
        ->name('conversations.pin');

    Route::post('/conversations/{conversation}/archive', [Chat\ConversationController::class, 'archive'])
        ->name('conversations.archive');

    Route::delete('/conversations/{conversation}', [Chat\ConversationController::class, 'destroy'])
        ->name('conversations.destroy');

    // Leaving ends membership outright, unlike the three above.
    Route::post('/conversations/{conversation}/leave', [Chat\ConversationController::class, 'leave'])
        ->name('conversations.leave');

    Route::post('/conversations/{conversation}/messages', [Chat\MessageController::class, 'store'])
        ->name('messages.store');

    Route::get('/conversations/{conversation}/messages', [Chat\MessageController::class, 'poll'])
        ->name('messages.poll');

    Route::patch('/messages/{message}', [Chat\MessageController::class, 'update'])
        ->name('messages.update');

    Route::delete('/messages/{message}', [Chat\MessageController::class, 'destroy'])
        ->name('messages.destroy');

    Route::get('/attachments/{message}', [Chat\AttachmentController::class, 'show'])
        ->name('attachments.show');
});

/*
|--------------------------------------------------------------------------
| Student Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'student'])->group(function () {

    Route::get('/dashboard', Student\DashboardController::class)->name('student.dashboard');

    Route::get('/courses', [Student\CourseController::class, 'index']);
    Route::post('/courses/{id}/star', [Student\CourseController::class, 'star']);

    // {course} is resolved by Course::resolveRouteBinding(), so a module in
    // another department — or one in this department the student is not
    // enrolled in — 404s before the controller runs.
    Route::get('/courses/{course}', [Student\CourseController::class, 'show']);

    // scopeBindings(), so {assignment} is looked up through the module's own
    // assignments rather than globally: an id belonging to another module —
    // or another department — 404s rather than rendering somebody else's
    // brief under this course's heading.
    Route::get('/courses/{course}/assignments/{assignment}', [Student\AssignmentController::class, 'show'])
        ->scopeBindings()
        ->name('student.assignments.show');

    // Handing work in. Same two bindings, so the same 404s apply before the
    // controller is reached.
    Route::post('/courses/{course}/assignments/{assignment}/submission', [Student\SubmissionController::class, 'store'])
        ->scopeBindings()
        ->name('student.submissions.store');

    Route::get('/calendar', Student\CalendarController::class);

    Route::get('/inbox', Student\InboxController::class);

    Route::get('/help', HelpController::class);
});

/*
|--------------------------------------------------------------------------
| Psychological profiling
|--------------------------------------------------------------------------
| Only mounted where the institution's profile asks for it -- the custodial
| build does, the others do not, and `profiling` 404s the lot where it is
| off rather than advertising screens that are not there.
|
| Two audiences, deliberately separated. A student takes the questionnaire
| and reads their own result; a lecturer reads the counsellor's view of a
| student they actually teach. Neither route can reach the other's screen.
*/
Route::middleware(['auth', 'student', 'profiling'])
    ->prefix('profiling')
    ->name('profiling.')
    ->group(function () {

        Route::get('/', [Profiling\QuestionnaireController::class, 'intro'])->name('intro');

        Route::get('/part/{part}', [Profiling\QuestionnaireController::class, 'show'])
            ->whereNumber('part')
            ->name('part');

        Route::post('/part/{part}', [Profiling\QuestionnaireController::class, 'store'])
            ->whereNumber('part')
            ->name('part.store');

        // Saying no is a recorded answer, not an absence of one.
        Route::post('/not-now', [Profiling\QuestionnaireController::class, 'defer'])->name('defer');

        Route::get('/results', [Profiling\ResultsController::class, 'show'])->name('results');
    });

Route::middleware(['auth', 'lecturer', 'profiling'])
    ->prefix('lecturer/profiling')
    ->name('profiling.')
    ->group(function () {

        // 404s for a student this lecturer does not teach: see
        // ResultsController::review().
        Route::get('/{student}', [Profiling\ResultsController::class, 'review'])->name('review');

        // Recording what the person said about their own result. The
        // promise is on their page; this is the thing that keeps it.
        Route::post('/{student}/note', [Profiling\ResultsController::class, 'note'])->name('note');
    });

// The caseload. A counsellor plans for everybody, so these sit behind a gate
// of their own rather than beside the roster screens every lecturer sees.
Route::middleware(['auth', 'lecturer', 'profiling', 'counsellor'])
    ->prefix('lecturer/caseload')
    ->name('profiling.')
    ->group(function () {

        Route::get('/', [Profiling\CaseloadController::class, 'dashboard'])->name('caseload');
        Route::get('/plans', [Profiling\CaseloadController::class, 'plans'])->name('plans');
        Route::get('/programmes', [Profiling\CaseloadController::class, 'programmes'])->name('programmes');

        Route::get('/plans/{student}', [Profiling\CaseloadController::class, 'plan'])->name('plan');

        // Confirming the needs is what brings a plan into existence, and
        // revising them pulls any approval back with it.
        Route::post('/plans/{student}/draft', [Profiling\CaseloadController::class, 'draft'])->name('plan.draft');
        Route::post('/plans/{student}/approve', [Profiling\CaseloadController::class, 'approve'])->name('plan.approve');

        // Opening the next sitting is the counsellor's, so that answering
        // again stays an appointment rather than a form left lying open.
        Route::post('/reassess/{student}', [Profiling\CaseloadController::class, 'reassess'])->name('reassess');
    });

/*
|--------------------------------------------------------------------------
| Lecturer Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'lecturer'])->prefix('lecturer')->group(function () {

    Route::get('/dashboard', Lecturer\DashboardController::class)->name('lecturer.dashboard');

    Route::get('/courses', [Lecturer\CourseController::class, 'index']);

    /*
    |----------------------------------------------------------------------
    | Module routes — scoped bindings
    |----------------------------------------------------------------------
    | {course} resolves through Course::resolveRouteBinding(), so a module the
    | lecturer does not own (or that belongs to the other department) 404s.
    | scopeBindings() then resolves {material} / {assignment} THROUGH the
    | course's own relation, which is what makes it impossible to touch a child
    | record belonging to a different module.
    */
    Route::scopeBindings()->group(function () {

        Route::get('/courses/{course}', [Lecturer\CourseController::class, 'show'])
            ->can('view', 'course');

        Route::patch('/courses/{course}', [Lecturer\CourseController::class, 'update'])
            ->can('update', 'course');

        Route::post('/courses/{course}/materials', [Lecturer\MaterialController::class, 'store'])
            ->can('update', 'course');

        Route::delete('/courses/{course}/materials/{material}', [Lecturer\MaterialController::class, 'destroy'])
            ->can('update', 'course');

        Route::post('/courses/{course}/assignments', [Lecturer\AssignmentController::class, 'store'])
            ->can('update', 'course');

        Route::post('/courses/{course}/announcements', [Lecturer\AnnouncementController::class, 'store'])
            ->can('update', 'course');

        Route::delete('/courses/{course}/announcements/{announcement}', [Lecturer\AnnouncementController::class, 'destroy'])
            ->can('update', 'course');

        // {studentId} stays a plain id on purpose — see GradeController.
        Route::post('/courses/{course}/assignments/{assignment}/grade/{studentId}', [Lecturer\GradeController::class, 'store'])
            ->can('update', 'course');
    });

    Route::get('/inbox', Lecturer\InboxController::class);

    Route::get('/calendar', Lecturer\CalendarController::class);

    Route::get('/help', HelpController::class);
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
| The only area that crosses departments. Course::scopeVisibleTo() returns
| everything for an admin, so {course} bindings here need no special casing.
*/
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        /*
         * Announcements. Open to every kind of admin, unlike the module
         * screens: the system admin's maintenance notices are exactly what
         * only they should be able to send. The audience each may pick is
         * bounded by AdminDirectory, not by the route.
         */
        Route::get('announcements', [Admin\AnnouncementController::class, 'index'])
            ->name('announcements.index');

        Route::post('announcements', [Admin\AnnouncementController::class, 'store'])
            ->name('announcements.store');

        Route::delete('announcements/{announcement}', [Admin\AnnouncementController::class, 'destroy'])
            ->name('announcements.destroy');

        // Account creation and user management.
        Route::resource('users', Admin\UserController::class)->except(['show']);

        Route::post('users/{user}/password', [Admin\UserController::class, 'resetPassword'])
            ->name('users.password');

        /*
         * Module and roster management, for the admins who run a department —
         * one of them or all of them. The system admin administers the system
         * and no department, so these are not theirs; see
         * ManagesModulesMiddleware.
         *
         * {course} still resolves through Course::resolveRouteBinding(), so a
         * module outside the admin's reach 404s before the controller runs.
         */
        Route::middleware('manages-modules')->group(function () {
            Route::resource('courses', Admin\CourseController::class);

            // scopeBindings() resolves {student} through Course::students(),
            // so removing someone who is not enrolled 404s.
            Route::scopeBindings()->group(function () {
                Route::post('courses/{course}/students', [Admin\EnrollmentController::class, 'store'])
                    ->name('courses.students.store');

                Route::delete('courses/{course}/students/{student}', [Admin\EnrollmentController::class, 'destroy'])
                    ->name('courses.students.destroy');
            });
        });
    });

/*
|--------------------------------------------------------------------------
| Own account — all roles
|--------------------------------------------------------------------------
| Student, lecturer and admin each had their own near-identical pair of
| profile/password closures, differing only in the view returned. The view
| name is derivable from the role, so one controller serves all three; the
| paths stay distinct because each sits behind its own role middleware.
*/
foreach ([
    ['prefix' => '', 'middleware' => ['auth', 'student'], 'name' => 'student.'],
    ['prefix' => 'lecturer', 'middleware' => ['auth', 'lecturer'], 'name' => 'lecturer.'],
    ['prefix' => 'admin', 'middleware' => ['auth', 'admin'], 'name' => 'admin.'],
] as $area) {
    Route::middleware($area['middleware'])
        ->prefix($area['prefix'])
        ->name($area['name'])
        ->group(function () {
            Route::get('/account', [AccountController::class, 'edit'])->name('account');
            Route::patch('/account', [AccountController::class, 'update']);

            Route::get('/account/password', [AccountController::class, 'editPassword'])->name('account.password');
            Route::patch('/account/password', [AccountController::class, 'updatePassword']);
        });
}

require __DIR__.'/auth.php';
