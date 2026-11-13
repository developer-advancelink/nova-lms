<?php

namespace App\Support;

use App\Models\Course;

/**
 * Builds the module tab's outline: weeks in teaching order, and within each
 * week the items grouped by type.
 *
 * Course materials and assignments live in separate tables but both now carry a
 * `week`, so they are merged here into one ordered structure rather than being
 * shown as two disconnected lists.
 */
class ModuleOutline
{
    /**
     * Type ordering and display labels. Materials come before the deliverables
     * they support, so assignments close each week.
     */
    public const TYPES = [
        'slides'     => 'Lecture Slides',
        'tutorial'   => 'Tutorials',
        'notes'      => 'Notes',
        'assignment' => 'Assignments',
    ];

    /** Bucket for items with no week set. */
    public const UNSCHEDULED = 'Unscheduled';

    /**
     * @return array<string, array<string, array<int, object>>>
     *         week label => type key => items
     */
    public static function forCourse(Course $course): array
    {
        $items = collect();

        foreach ($course->materials as $material) {
            $items->push((object) [
                'week'  => static::normaliseWeek($material->week),
                'type'  => static::normaliseType($material->type),
                'model' => $material,
                'kind'  => 'material',
            ]);
        }

        foreach ($course->assignments as $assignment) {
            $items->push((object) [
                'week'  => static::normaliseWeek($assignment->week),
                'type'  => 'assignment',
                'model' => $assignment,
                'kind'  => 'assignment',
            ]);
        }

        $byWeek = $items->groupBy('week');

        // Weeks in numeric order where they are numbered, then anything else
        // alphabetically, with the unscheduled bucket always last.
        $weekKeys = $byWeek->keys()
            ->sortBy(fn ($week) => [
                $week === static::UNSCHEDULED ? 1 : 0,
                static::weekNumber($week) ?? PHP_INT_MAX,
                $week,
            ])
            ->values();

        $outline = [];

        foreach ($weekKeys as $week) {
            $grouped = [];

            // Iterate TYPES, not the data, so every week lists its types in the
            // same order and empty types simply do not appear.
            foreach (array_keys(static::TYPES) as $type) {
                $ofType = $byWeek[$week]->where('type', $type)->values();

                if ($ofType->isNotEmpty()) {
                    $grouped[$type] = $ofType->all();
                }
            }

            $outline[$week] = $grouped;
        }

        return $outline;
    }

    /**
     * "1" and "Week 1" are the same week. Labels are normalised so they group
     * together instead of producing two blocks.
     */
    public static function normaliseWeek(?string $week): string
    {
        $week = trim((string) $week);

        if ($week === '') {
            return static::UNSCHEDULED;
        }

        $n = static::weekNumber($week);

        return $n === null ? $week : "Week {$n}";
    }

    /**
     * Leading integer in a week label, or null when it has none.
     */
    public static function weekNumber(string $week): ?int
    {
        return preg_match('/(\d+)/', $week, $m) ? (int) $m[1] : null;
    }

    /**
     * Fall back to 'notes' for any legacy or unexpected type value, so nothing
     * silently vanishes from the outline.
     */
    public static function normaliseType(?string $type): string
    {
        $type = strtolower(trim((string) $type));

        return array_key_exists($type, static::TYPES) && $type !== 'assignment'
            ? $type
            : 'notes';
    }

    /**
     * The heading a week group is drawn under.
     *
     * Separate from normaliseWeek, which produces the KEY: the key groups
     * and sorts the outline and has to stay stable in any language, while
     * this is only ever read by a person.
     */
    public static function weekLabel(string $week): string
    {
        if ($week === static::UNSCHEDULED) {
            return __('Unscheduled');
        }

        $n = static::weekNumber($week);

        return $n === null ? $week : __('Week :number', ['number' => $n]);
    }

    public static function label(string $type): string
    {
        // Translated here rather than in TYPES: a const is built once, at
        // compile time, long before a locale has been chosen.
        return __(static::TYPES[$type] ?? ucfirst($type));
    }
}
