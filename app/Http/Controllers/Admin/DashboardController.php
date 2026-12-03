<?php

namespace App\Http\Controllers\Admin;

use App\Models\Department;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Two dashboards behind one URL, because the two kinds of admin have
 * genuinely different jobs.
 *
 * A department admin wants their own department: how many lecturers and
 * students, how many modules, who still has no department. A super admin
 * administers the system rather than either department, so theirs is the
 * system view — totals, who the admins are, and anything that needs an admin
 * to notice it.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();

        if ($admin->isSuperAdmin()) {
            return view('pages.admin.dashboard.index', $this->systemView());
        }

        // An admin who runs every department gets the per-department cards
        // with the way in that the system admin's version withholds.
        if ($admin->overseesAllDepartments()) {
            return view('pages.admin.dashboard.index', $this->allDepartmentsView($admin));
        }

        return view('pages.admin.dashboard.index', $this->departmentView($admin));
    }

    /**
     * @return array<string, mixed>
     */
    private function systemView(): array
    {
        return [
            'isSuperAdmin' => true,
            'overseesEverything' => false,

            // Counts only. A super admin runs the system, so the shape of each
            // department is theirs to see; its people and modules are not.
            'departments' => collect(Department::cases())->map(fn (Department $d) => [
                'department' => $d,
                'lecturers'  => User::where('role', 'lecturer')->where('department', $d->value)->count(),
                'students'   => User::where('role', 'student')->where('department', $d->value)->count(),
                'modules'    => Course::where('department', $d->value)->count(),
                // Whether anyone is actually running it — a department with no
                // admin is the one thing only this screen can reveal.
                'admins'     => User::where('role', 'admin')->where('department', $d->value)->count(),
            ]),

            'admins' => User::where('role', 'admin')
                ->orderByRaw('department is null desc')
                ->orderBy('department')
                ->orderBy('name')
                ->get(),

            'totals' => [
                'users'   => User::count(),
                'admins'  => User::where('role', 'admin')->count(),
                'modules' => Course::count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function allDepartmentsView(User $admin): array
    {
        return [
            'isSuperAdmin'     => false,
            'overseesEverything' => true,
            'department'       => null,

            'departments' => collect(Department::cases())->map(fn (Department $d) => [
                'department' => $d,
                'lecturers'  => User::where('role', 'lecturer')->where('department', $d->value)->count(),
                'students'   => User::where('role', 'student')->where('department', $d->value)->count(),
                'modules'    => Course::where('department', $d->value)->count(),
                'admins'     => User::where('role', 'admin')->where('department', $d->value)->count(),
            ]),

            'totals' => [
                'users'   => User::whereNotNull('department')->count(),
                'modules' => Course::count(),
            ],

            // Accounts that can see nothing until somebody acts, across both
            // departments — this admin is the one who can.
            'unassigned' => User::whereNull('department')
                ->where('role', '!=', 'admin')
                ->orderBy('name')
                ->get(),

            // The same two gaps a department admin is shown, asked across
            // every department instead of one. This admin runs both, so a
            // module nobody is on is as much theirs to fix; withholding it
            // left the wider job looking like the smaller one.
            'emptyModules' => Course::visibleTo($admin)
                ->doesntHave('enrollments')
                ->orderBy('department')
                ->orderBy('code')
                ->get(),

            // Students with a department but no module. Those with no
            // department are on the list above already, and a single account
            // reported as two problems is a queue that never empties.
            'idleAccounts' => User::where('role', 'student')
                ->whereNotNull('department')
                ->doesntHave('enrollments')
                ->orderBy('department')
                ->orderBy('name')
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function departmentView(User $admin): array
    {
        $department = Department::tryFromValue($admin->department);

        $inDepartment = fn (string $role) => User::where('role', $role)
            ->where('department', $admin->department)
            ->count();

        return [
            'isSuperAdmin' => false,
            'overseesEverything' => false,
            'department'   => $department,

            'stats' => [
                'lecturers' => $inDepartment('lecturer'),
                'students'  => $inDepartment('student'),
                'admins'    => $inDepartment('admin'),
                'modules'   => Course::visibleTo($admin)->count(),
            ],

            // Modules with nobody enrolled, which is this department's problem
            // to fix and nobody else's.
            'emptyModules' => Course::visibleTo($admin)
                ->doesntHave('enrollments')
                ->orderBy('code')
                ->get(),

            // Accounts in this department that can see nothing until they are
            // enrolled or given a module.
            'idleAccounts' => User::where('department', $admin->department)
                ->where('role', 'student')
                ->doesntHave('enrollments')
                ->orderBy('name')
                ->get(),
        ];
    }
}
