<?php

namespace App\Enums;

/**
 * Who, within an announcement's audience, actually hears it.
 *
 * A second and narrower dimension than `announcements.department`: that column
 * says WHICH department a notice is addressed to, this one says WHO in it. A
 * null `audience_role` means no restriction — everyone the audience already
 * covers, which is what every announcement meant before this existed.
 *
 * The two together are what stops admin announcements being one
 * undifferentiated channel. "SPT lecturers: marks due Friday" and "SPT
 * students: intake exercise moved" are both department notices, and without
 * this they would reach the same people and read identically.
 *
 * Staff deliberately covers admins as well as lecturers. A department's admins
 * run it, so a notice to the people teaching in it is theirs to read too.
 */
enum AudienceRole: string
{
    case Staff = 'staff';
    case Students = 'student';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The `users.role` values this reaches.
     *
     * Kept here rather than in a query so the badge, the model and the
     * visibility scope all agree on who "staff" means.
     *
     * @return array<int, string>
     */
    public function roles(): array
    {
        return match ($this) {
            self::Staff => ['lecturer', 'admin'],
            self::Students => ['student'],
        };
    }

    public function reaches(?string $role): bool
    {
        return $role !== null && in_array($role, $this->roles(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Staff => __('Staff only'),
            self::Students => __('Students only'),
        };
    }

    /** The short form for a badge beside an announcement. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Staff => __('Staff'),
            self::Students => __('Students'),
        };
    }

    /**
     * Spelled out on the form, because "staff" has to say that it includes
     * admins, and each has to say who is being left out.
     */
    public function hint(): string
    {
        return match ($this) {
            self::Staff => __('Lecturers and admins. Students will not see it.'),
            self::Students => __('Students. Lecturers and admins will not see it.'),
        };
    }

    public static function tryFromValue(?string $value): ?self
    {
        return $value === null || $value === '' ? null : self::tryFrom($value);
    }
}
