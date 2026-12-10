<?php

namespace App\Enums;

/**
 * How far an admin's authority reaches.
 *
 * `users.department` alone could only ever express two kinds of admin — one
 * department, or none — so a third kind that runs BOTH departments needs its
 * own column. This is it.
 *
 * The two columns divide the work cleanly: `admin_scope` says what kind of
 * admin someone is, and `users.department` says which department, read only
 * when the scope is OwnDepartment. For every other role `admin_scope` is null
 * and means nothing.
 */
enum AdminScope: string
{
    /** Admin accounts and system totals. No department content at all. */
    case System = 'system';

    /** Full management of every department. */
    case AllDepartments = 'all';

    /** Full management of the one department in users.department. */
    case OwnDepartment = 'department';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::System => __('System administrator'),
            self::AllDepartments => __('Central administrator'),
            self::OwnDepartment => __('One department'),
        };
    }

    /**
     * What the account holder will actually be able to do, spelled out for
     * whoever is filling in the form.
     */
    public function description(): string
    {
        return match ($this) {
            self::System => __('Manages admin accounts and sees system totals. No students, lecturers or modules.'),
            self::AllDepartments => __('Full management of every department — accounts, modules and rosters.'),
            self::OwnDepartment => __('Full management of one department only.'),
        };
    }

    /**
     * The short badge used in listings.
     *
     * "Central" rather than "All departments": the account list already has a
     * department filter whose first option is the words "All departments", and
     * two controls on one screen cannot mean different things by the same
     * phrase.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::System => __('System'),
            self::AllDepartments => __('Central'),
            self::OwnDepartment => __('Department'),
        };
    }

    public function pillClasses(): string
    {
        return match ($this) {
            self::System => 'bg-slate-100 text-slate-700',
            self::AllDepartments => 'bg-violet-50 text-violet-700',
            self::OwnDepartment => 'bg-[var(--surface)] text-[var(--brand)]',
        };
    }

    public static function tryFromValue(?string $value): ?self
    {
        return $value === null ? null : self::tryFrom($value);
    }
}
