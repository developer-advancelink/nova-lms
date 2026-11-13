<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\Course;
use App\Models\User;
use App\Services\AdminDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Module management for the admin of the department that owns them.
 *
 * Reachable only by a department admin (see the route group), so every method
 * here can assume one. {course} resolves through
 * Course::resolveRouteBinding(), which applies the same department predicate,
 * so a module from the other department 404s before any of this runs.
 */
class CourseController extends Controller
{
    public function __construct(private AdminDirectory $admins)
    {
    }

    public function index(Request $request): View
    {
        // visibleTo() now scopes an admin to their own department, so this is
        // the department's module list rather than the whole system's.
        $courses = Course::visibleTo($request->user())
            ->when($request->filled('department'), fn ($q) => $q->where('department', $request->input('department')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(fn ($inner) => $inner
                    ->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%"));
            })
            ->with('lecturer')
            ->withCount('enrollments')
            ->orderBy('department')
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        return view('pages.admin.courses.index', [
            'courses'     => $courses,
            'departments' => $this->admins->assignableDepartments($request->user()),
            // Governs the department column as well as the filter, and is
            // asked of the same place the account list asks it, so the two
            // screens cannot come to different conclusions about an admin.
            'spansDepartments' => $this->admins->spansDepartments($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return view('pages.admin.courses.create', $this->formOptions($request->user()));
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $course = Course::create($request->validated());

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('Module :code created.', ['code' => $course->code]));
    }

    public function show(Course $course): View
    {
        $course->load(['lecturer', 'students', 'assignments', 'materials']);

        // Candidates for enrollment: students in this module's department who
        // are not already on the roster. Scoping the dropdown is what keeps a
        // cross-department enrollment from being offered in the first place.
        $enrollable = User::where('role', 'student')
            ->where('department', $course->department)
            ->whereDoesntHave('enrollments', fn ($q) => $q->where('course_id', $course->id))
            ->orderBy('name')
            ->get();

        return view('pages.admin.courses.show', compact('course', 'enrollable'));
    }

    public function edit(Request $request, Course $course): View
    {
        return view('pages.admin.courses.edit', $this->formOptions($request->user()) + ['course' => $course]);
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('Module :code updated.', ['code' => $course->code]));
    }

    public function destroy(Course $course): RedirectResponse
    {
        // Every child table is ON DELETE CASCADE, so make the blast radius
        // explicit rather than discovering it afterwards.
        if ($course->enrollments()->exists()) {
            return back()->withErrors([
                'course' => "{$course->code} still has {$course->enrollments()->count()} enrolled student(s). Remove them before deleting the module.",
            ]);
        }

        $code = $course->code;
        $course->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('Module :code deleted.', ['code' => $code]));
    }

    /**
     * What the create and edit forms may offer, all of it inside the acting
     * admin's own department.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $admin): array
    {
        $departments = $this->admins->assignableDepartments($admin);

        return [
            'departments' => $departments,
            'lecturers'   => $this->lecturersByDepartment($admin),
            // With one department to choose from there is nothing to choose,
            // so the form preselects it and locks it.
            'fixedDepartment' => count($departments) === 1 ? $departments[0] : null,
        ];
    }

    /**
     * Lecturers grouped by department, so the create/edit forms can filter the
     * dropdown client-side as soon as a department is chosen. Only the
     * departments this admin runs, so a module can never be handed to a
     * lecturer they do not administer.
     *
     * @return array<string, \Illuminate\Support\Collection>
     */
    private function lecturersByDepartment(User $admin): array
    {
        $values = $this->admins->assignableDepartmentValues($admin);

        $lecturers = User::where('role', 'lecturer')
            ->whereIn('department', $values)
            ->orderBy('name')
            ->get(['id', 'name', 'department']);

        $grouped = [];

        foreach ($values as $value) {
            $grouped[$value] = $lecturers->where('department', $value)->values();
        }

        return $grouped;
    }
}
