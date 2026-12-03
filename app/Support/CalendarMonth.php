<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the calendar's events for a given filter.
 *
 * Two sources with very different shapes. Assignments are already dated, so
 * they are a query. Classes are weekly — a day name and a time, no dates — so
 * the occurrences inside the month have to be worked out here. Thirty-one days
 * against a handful of schedule rows is cheap enough to do in PHP, and it keeps
 * the recurrence rule in one readable place instead of in SQL.
 */
class CalendarMonth
{
    public function __construct(private CalendarFilter $filter)
    {
    }

    /**
     * Everything falling inside the filter's month, for the grid.
     *
     * The grid and the agenda ask for different kinds when the user has
     * chosen none, so each says which it wants rather than both reading one
     * answer off the filter.
     *
     * @return Collection<int, CalendarEvent>
     */
    public function events(): Collection
    {
        $start = $this->filter->month->copy()->startOfMonth();
        $end = $this->filter->month->copy()->endOfMonth();
        $types = $this->filter->gridTypes();

        return $this->assignmentsBetween($start, $end, $types)
            ->concat($this->classesBetween($start, $end, $types))
            ->sortBy(fn (CalendarEvent $e) => $e->at->getTimestamp())
            ->values();
    }

    /**
     * What is coming up, from now forward, for the side panel. Not tied to the
     * month being shown: paging back to March should not empty it.
     *
     * Deadlines are seated first and classes only fill what is left. Taking the
     * next six events by time alone would be wrong: a class repeats every week
     * and cannot be missed, so two of them per week would push every deadline
     * out of a panel whose whole point is the things you can miss.
     *
     * @return Collection<int, CalendarEvent>
     */
    public function agenda(int $limit = 6): Collection
    {
        $from = Carbon::now();
        // Far enough ahead to fill the panel with weekly classes, and bounded
        // so an empty calendar cannot loop forever.
        $to = $from->copy()->addDays(60);
        $types = $this->filter->agendaTypes();

        $deadlines = $this->assignmentsBetween($from, $to, $types)
            ->sortBy(fn (CalendarEvent $e) => $e->at->getTimestamp())
            ->take($limit);

        $classes = $this->classesBetween($from, $to, $types)
            ->sortBy(fn (CalendarEvent $e) => $e->at->getTimestamp())
            ->take(max(0, $limit - $deadlines->count()));

        return $deadlines->concat($classes)
            ->sortBy(fn (CalendarEvent $e) => $e->at->getTimestamp())
            ->values();
    }

    /**
     * @param  array<int, string>  $types  the kinds the calling view wants
     * @return Collection<int, CalendarEvent>
     */
    private function assignmentsBetween(Carbon $start, Carbon $end, array $types): Collection
    {
        if (! in_array('assignment', $types, true)) {
            return collect();
        }

        return $this->filter->apply(Assignment::with('course'))
            ->whereBetween('due_date', [$start, $end])
            ->get()
            ->map(fn (Assignment $a) => new CalendarEvent(
                type: 'assignment',
                title: $a->title,
                courseId: $a->course_id,
                courseCode: $a->course?->code ?? '',
                at: $a->due_date,
            ));
    }

    /**
     * Expands every weekly schedule into the occurrences inside the window.
     *
     * Bounded by the module's own start and end dates. A schedule is a
     * recurrence rule with no end of its own, so without this a class would
     * repeat forever in both directions and the calendar would show lessons in
     * months when the module was not running. Assignments need no equivalent:
     * a due date is a date somebody chose, not a rule.
     *
     * @param  array<int, string>  $types  the kinds the calling view wants
     * @return Collection<int, CalendarEvent>
     */
    private function classesBetween(Carbon $start, Carbon $end, array $types): Collection
    {
        if (! in_array('class', $types, true)) {
            return collect();
        }

        $schedules = $this->filter->apply(Schedule::with('course'))->get();

        if ($schedules->isEmpty()) {
            return collect();
        }

        // Precomputed per schedule: copy() because these are the model's own
        // Carbon instances and startOfDay() mutates in place.
        $runs = $schedules->mapWithKeys(fn (Schedule $s) => [$s->id => [
            'weekday' => strtolower(trim((string) $s->day)),
            'from'    => $s->course?->start_date?->copy()->startOfDay(),
            'until'   => $s->course?->end_date?->copy()->endOfDay(),
        ]]);

        $events = collect();

        for ($day = $start->copy()->startOfDay(); $day->lte($end); $day->addDay()) {
            $weekday = strtolower($day->format('l'));

            foreach ($schedules as $schedule) {
                $run = $runs[$schedule->id];

                if ($run['weekday'] !== $weekday) {
                    continue;
                }

                $at = $this->at($day, $schedule->time);

                // The window can start mid-day — an agenda must not show this
                // morning's class as still to come.
                if ($at->lt($start) || $at->gt($end)) {
                    continue;
                }

                if (($run['from'] && $at->lt($run['from'])) || ($run['until'] && $at->gt($run['until']))) {
                    continue;
                }

                $events->push(new CalendarEvent(
                    type: 'class',
                    title: $schedule->title,
                    courseId: $schedule->course_id,
                    courseCode: $schedule->course?->code ?? '',
                    at: $at,
                ));
            }
        }

        return $events;
    }

    /**
     * A schedule's time is a clock time, not a date. A malformed one puts the
     * class at midnight rather than taking the whole calendar down.
     */
    private function at(Carbon $day, ?string $time): Carbon
    {
        try {
            $clock = Carbon::parse((string) $time);
        } catch (\Throwable) {
            return $day->copy()->startOfDay();
        }

        return $day->copy()->setTime($clock->hour, $clock->minute, $clock->second);
    }
}
