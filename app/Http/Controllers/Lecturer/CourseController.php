<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\UpdateCourseRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Services\CourseDirectory;
use App\Support\GradeSort;
use App\Support\ModuleOutline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function __construct(private CourseDirectory $courses)
    {
    }

    public function index(Request $request): View
    {
        $courseList = $this->courses->visibleTo($request->user(), ['students', 'assignments.submissions.files']);

        $assignments = Assignment::whereIn('course_id', $courseList->pluck('id'))
            ->with(['course.students', 'submissions.files'])
            ->orderBy('due_date')
            ->get();

        return view('pages.lecturer.courses.index', [
            'courses' => $courseList,
            'assignments' => $assignments,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        $course->load(['lecturer', 'materials', 'assignments.submissions.user', 'assignments.submissions.files', 'announcements', 'students']);

        return view('pages.lecturer.courses.show', [
            'course' => $course,
            'courses' => $this->courses->visibleTo($request->user(), ['students']),
            // Weeks in teaching order, each split by item type. Materials and
            // assignments are merged into one outline.
            'outline' => ModuleOutline::forCourse($course),
            // The marking table orders itself by this; it is read per
            // assignment, since a score order differs between them.
            'gradeSort' => GradeSort::from(
                $request->query('sort'),
                GradeSort::LECTURER_OPTIONS,
                GradeSort::LECTURER_DEFAULT
            ),
            // Which assignment the gradebook is open on, or null for the list
            // of them. Taken from the module's own loaded assignments, so an
            // id belonging to someone else's module resolves to null and the
            // lecturer simply sees the list.
            'gradeAssignment' => $course->assignments->firstWhere(
                'id',
                (int) $request->query('assignment')
            ),
        ]);
    }

    /**
     * `description` works now — the column was added alongside the department
     * work. This form has always posted it to a column that did not exist.
     */
    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->back()->with('success', __('Course updated successfully.'));
    }
}
