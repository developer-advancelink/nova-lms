<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Schedule;
use App\Models\Submission;
use App\Services\CourseDirectory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CourseDirectory $courses): View
    {
        $user = $request->user();

        $courseList = $courses->visibleTo($user, ['students']);
        $courseIds = $courseList->pluck('id');

        $pendingSubmissions = Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->whereNull('grade')
            ->with(['user', 'assignment.course'])
            ->latest('submitted_at')
            ->take(5)
            ->get();

        // Schedules and upcoming deadlines are normalised to the same shape so
        // the view can render one combined "coming up" list.
        $schedules = Schedule::whereIn('course_id', $courseIds)
            ->with('course')
            ->get()
            ->map(fn ($s) => (object) [
                'title'    => $s->course->code.' — '.$s->title,
                'subtitle' => $s->day.', '.Carbon::parse($s->time)->format('g:i A'),
            ]);

        $upcomingAssignments = Assignment::whereIn('course_id', $courseIds)
            ->where('due_date', '>=', now())
            ->orderBy('due_date')
            ->with('course')
            ->take(3)
            ->get()
            ->map(fn ($a) => (object) [
                'title'    => $a->title.' Deadline',
                'subtitle' => $a->due_date->format('D, g:i A'),
            ]);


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

        $recentActivity = Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['user', 'assignment.course'])
            ->latest('submitted_at')
            ->take(5)
            ->get();

        return view('pages.lecturer.dashboard.index', [
            'courses' => $courseList,
            'notices' => $notices,
            'pendingSubmissions' => $pendingSubmissions,
            'upcoming' => $schedules->concat($upcomingAssignments)->take(5),
            'recentActivity' => $recentActivity,
        ]);
    }
}
