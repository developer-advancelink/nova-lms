<?php

namespace App\Enums;

/**
 * Recorded for one reason: which of the two portraits an account shows.
 *
 * Nothing else in NOVA reads it — not a permission, not a query, not a
 * listing. It is nullable on purpose and the app is expected to run with it
 * unset, in which case the drawn placeholder in partials/avatar.blade.php
 * stands in. Any future use beyond the picture should be a deliberate
 * decision rather than something that quietly grows out of this column.
 */
enum Gender: string
{
    case Female = 'female';
    case Male = 'male';

    /**
     * Values for Rule::in() and the admin form's allow-list.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Female => __('Female'),
            self::Male => __('Male'),
        };
    }

    /**
     * Path to this portrait, relative to public/ — pass it through asset().
     */
    public function avatar(): string
    {
        return match ($this) {
            self::Female => 'images/avatars/avatar-female.png',
            self::Male => 'images/avatars/avatar-male.png',
        };
    }

    /**
     * Resolve a stored string to a case, or null if it is absent or not one
     * of ours. Null is a normal state here, not an error.
     */
    public static function tryFromValue(?string $value): ?self
    {
        return $value === null ? null : self::tryFrom($value);
    }
}
