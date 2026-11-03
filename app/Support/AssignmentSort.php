<?php

namespace App\Support;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * Ordering a module's assignments for the student looking at them.
 *
 * The same job GradeSort does for the two gradebooks, and for the same reason:
 * the list is already loaded and small, and the key that matters — where this
 * student stands on each assignment — is derived rather than stored, so it
 * cannot be an ORDER BY.
 *
 * The default groups by status instead of flattening, because "ordered by
 * status" is only legible if the boundaries are visible. The flat orders are
 * there for the other questions a student asks of the same list: what is due
 * next, what was set most recently, and where something is by name.
 */
class AssignmentSort
{
    /** What needs doing, which is why a student opens this tab. */
    public const DEFAULT = 'status';

    public const OPTIONS = [
        'status'   => 'What needs doing',
        'due'      => 'Due date (soonest)',
        'due_desc' => 'Due date (latest)',
        'recent'   => 'Recently posted',
        'title'    => 'Title (A–Z)',
    ];

    public static function from(?string $requested): string
    {
        return array_key_exists((string) $requested, self::OPTIONS) ? (string) $requested : self::DEFAULT;
    }

    public static function groupsBy(string $sort): bool
    {
        return $sort === 'status';
    }

    /**
     * This student's submissions keyed by the assignment they belong to, which
     * is the shape every method here wants.
     *
     * @param  Collection<int, Submission>  $submissions
     * @return Collection<int, Submission>
     */
    public static function index(Collection $submissions): Collection
    {
        return $submissions->keyBy('assignment_id');
    }

    /**
     * @param  Collection<int, Assignment>  $assignments
     * @param  Collection<int, Submission>  $mine  keyed by assignment_id
     * @return Collection<int, Assignment>
     */
    public static function apply(Collection $assignments, Collection $mine, string $sort): Collection
    {
        return match ($sort) {
            'due' => $assignments->sortBy(fn (Assignment $a) => $a->due_date)->values(),

            'due_desc' => $assignments->sortByDesc(fn (Assignment $a) => $a->due_date)->values(),

            'recent' => $assignments->sortByDesc('created_at')->values(),

            'title' => $assignments->sortBy(fn (Assignment $a) => mb_strtolower($a->title))->values(),

            // Status order, flattened. Used when something still wants one
            // list — the group headings are the view's job, not this one's.
            default => $assignments
                ->sortBy(fn (Assignment $a) => [
                    self::statusOf($a, $mine)->rank(),
                    self::withinGroupKey($a, $mine),
                ])
                ->values(),
        };
    }

    /**
     * The list as the page renders it, whichever order was asked for.
     *
     * One shape for both: a flat order is a single group with no heading, so
     * the view never needs to know which mode it is in.
     *
     * @param  Collection<int, Assignment>  $assignments
     * @param  Collection<int, Submission>  $mine  keyed by assignment_id
     * @return Collection<int, array{status: ?AssignmentStatus, assignments: Collection<int, Assignment>}>
     */
    public static function groups(Collection $assignments, Collection $mine, string $sort): Collection
    {
        if (self::groupsBy($sort)) {
            return self::grouped($assignments, $mine);
        }

        return collect([[
            'status' => null,
            'assignments' => self::apply($assignments, $mine, $sort),
        ]])->filter(fn (array $group) => $group['assignments']->isNotEmpty())->values();
    }

    /**
     * The same order, split at the status boundaries.
     *
     * Empty groups are dropped rather than shown as a heading with nothing
     * under it, so a student with everything handed in sees two groups and not
     * four.
     *
     * @param  Collection<int, Assignment>  $assignments
     * @param  Collection<int, Submission>  $mine  keyed by assignment_id
     * @return Collection<int, array{status: AssignmentStatus, assignments: Collection<int, Assignment>}>
     */
    public static function grouped(Collection $assignments, Collection $mine): Collection
    {
        return collect(AssignmentStatus::cases())
            ->sortBy(fn (AssignmentStatus $s) => $s->rank())
            ->map(fn (AssignmentStatus $status) => [
                'status' => $status,
                'assignments' => $assignments
                    ->filter(fn (Assignment $a) => self::statusOf($a, $mine) === $status)
                    ->sortBy(fn (Assignment $a) => self::withinGroupKey($a, $mine))
                    ->values(),
            ])
            ->filter(fn (array $group) => $group['assignments']->isNotEmpty())
            ->values();
    }

    /**
     * @param  Collection<int, Submission>  $mine  keyed by assignment_id
     */
    public static function statusOf(Assignment $assignment, Collection $mine): AssignmentStatus
    {
        return AssignmentStatus::of($assignment, $mine->get($assignment->id));
    }

    /**
     * Where an assignment sits inside its own group.
     *
     * Ongoing work reads forwards — the next thing due is the first thing you
     * see. The other three are all in the past, so they read backwards, newest
     * first, the way any other history would.
     *
     * @param  Collection<int, Submission>  $mine  keyed by assignment_id
     */
    private static function withinGroupKey(Assignment $assignment, Collection $mine): int
    {
        $due = $assignment->due_date?->getTimestamp() ?? 0;

        return self::statusOf($assignment, $mine) === AssignmentStatus::Ongoing ? $due : -$due;
    }
}
