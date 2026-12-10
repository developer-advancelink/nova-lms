<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'is_counsellor',
        'alerts_seen_at',
        'name',
        'email',
        'password',
        'role',
        'bio',
        'id_number',
        'department',
        'gender',
        'admin_scope',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_counsellor' => 'boolean',
            'alerts_seen_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    | `role` stays a plain string attribute on purpose — it is compared to raw
    | strings in the layouts, sidebar, footer, middleware and route closures,
    | so an enum cast would make every `=== 'lecturer'` silently false.
    */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLecturer(): bool
    {
        return $this->role === 'lecturer';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * A lecturer who works across the whole caseload rather than a roster.
     *
     * A flag and not a fourth role, for the same reason the admin kinds
     * below are not three roles: `role` is compared to raw strings in the
     * layouts, sidebar, footer, middleware and route closures, and a new
     * value would make every `=== 'lecturer'` silently false on the one
     * account that most needs those screens to work. Only the reach
     * differs, and it is read in two places -- here and the profiling
     * routes.
     */
    public function isCounsellor(): bool
    {
        return $this->isLecturer() && (bool) $this->is_counsellor;
    }

    /*
    |--------------------------------------------------------------------------
    | Admin scope
    |--------------------------------------------------------------------------
    | Three kinds of admin, told apart by `admin_scope` rather than by three
    | roles: the system admin, the one who runs every department, and the one
    | who runs a single department (named by `department`).
    |
    | Keeping them one role means every `=== 'admin'` comparison in the
    | layouts, sidebar and middleware still means what it always did, and
    | `department` still means "which department do you belong to" for every
    | role. Only the reach differs, and it is read in exactly one place:
    | administersDepartment(), which both the queries and the forms build on.
    */

    public function adminScope(): ?\App\Enums\AdminScope
    {
        return $this->isAdmin()
            ? \App\Enums\AdminScope::tryFromValue($this->admin_scope)
            : null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->adminScope() === \App\Enums\AdminScope::System;
    }

    public function overseesAllDepartments(): bool
    {
        return $this->adminScope() === \App\Enums\AdminScope::AllDepartments;
    }

    public function isDepartmentAdmin(): bool
    {
        return $this->adminScope() === \App\Enums\AdminScope::OwnDepartment
            && $this->department !== null;
    }

    /**
     * Whether this admin runs the given department.
     *
     * False for a system admin whatever is passed: running the system is not
     * running a department, and the client asked for those to stay separate.
     */
    public function administersDepartment(?string $department): bool
    {
        if ($department === null) {
            return false;
        }

        if ($this->overseesAllDepartments()) {
            return true;
        }

        return $this->isDepartmentAdmin() && $department === $this->department;
    }

    /**
     * Whether this admin may manage another account.
     *
     * A system admin manages admin accounts and nothing else. The other two
     * manage everyone in the departments they run, admins included — which is
     * what lets them appoint a colleague — but the department and scope they
     * may assign are bounded at the form and validation layer, so neither can
     * mint an admin with more reach than themselves.
     *
     * Nobody but the system admin manages an admin who belongs to no
     * department, which is what keeps the system and all-departments admins
     * out of each other's accounts.
     */
    public function administers(User $other): bool
    {
        if ($this->isSuperAdmin()) {
            return $other->isAdmin();
        }

        return $this->administersDepartment($other->department);
    }

    /**
     * Where this user lands after signing in, and where a wrong-role redirect
     * sends them. Every role must have an entry here or the middleware loops.
     */
    public function homePath(): string
    {
        return match ($this->role) {
            'admin'    => '/admin/dashboard',
            'lecturer' => '/lecturer/dashboard',
            default    => '/dashboard',
        };
    }

    /**
     * This user's own profile screen. Needed because the shared profile view
     * posts back to a role-specific endpoint.
     */
    public function accountPath(): string
    {
        return match ($this->role) {
            'admin'    => '/admin/account',
            'lecturer' => '/lecturer/account',
            default    => '/account',
        };
    }

    /**
     * This user's chat screen. The chat endpoints are mounted once and shared,
     * so they need somewhere role-specific to send the browser back to.
     * Admins have no chat screen — ChatMiddleware keeps them off the endpoints
     * that would redirect here.
     */
    public function inboxPath(): string
    {
        return $this->isLecturer() ? '/lecturer/inbox' : '/inbox';
    }

    /**
     * The department as an enum case, or null for admins (and for any row that
     * predates the department column).
     */
    public function departmentEnum(): ?\App\Models\Department
    {
        return \App\Models\Department::tryFromValue($this->department);
    }

    /**
     * The portrait for this account, or null when nobody has said which.
     *
     * Null is an ordinary state — most of the app's accounts will be created
     * without one — so partials/avatar.blade.php draws a placeholder rather
     * than treating this as missing data.
     */
    public function genderEnum(): ?\App\Enums\Gender
    {
        return \App\Enums\Gender::tryFromValue($this->gender);
    }

    /**
     * What to call this person's role on screen.
     *
     * The role alone does not say enough: "Admin" is four different jobs, and
     * "Lecturer" or "Student" leaves out the department the person actually
     * belongs to. The part that distinguishes them belongs in the label rather
     * than beside it, so the chip in the top bar says who is signed in rather
     * than only what kind of row they are.
     *
     * Not used by the accounts listing, which already gives role and
     * department their own columns, nor by the inbox, where everyone in a
     * conversation shares a department and the prefix would only repeat
     * itself. This is for the places that describe one person: the top bar,
     * the sidebar, their profile and the help page.
     */
    public function roleLabel(): string
    {
        // "SPT". Read through the enum but falling back to the raw column, so
        // a department that is not a known case still reads as itself.
        $department = $this->departmentEnum()?->value ?? $this->department;

        if (! $this->isAdmin()) {
            $role = __(ucfirst($this->role));

            // "SPT Lecturer", "PE Student". An account belonging to no
            // department has nothing to add, so the bare role stands.
            //
            // Composed through a pattern rather than concatenated: Malay puts
            // the qualifier after the noun ("Pelajar SPT"), so the order has
            // to be something a translation can change.
            return $department
                ? __(':department :role', ['department' => $department, 'role' => $role])
                : $role;
        }

        if ($this->isDepartmentAdmin()) {
            return __(':department :role', [
                'department' => $department,
                'role' => __('Admin'),
            ]);
        }

        return match ($this->adminScope()) {
            \App\Enums\AdminScope::System => __('System Admin'),
            \App\Enums\AdminScope::AllDepartments => __('Central Admin'),
            // An admin row with no scope at all: say the least that is true.
            default => __('Admin'),
        };
    }

    /**
     * Plural, title-cased role name — the heading each group of accounts sits
     * under on the admin accounts screen.
     */
    public function roleGroupLabel(): string
    {
        return match ($this->role) {
            'admin'    => __('Administrators'),
            'lecturer' => __('Lecturers'),
            default    => __('Students'),
        };
    }

    /**
     * Each role gets its own colour. Students and lecturers previously shared
     * one grey pill, which is what made the three hard to tell apart at a
     * glance.
     */
    public function rolePillClasses(): string
    {
        return match ($this->role) {
            'admin'    => 'bg-amber-50 text-amber-700',
            'lecturer' => 'bg-violet-50 text-violet-700',
            default    => 'bg-slate-100 text-slate-600',
        };
    }

    /**
     * Sort order for grouping: students, then lecturers, then admins.
     * Written as a CASE so it works on SQLite without a lookup table.
     */
    public static function roleOrderSql(): string
    {
        return "case role when 'student' then 1 when 'lecturer' then 2 when 'admin' then 3 else 4 end";
    }

    public function rehabilitationPlan()
    {
        return $this->hasOne(\App\Models\RehabilitationPlan::class);
    }

    /**
     * The sitting that counts: the most recent one.
     *
     * Every screen that asks for "their profile" means this one -- the open
     * sitting while one is open, and otherwise the last thing they said.
     * Keeping the singular name is what let the questionnaire become a
     * history without any of those screens changing.
     */
    public function psychologicalProfile()
    {
        return $this->hasOne(\App\Models\PsychologicalProfile::class)->latestOfMany();
    }

    /** Reads of this person's profile, newest first. */
    public function profileAccesses()
    {
        return $this->hasMany(\App\Models\ProfileAccess::class, 'subject_id')->latest();
    }

    public function caseFile()
    {
        return $this->hasOne(\App\Models\CaseFile::class);
    }

    /** Every sitting, newest first. */
    public function psychologicalProfiles()
    {
        return $this->hasMany(\App\Models\PsychologicalProfile::class)->orderByDesc('id');
    }

    /** The finished sittings only, oldest first, for showing a direction. */
    public function completedProfiles()
    {
        return $this->hasMany(\App\Models\PsychologicalProfile::class)
            ->whereNotNull('completed_at')
            ->orderBy('id');
    }

    /**
     * Whether this lecturer teaches that student.
     *
     * The access rule for a psychological profile, and deliberately narrower
     * than the department: a profile is read by the counsellor working with
     * the person, not by everyone who happens to share a department code
     * with them. A lecturer teaching none of their modules has no business
     * in it.
     */
    public function teaches(User $student): bool
    {
        if (! $this->isLecturer() || ! $student->isStudent()) {
            return false;
        }

        // A counsellor's caseload is everybody. That is the job: they are
        // not teaching these people, they are planning for them.
        if ($this->isCounsellor()) {
            return true;
        }

        return \App\Models\Enrollment::query()
            ->where('user_id', $student->id)
            ->whereIn('course_id', $this->taughtCourses()->select('id'))
            ->exists();
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'enrollments');
    }

    public function taughtCourses()
    {
        return $this->hasMany(Course::class, 'lecturer_id');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    /**
     * The chats this user is in. Membership is the access rule for a
     * conversation, so this relation is what Conversation::scopeForUser()
     * filters on.
     */
    public function conversations()
    {
        return $this->belongsToMany(Conversation::class)
            ->withPivot('last_read_at')
            ->withTimestamps();
    }
}