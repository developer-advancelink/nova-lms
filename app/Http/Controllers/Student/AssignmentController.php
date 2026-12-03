<?php

namespace App\Http\Controllers\Student;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Services\CourseDirectory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One assignment, in full.
 *
 * The list on the module's Assignments tab truncates nothing but shows
 * everything at a glance, which leaves no room for the feedback a marker
 * wrote. This is where that lives.
 *
 * Two bindings guard it and neither is this controller's work:
 * Course::resolveRouteBinding() refuses a module in another department or
 * one the student is not enrolled in, and the route's scoped binding refuses
 * an assignment that does not belong to the module in the URL. Swapping
 * either id in the address bar is a 404 before any of this runs.
 */
class AssignmentController extends Controller
{
    public function __construct(private CourseDirectory $courses)
    {
    }

    public function show(Request $request, Course $course, Assignment $assignment): View
    {
        $user = $request->user();

        // Only ever this student's own. A submission is scoped by user here
        // rather than loaded off the assignment, so there is no path by
        // which somebody else's mark could be read.
        $submission = Submission::where('assignment_id', $assignment->id)
            ->where('user_id', $user->id)
            ->with('files')
            ->first();

        return view('pages.student.assignments.show', [
            'course' => $course,
            'assignment' => $assignment,
            'submission' => $submission,
            'status' => AssignmentStatus::of($assignment, $submission),
            // The sidebar's course drawer reads this on every page.
            'enrolledCourses' => $this->courses->visibleTo($user),
        ]);
    }
}
