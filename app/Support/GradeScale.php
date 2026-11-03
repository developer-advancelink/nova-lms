<?php

namespace App\Support;

/**
 * The letter-grade bands, in one place.
 *
 * A grade is derived from a percentage rather than typed, so a letter can
 * always be traced back to a score — which is the whole point of recording the
 * numeric marks. Adjust the bands here and every screen follows.
 */
class GradeScale
{
    /**
     * Lower bound (inclusive) of each band, highest first.
     *
     * @var array<string, float>
     */
    public const BANDS = [
        'A'  => 80,
        'A-' => 75,
        'B+' => 70,
        'B'  => 65,
        'B-' => 60,
        'C+' => 55,
        'C'  => 50,
        'D'  => 40,
        'F'  => 0,
    ];

    /**
     * The letter for a percentage, or null if there is nothing to grade.
     */
    public static function letterFor(?float $percentage): ?string
    {
        if ($percentage === null) {
            return null;
        }

        foreach (self::BANDS as $letter => $floor) {
            if ($percentage >= $floor) {
                return $letter;
            }
        }

        return 'F';
    }

    /**
     * Tailwind classes for a grade pill — green through red, so a lecturer can
     * scan a column of grades without reading each one.
     */
    public static function pillClasses(?string $letter): string
    {
        return match (true) {
            $letter === null                          => 'bg-slate-100 text-slate-500',
            in_array($letter, ['A', 'A-'], true)      => 'bg-emerald-50 text-emerald-700',
            in_array($letter, ['B+', 'B', 'B-'], true) => 'bg-sky-50 text-sky-700',
            in_array($letter, ['C+', 'C'], true)      => 'bg-amber-50 text-amber-700',
            $letter === 'D'                           => 'bg-orange-50 text-orange-700',
            default                                   => 'bg-rose-50 text-rose-700',
        };
    }

    /**
     * A human summary of the bands, for the grading screen's legend.
     */
    public static function legend(): string
    {
        $parts = [];
        foreach (self::BANDS as $letter => $floor) {
            $parts[] = "{$letter} ≥ {$floor}%";
        }

        return implode(' · ', array_slice($parts, 0, -1)).' · F below 40%';
    }
}
