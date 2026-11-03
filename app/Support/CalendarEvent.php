<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * One thing on the calendar, whatever table it came from.
 *
 * Assignments are rows with a due date; classes are weekly schedule rows that
 * have no dates at all until you pick a month and work out which days they
 * land on. Flattening both into this shape is what lets the grid, the agenda
 * panel and the type filter treat them the same.
 */
class CalendarEvent
{
    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly int $courseId,
        public readonly string $courseCode,
        public readonly Carbon $at,
    ) {
    }

    public function isAssignment(): bool
    {
        return $this->type === 'assignment';
    }

    public function typeLabel(): string
    {
        return CalendarFilter::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
