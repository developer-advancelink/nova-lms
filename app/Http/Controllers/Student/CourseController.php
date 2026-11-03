<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Services\CourseDirectory;
use App\Support\AssignmentSort;
use App\Support\GradeSort;
use App\Support\ModuleOutline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function __construct(private CourseDirectory $courses)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        // Constrained to visible courses so a stale or cross-department
        // enrollment row can never surface a module here.
        $enrollments = Enrollment::where('user_id', $user->id)
            ->whereIn('course_id', $this->courses->scoped($user)->select('id'))
            ->with('course.lecturer')
            ->orderByDesc('starred')
            ->orderBy('created_at')
            ->get();

        return view('pages.student.courses.index', [
            'enrollments' => $enrollments,
            'enrolledCourses' => $this->courses->visibleTo($user),
        ]);
    }

    /**
     * {course} is resolved by Course::resolveRouteBinding(), so a module in
     * another department — or one in this department the student is not
     * enrolled in — 404s before this method runs.
     */
    public function show(Request $request, Course $course): View
    {
        $user = $request->user();

        $course->load(['lecturer', 'materials', 'assignments', 'announcements.poster', 'students']);

        $submissions = Submission::where('user_id', $user->id)
            ->whereHas('assignment', fn ($q) => $q->where('course_id', $course->id))
            ->with('assignment')
            ->get();

        // Keyed by assignment, which is what every row that shows a status
        // needs: one lookup rather than a query per row.
        $mySubmissions = AssignmentSort::index($submissions);

        // A separate parameter from the gradebook's `sort`. The two lists are
        // on different tabs, so neither ever sees the other's value.
        $assignmentSort = AssignmentSort::from($request->query('order'));

        $gradeSort = GradeSort::from(
            $request->query('sort'),
            GradeSort::STUDENT_OPTIONS,
            GradeSort::STUDENT_DEFAULT
        );

        return view('pages.student.courses.show', [
            'course' => $course,
            'submissions' => GradeSort::submissions($submissions, $gradeSort),
            'gradeSort' => $gradeSort,
            'mySubmissions' => $mySubmissions,
            'assignmentSort' => $assignmentSort,
            // One shape whichever order was asked for: grouped under status
            // headings, or a single unlabelled group for the flat orders.
            'assignmentGroups' => AssignmentSort::groups(
                $course->assignments,
                $mySubmissions,
                $assignmentSort
            ),
            // Same structure the lecturer's module tab renders: weeks in
            // teaching order, each split by type. Materials and assignments
            // are merged, so a week reads as the week it was taught.
            'outline' => ModuleOutline::forCourse($course),
            'enrolledCourses' => $this->courses->visibleTo($user),
        ]);
    }

    /**
     * Toggle the star on an enrollment. Scoped by user_id and course_id
     * together, so it fails closed for a module the student is not enrolled in
     * without needing the route binding.
     */
    public function star(Request $request, $id): JsonResponse
    {
        $enrollment = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $id)
            ->firstOrFail();

        $enrollment->update(['starred' => ! $enrollment->starred]);

        return response()->json(['starred' => $enrollment->starred]);
    }
}
