<?php

namespace App\Models;

use App\Enums\AudienceRole;
use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An announcement and the audience it reaches.
 *
 * Three audiences, told apart by what is set rather than by a scope column
 * that could disagree with the foreign keys:
 *
 *   course_id set                  that course's students and lecturer
 *   course_id null, department set everyone in that department
 *   both null                      everyone
 *
 * Either of the wider two can then be narrowed to staff or to students by
 * `audience_role`, which says WHO in an audience hears it where `department`
 * says which audience. Null is no restriction, which is what every row meant
 * before the column existed. See App\Enums\AudienceRole.
 *
 * scopeVisibleTo() is the single predicate for reading one, the same way
 * Course::scopeVisibleTo() is for modules. Who may POST which is a separate
 * question, answered by AdminDirectory::announcementAudiences().
 */
class Announcement extends Model
{
    protected $fillable = ['course_id', 'department', 'audience_role', 'posted_by', 'title', 'body'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Audience
    |--------------------------------------------------------------------------
    */

    public function isSystemWide(): bool
    {
        return $this->course_id === null && $this->department === null;
    }

    public function isDepartmentWide(): bool
    {
        return $this->course_id === null && $this->department !== null;
    }

    public function isForACourse(): bool
    {
        return $this->course_id !== null;
    }

    public function audienceRole(): ?AudienceRole
    {
        return AudienceRole::tryFromValue($this->audience_role);
    }

    public function isNarrowedByRole(): bool
    {
        return $this->audienceRole() !== null;
    }

    /**
     * Whether this reaches one person's role.
     *
     * The audience itself is a query concern — scopeVisibleTo() answers it
     * against enrolments and departments — so this covers only the role.
     */
    public function reachesRoleOf(User $user): bool
    {
        return $this->audienceRole()?->reaches($user->role) ?? true;
    }

    /**
     * Who this reaches, for a badge beside it.
     */
    public function audienceLabel(): string
    {
        if ($this->isForACourse()) {
            return $this->course?->code ?? __('Module');
        }

        // A department code is the department's own name for itself and is
        // left alone; only the words around it turn over.
        $audience = $this->isSystemWide()
            ? __('Everyone')
            : (Department::tryFromValue($this->department)?->value ?? $this->department);

        $role = $this->audienceRole();

        if ($role === null) {
            return $audience;
        }

        // "Everyone, staff" contradicts itself: once a system-wide notice is
        // narrowed, the role IS the audience.
        return $this->isSystemWide()
            ? __('All :role', ['role' => $role->shortLabel()])
            : __(':audience · :role', ['audience' => $audience, 'role' => $role->shortLabel()]);
    }

    /**
     * Restrict a query to the announcements this user may read.
     *
     * Fails closed for guests. Everyone else gets the system-wide ones, their
     * own department's, and any for a course they can see — which reuses
     * Course::visibleTo() rather than restating enrolment and ownership here.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        // The audience: everyone, a department they belong to, or a course
        // they can see.
        $query->where(function (Builder $q) use ($user) {
            // System-wide: no course, no department.
            $q->where(fn (Builder $w) => $w->whereNull('course_id')->whereNull('department'));

            if ($user->department !== null) {
                $q->orWhere(fn (Builder $w) => $w
                    ->whereNull('course_id')
                    ->where('department', $user->department));
            }

            // An admin who runs every department reads both departments' too.
            if ($user->overseesAllDepartments()) {
                $q->orWhere(fn (Builder $w) => $w
                    ->whereNull('course_id')
                    ->whereNotNull('department'));
            }

            $q->orWhereIn('course_id', Course::visibleTo($user)->select('id'));
        });

        // ...and then the role, where the notice narrowed it at all. Course
        // announcements never set one, so they are untouched by this.
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('audience_role');

            // Derived from the enum rather than restated, so "staff" means the
            // same here as it does on the badge and on the form.
            foreach (AudienceRole::cases() as $role) {
                if ($role->reaches($user->role)) {
                    $q->orWhere('audience_role', $role->value);
                }
            }
        });
    }

    /**
     * The ones an admin may withdraw: the wider announcements inside their
     * reach. Course announcements belong to the lecturer who posted them and
     * are managed on the course page.
     */
    public function scopeManageableBy(Builder $query, User $admin): Builder
    {
        $query->whereNull('course_id');

        if ($admin->isSuperAdmin()) {
            // System notices only — a department's announcements are its own.
            return $query->whereNull('department');
        }

        if ($admin->overseesAllDepartments()) {
            return $query->whereNotNull('department');
        }

        if ($admin->isDepartmentAdmin()) {
            return $query->where('department', $admin->department);
        }

        return $query->whereRaw('1 = 0');
    }
}
