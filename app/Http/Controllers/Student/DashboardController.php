<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Schedule;
use App\Models\Submission;
use App\Services\CourseDirectory;
use App\Support\AssignmentSort;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CourseDirectory $courses): View
    {
        $user = $request->user();

        // Every list below is derived from these ids, so they all inherit the
        // department and enrollment scoping.
        $enrolledCourses = $courses->visibleTo($user);
        $courseIds = $enrolledCourses->pluck('id');

        // Nothing handed in, so these are the two statuses a student still
        // has to act on: Ongoing and Not submitted.
        //
        // Ordered the way a module's own assignments tab orders them — what
        // can still be done first, then what was missed — rather than by date
        // alone, which would put work whose window has closed above work that
        // is still open.
        $pendingAssignments = AssignmentSort::apply(
            Assignment::whereIn('course_id', $courseIds)
                ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $user->id))
                ->with('course')
                ->get(),
            collect(),
            AssignmentSort::DEFAULT
        );

        $schedules = Schedule::whereIn('course_id', $courseIds)->with('course')->get();

        // Everything aimed at this person: system-wide, their department's,
        // and their modules'.
        //
        // Module notices used to be left on the module page, on the reasoning
        // that is where they belong. In practice it meant a lecturer could
        // post "the practical moves to Thursday" and the one screen a student
        // opens first said nothing about it — the notice was sitting two
        // clicks away, behind the module they had no reason to open.
        //
        // The card already tells the three kinds apart by its stripe and its
        // badge, and a module notice carries the module's code, so mixing
        // them into one list stays readable.
        $notices = Announcement::visibleTo($user)
            ->with(['poster', 'course'])
            ->latest()
            ->take(5)
            ->get();


        $recentFeedback = Submission::where('user_id', $user->id)
            ->whereNotNull('feedback')
            ->with('assignment')
            ->latest('submitted_at')
            ->take(3)
            ->get();

        return view('pages.student.dashboard.index', [
            'courses' => $enrolledCourses,
            'enrolledCourses' => $enrolledCourses,
            'pendingAssignments' => $pendingAssignments,
            'schedules' => $schedules,
            'recentFeedback' => $recentFeedback,
            'notices' => $notices,
        ]);
    }
}
