<?php

namespace App\Services;

use App\Enums\AdminScope;
use App\Enums\AudienceRole;
use App\Models\Department;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one place that turns "an admin" into "what they may administer".
 *
 * The same job CourseDirectory does for students and lecturers. Every admin
 * screen — the listings, the dropdowns, the validation allow-lists — derives
 * from here, so an admin's reach is defined once rather than re-implemented
 * per controller.
 *
 * Three kinds of admin:
 *
 *   system           admin accounts and system totals; no department content
 *   all departments  every department's people and modules
 *   one department   that department's people and modules
 *
 * The forms matter as much as the queries. An admin may appoint another admin,
 * which is only safe because assignableScopes() never offers more reach than
 * the appointer has: a department admin can create department admins in their
 * own department and nothing wider, so there is no path from one department to
 * both, or to the system.
 */
class AdminDirectory
{
    /**
     * The accounts this admin may list, edit, reset or delete.
     */
    public function users(User $admin): Builder
    {
        if ($admin->isSuperAdmin()) {
            // System administration only: other admins, themselves included.
            return User::query()->where('role', 'admin');
        }

        if ($admin->overseesAllDepartments()) {
            // Everyone who belongs to a department. Admins who belong to none
            // — the system admin, and other all-departments admins — are not
            // theirs to manage.
            return User::query()->whereNotNull('department');
        }

        if ($admin->isDepartmentAdmin()) {
            return User::query()->where('department', $admin->department);
        }

        return User::query()->whereRaw('1 = 0');
    }

    /**
     * The modules this admin may manage. Course::visibleTo() already answers
     * this for every role; going through it keeps one predicate in play.
     */
    public function courses(User $admin): Builder
    {
        return Course::visibleTo($admin);
    }

    /**
     * Whether this admin may manage modules and rosters at all. A system admin
     * may not, so the nav hides those screens and the routes refuse them.
     */
    public function managesModules(User $admin): bool
    {
        return $admin->overseesAllDepartments() || $admin->isDepartmentAdmin();
    }

    /**
     * The audiences this admin may announce to.
     *
     * Deliberately disjoint, and it mirrors what each kind actually runs: the
     * system admin posts the maintenance notices that reach everyone, and
     * nothing department-specific; the other two post to the departments they
     * run. Nobody posts to a course — that stays with the lecturer who owns it.
     *
     * A null `department` means system-wide, which is the same convention the
     * announcements table uses.
     *
     * @return array<int, array{value: string, label: string, hint: string}>
     */
    public function announcementAudiences(User $admin): array
    {
        if ($admin->isSuperAdmin()) {
            return [[
                'value' => '',
                'label' => __('Everyone'),
                'hint'  => __('Reaches every account in NOVA — use for maintenance and service notices.'),
            ]];
        }

        return array_map(fn (Department $d) => [
            'value' => $d->value,
            'label' => $d->label(),
            'hint'  => __('Reaches every student, lecturer and admin in :department.', ['department' => $d->value]),
        ], $this->assignableDepartments($admin));
    }

    /**
     * How far down an announcement may be narrowed within its audience.
     *
     * The same three for every kind of admin, deliberately. Who a message is
     * for belongs to the message, not to the rank of whoever sends it: the
     * admin overseeing both departments still has to address students
     * sometimes, and a department admin still needs a staff-only channel for
     * "marks due Friday". Tying the two together would mean the only way to
     * reach the other group was to ask a colleague to post it for you, which
     * puts the wrong name on the notice.
     *
     * @return array<int, array{value: string, label: string, hint: string}>
     */
    public function announcementRoles(User $admin): array
    {
        $options = [[
            'value' => '',
            'label' => __('Everyone'),
            'hint'  => __('Everyone the audience above covers.'),
        ]];

        foreach (AudienceRole::cases() as $role) {
            $options[] = [
                'value' => $role->value,
                'label' => $role->label(),
                'hint'  => $role->hint(),
            ];
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function announcementRoleValues(User $admin): array
    {
        return array_column($this->announcementRoles($admin), 'value');
    }

    /**
     * Which one the form opens on.
     *
     * Only a default, never a restriction. The admin overseeing both
     * departments usually has staff to brief — each department admin handles
     * their own students — so their form starts there and they change it on
     * the occasions they do mean students. A department admin speaks to their
     * whole department, and the system admin's service notices reach everyone.
     */
    public function defaultAnnouncementRole(User $admin): string
    {
        return $admin->overseesAllDepartments() ? AudienceRole::Staff->value : '';
    }

    public function postsAnnouncements(User $admin): bool
    {
        return $this->announcementAudiences($admin) !== [];
    }

    /**
     * Whether a listing built for this admin can hold more than one
     * department's rows.
     *
     * One fact, and both the department filter and the department column hang
     * on it. A department admin's list never spans: the filter could only
     * narrow to what is already on screen, and the column could only print
     * the same word on every row. Asking this once is what stops a screen
     * offering the control while hiding the column, or the reverse.
     */
    public function spansDepartments(User $admin): bool
    {
        return $admin->isSuperAdmin() || $admin->overseesAllDepartments();
    }

    /**
     * Whether that filter should offer "no department" as a choice.
     *
     * Only the system admin ever sees such accounts — the other admins' lists
     * are department accounts by construction, so the option would select
     * nothing at all.
     */
    public function filtersByNoDepartment(User $admin): bool
    {
        return $admin->isSuperAdmin();
    }

    /**
     * Departments this admin may assign to an account they create or edit.
     *
     * A department admin gets exactly their own, which is the guard that keeps
     * "may appoint an admin" from meaning "may appoint one with more reach".
     *
     * @return array<int, Department>
     */
    public function assignableDepartments(User $admin): array
    {
        if ($admin->isDepartmentAdmin()) {
            $own = Department::tryFromValue($admin->department);

            return $own ? [$own] : [];
        }

        // A system admin needs both so it can appoint either department's
        // admin; an all-departments admin runs both anyway.
        return Department::cases();
    }

    /**
     * @return array<int, string>
     */
    public function assignableDepartmentValues(User $admin): array
    {
        return array_map(fn (Department $d) => $d->value, $this->assignableDepartments($admin));
    }

    /**
     * Roles this admin may give an account.
     *
     * A system admin creates admins and nothing else — appointing lecturers
     * and students is department work, which is not theirs.
     *
     * @return array<int, string>
     */
    public function assignableRoles(User $admin): array
    {
        return $admin->isSuperAdmin()
            ? ['admin']
            : ['student', 'lecturer', 'admin'];
    }

    /**
     * How much reach this admin may give an admin they create.
     *
     * Never more than they have themselves. Only the system admin appoints the
     * wider kinds; everyone else can appoint department admins, bounded
     * further by assignableDepartments().
     *
     * @return array<int, AdminScope>
     */
    public function assignableScopes(User $admin): array
    {
        if ($admin->isSuperAdmin()) {
            return AdminScope::cases();
        }

        return [AdminScope::OwnDepartment];
    }

    /**
     * @return array<int, string>
     */
    public function assignableScopeValues(User $admin): array
    {
        return array_map(fn (AdminScope $s) => $s->value, $this->assignableScopes($admin));
    }

    /**
     * Whether the scope field is worth showing at all — it is not when there
     * is only one thing an admin may pick.
     */
    public function mayChooseScope(User $admin): bool
    {
        return count($this->assignableScopes($admin)) > 1;
    }
}
