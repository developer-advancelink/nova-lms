<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The calendar's filter state, read once from the query string and then asked
 * for everything the screen needs.
 *
 * Two axes, both of them properties of the thing on the calendar: which module
 * it belongs to, and what kind of thing it is. There used to be a third —
 * upcoming / this week / overdue — but that filtered by date inside a view
 * whose whole job is already to show you a date, so it mostly just hid days
 * from the month you had navigated to.
 *
 * Filters live in the URL rather than in Alpine state for two reasons: the
 * month arrows are plain links, so client-side filtering would be thrown away
 * on every month change, and a filtered calendar is worth being able to
 * bookmark or paste to someone.
 *
 * The selected modules are intersected with the caller's visible ids before
 * anything is queried, so hand-editing ?courses[]= cannot widen what a user
 * sees past Course::visibleTo().
 */
class CalendarFilter
{
    /**
     * Event kind => label. Assignments come from the assignments table;
     * classes are the weekly schedule rows expanded by CalendarMonth.
     */
    public const TYPES = [
        'assignment' => 'Assignments',
        'class'      => 'Classes',
    ];

    private function __construct(
        public readonly Carbon $month,
        public readonly Collection $visibleIds,
        public readonly array $courseIds,
        public readonly array $types,
        public readonly string $search,
    ) {
    }

    /**
     * @param  Collection<int, int>  $visibleIds  the modules this user may see
     */
    public static function fromRequest(Request $request, Collection $visibleIds): self
    {
        return new self(
            month: static::monthFrom($request),
            visibleIds: $visibleIds,
            // array_values keeps the list contiguous; intersect is what makes
            // an invented course id a no-op rather than a leak.
            courseIds: array_values(array_intersect(
                array_map('intval', (array) $request->input('courses', [])),
                $visibleIds->all()
            )),
            types: array_values(array_intersect(
                (array) $request->input('types', []),
                array_keys(static::TYPES)
            )),
            search: trim((string) $request->input('q')),
        );
    }

    /**
     * A bad or missing ?month= falls back to this month rather than 500ing on
     * Carbon's parse failure.
     */
    private static function monthFrom(Request $request): Carbon
    {
        if ($request->filled('month')) {
            try {
                return Carbon::createFromFormat('Y-m', $request->input('month'))->startOfMonth();
            } catch (\Throwable) {
                // fall through
            }
        }

        return Carbon::now()->startOfMonth();
    }

    /**
     * The modules actually being queried: the selection, or everything visible
     * when nothing is selected.
     *
     * @return array<int, int>
     */
    public function effectiveCourseIds(): array
    {
        return $this->courseIds ?: $this->visibleIds->all();
    }

    public function hasCourse(int $id): bool
    {
        return in_array($id, $this->courseIds, true);
    }

    /**
     * What the month grid draws when nobody has chosen.
     *
     * Unlike modules, nothing selected does not mean everything here. A weekly
     * class is one row in the database and four or five chips in a month: a
     * grid drawing both kinds was three quarters timetable, and the handful of
     * things that can actually be missed were the ones left behind a "+1 more".
     * So the grid opens on deadlines, and classes are one chip away.
     *
     * @return array<int, string>
     */
    public function gridTypes(): array
    {
        return $this->types ?: ['assignment'];
    }

    /**
     * What the agenda panel draws when nobody has chosen: both.
     *
     * The panel is the one place a class is worth seeing by default, because
     * it appears there once, at its next occurrence, rather than once a week
     * forever.
     *
     * @return array<int, string>
     */
    public function agendaTypes(): array
    {
        return $this->types ?: array_keys(static::TYPES);
    }

    /** The grid is showing this kind and nothing else. */
    public function isOnlyType(string $type): bool
    {
        return $this->gridTypes() === [$type];
    }

    public function showsEveryType(): bool
    {
        return count($this->types) === count(static::TYPES);
    }

    public function isTypeSelected(string $type): bool
    {
        return in_array($type, $this->types, true);
    }

    public function isActive(): bool
    {
        return $this->courseIds !== [] || $this->narrowsType() || $this->search !== '';
    }

    /**
     * A type selection only counts as a filter when it leaves something out.
     * Asking for both kinds widens the grid past its default, so calling that
     * "filtered" would have the badge on precisely when least is hidden.
     */
    private function narrowsType(): bool
    {
        return $this->types !== [] && count($this->types) < count(static::TYPES);
    }

    /**
     * Module and title filters. The date window differs between the grid and
     * the agenda panel, and the type filter decides which sources are queried
     * at all, so neither is applied here.
     *
     * Both sources name their column `title`, which is why this can be one
     * method rather than one per table.
     */
    public function apply(Builder $query): Builder
    {
        $query->whereIn('course_id', $this->effectiveCourseIds());

        if ($this->search !== '') {
            // ESCAPE '!' rather than the usual backslash: SQLite gives LIKE
            // no escape character at all unless one is named, so without this
            // a search for "50%" or "part_1" would act as a wildcard. "!" is
            // portable across SQLite, MySQL and Postgres.
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $this->search);
            $query->whereRaw('title LIKE ? ESCAPE ?', ["%{$term}%", '!']);
        }

        return $query;
    }

    /**
     * The side panel's heading, which follows whichever types are showing so
     * it cannot promise deadlines while the grid shows only classes.
     */
    public function agendaHeading(): string
    {
        if ($this->types === ['assignment']) {
            return 'Upcoming Due Dates';
        }

        if ($this->types === ['class']) {
            return 'Upcoming Classes';
        }

        return 'Coming Up';
    }

    /*
    |--------------------------------------------------------------------------
    | Link building
    |--------------------------------------------------------------------------
    | Every control on the screen is a link that keeps the rest of the state, so
    | changing the month does not drop the filters and vice versa.
    */

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function url(array $overrides = []): string
    {
        $query = array_merge([
            'month'   => $this->month->format('Y-m'),
            'q'       => $this->search,
            'courses' => $this->courseIds,
            'types'   => $this->types,
        ], $overrides);

        // Drop empties so a cleared calendar has a clean URL.
        $query = array_filter($query, fn ($value) => $value !== '' && $value !== [] && $value !== null);

        return $query === [] ? url()->current() : url()->current().'?'.http_build_query($query);
    }

    public function monthUrl(Carbon|string $month): string
    {
        return $this->url(['month' => $month instanceof Carbon ? $month->format('Y-m') : $month]);
    }

    /**
     * Modules and types are both checkboxes, so each link toggles one and
     * leaves the others alone.
     */
    public function toggleCourseUrl(int $id): string
    {
        return $this->url(['courses' => $this->toggled($this->courseIds, $id)]);
    }

    public function toggleTypeUrl(string $type): string
    {
        return $this->url(['types' => $this->toggled($this->types, $type)]);
    }

    /**
     * @param  array<int, mixed>  $selected
     * @return array<int, mixed>
     */
    private function toggled(array $selected, mixed $value): array
    {
        return in_array($value, $selected, true)
            ? array_values(array_diff($selected, [$value]))
            : [...$selected, $value];
    }

    public function clearUrl(): string
    {
        return url()->current().'?'.http_build_query(['month' => $this->month->format('Y-m')]);
    }
}
