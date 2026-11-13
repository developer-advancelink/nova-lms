<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\AdminDirectory;
use App\Support\PasswordPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Account management, scoped to whoever is doing it.
 *
 * Every query starts from AdminDirectory::users(), so a department admin sees
 * their department and a super admin sees admin accounts. The route binding
 * hands over any {user} in the system, so each method that acts on one checks
 * it against that same scope first — see guard().
 */
class UserController extends Controller
{
    public function __construct(private AdminDirectory $admins)
    {
    }

    public function index(Request $request): View
    {
        $admin = $request->user();

        $users = $this->filtered($request)
            // Grouped by role in the view, so the ordering has to put the
            // roles in blocks first and sort by name within each.
            ->orderByRaw(User::roleOrderSql())
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('pages.admin.users.index', [
            'users'       => $users,
            'departments' => $this->admins->assignableDepartments($admin),
            'spansDepartments'       => $this->admins->spansDepartments($admin),
            'showNoDepartmentOption' => $this->admins->filtersByNoDepartment($admin),
            // Counts per role across the whole filtered set, not just this
            // page, so a group heading still reads correctly when a role spans
            // a page boundary.
            'roleCounts'  => $this->filtered($request)
                ->selectRaw('role, count(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
        ]);
    }

    /**
     * The scope plus the search and filter clauses, shared by the listing and
     * its counts so the two cannot drift apart.
     */
    private function filtered(Request $request): Builder
    {
        return $this->admins->users($request->user())
            ->when($request->filled('department'), function ($q) use ($request) {
                $request->input('department') === 'none'
                    ? $q->whereNull('department')
                    : $q->where('department', $request->input('department'));
            })
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            });
    }

    public function create(Request $request): View
    {
        return view('pages.admin.users.create', $this->formOptions($request->user()));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'role'        => $data['role'],
            // Null for students and lecturers; the request clears it.
            'admin_scope' => $data['admin_scope'] ?? null,
            'department'  => $data['department'] ?? null,
            'id_number'   => $data['id_number'] ?? null,
            // Empty string from the "Not set" option means no portrait, not
            // an empty one: the column is nullable and the views branch on
            // null, so it has to arrive as null rather than ''.
            'gender'      => $data['gender'] ?? null,
            'password'    => Hash::make($data['password']),
        ]);

        // Set directly rather than through the constructor: email_verified_at
        // is not fillable, so mass assignment would silently drop it. Mail is
        // not configured (MAIL_MAILER=log), so an unverified account would sit
        // behind Breeze's verification prompt with no way to clear it.
        $user->email_verified_at = now();
        $user->save();

        // Flashed once so the admin can hand the credentials over in person.
        // Deliberately not stored or emailed anywhere.
        return redirect()
            ->route('admin.users.index')
            ->with('success', __('Account created for :name.', ['name' => $user->name]))
            ->with('new_account_email', $user->email);
    }

    public function edit(Request $request, User $user): View
    {
        $this->guard($request, $user);

        return view('pages.admin.users.edit', $this->formOptions($request->user()) + ['user' => $user]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $data = $request->validated();

        $user->update([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'role'        => $data['role'],
            'admin_scope' => $data['admin_scope'] ?? null,
            'department'  => $data['department'] ?? null,
            'id_number'   => $data['id_number'] ?? null,
            'gender'      => $data['gender'] ?? null,
            'bio'         => $data['bio'] ?? null,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', __(':name updated.', ['name' => $user->name]));
    }

    /**
     * Set a new password for someone who has lost theirs. Mail is not
     * configured, so this is the recovery path rather than a reset link.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $request->validate(
            ['password' => PasswordPolicy::rules($user)],
            PasswordPolicy::messages()
        );

        $user->update(['password' => Hash::make($request->input('password'))]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('Password reset for :name.', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        // Deleting yourself would be unrecoverable if you are the last admin.
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('You cannot delete your own account.')]);
        }

        // courses.lecturer_id is ON DELETE CASCADE, so removing a lecturer
        // would silently take their modules — and every enrollment, assignment
        // and submission under them — with it. Refuse and make the admin
        // reassign first.
        if ($user->isLecturer() && $user->taughtCourses()->exists()) {
            $count = $user->taughtCourses()->count();

            return back()->withErrors([
                'user' => "{$user->name} still owns {$count} module(s). Reassign them to another lecturer before deleting this account.",
            ]);
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', __(':name deleted.', ['name' => $name]));
    }

    /**
     * The acting admin's reach, as the create and edit forms need it.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $admin): array
    {
        return [
            'departments'    => $this->admins->assignableDepartments($admin),
            'roles'          => $this->admins->assignableRoles($admin),
            'scopes'         => $this->admins->assignableScopes($admin),
            'mayChooseScope' => $this->admins->mayChooseScope($admin),
        ];
    }

    /**
     * {user} is bound from the whole table, so every method acting on one has
     * to confirm it is in the acting admin's scope. 404 rather than 403, so
     * probing ids tells a department admin nothing about the other department.
     */
    private function guard(Request $request, User $user): void
    {
        abort_unless($request->user()->administers($user), 404);
    }
}
