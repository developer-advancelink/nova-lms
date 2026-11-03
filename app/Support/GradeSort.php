<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * Ordering for the two gradebooks.
 *
 * They answer different questions, so they get different options. A lecturer
 * opens grades to find who still needs marking, or to see the spread; a
 * student opens them to see how they did and what is still outstanding.
 *
 * Sorting is done in PHP rather than SQL because both lists are already loaded
 * and small — one module's students, one student's submissions — and because
 * the interesting keys (percentage, graded-or-not) are derived on the model
 * rather than stored.
 */
class GradeSort
{
    /** Who still needs marking, which is the lecturer's usual reason to look. */
    public const LECTURER_DEFAULT = 'name';

    public const LECTURER_OPTIONS = [
        'name'      => 'Student name (A–Z)',
        'name_desc' => 'Student name (Z–A)',
        'highest'   => 'Highest score first',
        'lowest'    => 'Lowest score first',
        'ungraded'  => 'Needs grading first',
    ];

    public const STUDENT_DEFAULT = 'recent';

    public const STUDENT_OPTIONS = [
        'recent'     => 'Most recent first',
        'assignment' => 'Assignment (A–Z)',
        'highest'    => 'Highest grade first',
        'lowest'     => 'Lowest grade first',
        'pending'    => 'Awaiting a grade first',
    ];

    /**
     * Read a sort key from the request, falling back to the default rather
     * than trusting whatever arrived.
     *
     * @param  array<string, string>  $options
     */
    public static function from(?string $requested, array $options, string $default): string
    {
        return array_key_exists((string) $requested, $options) ? (string) $requested : $default;
    }

    /**
     * Order a module's students for one assignment's marking table.
     *
     * Ungraded students sort last for both score orders: they have no score,
     * so putting them at either extreme would read as a result they have not
     * been given. "Needs grading" is the option for finding them.
     *
     * @param  Collection<int, \App\Models\User>  $students
     * @return Collection<int, \App\Models\User>
     */
    public static function students(Collection $students, Assignment $assignment, string $sort): Collection
    {
        $scoreOf = function ($student) use ($assignment): ?float {
            $submission = $assignment->submissions->firstWhere('user_id', $student->id);

            return $submission?->hasScore() ? $submission->percentage() : null;
        };

        return match ($sort) {
            'name_desc' => $students->sortByDesc('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),

            'highest' => $students
                ->sortBy(fn ($s) => [$scoreOf($s) === null, -($scoreOf($s) ?? 0)])
                ->values(),

            'lowest' => $students
                ->sortBy(fn ($s) => [$scoreOf($s) === null, $scoreOf($s) ?? 0])
                ->values(),

            'ungraded' => $students
                ->sortBy(fn ($s) => [$scoreOf($s) !== null, mb_strtolower($s->name)])
                ->values(),

            default => $students->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        };
    }

    /**
     * Order one student's own submissions.
     *
     * @param  Collection<int, Submission>  $submissions
     * @return Collection<int, Submission>
     */
    public static function submissions(Collection $submissions, string $sort): Collection
    {
        // A submission marked before scores existed still has a letter, so
        // "graded" means either, and the sort key falls back to the letter's
        // band rather than treating it as ungraded.
        $scoreOf = fn (Submission $s): ?float => $s->hasScore()
            ? $s->percentage()
            : ($s->grade ? 0.0 : null);

        return match ($sort) {
            'assignment' => $submissions
                ->sortBy(fn (Submission $s) => mb_strtolower($s->assignment?->title ?? ''))
                ->values(),

            'highest' => $submissions
                ->sortBy(fn (Submission $s) => [$scoreOf($s) === null, -($scoreOf($s) ?? 0)])
                ->values(),

            'lowest' => $submissions
                ->sortBy(fn (Submission $s) => [$scoreOf($s) === null, $scoreOf($s) ?? 0])
                ->values(),

            'pending' => $submissions
                ->sortBy(fn (Submission $s) => [
                    $s->letterGrade() !== null,
                    mb_strtolower($s->assignment?->title ?? ''),
                ])
                ->values(),

            // Most recent first, by whichever timestamp the row actually has.
            default => $submissions
                ->sortByDesc(fn (Submission $s) => $s->submitted_at ?? $s->created_at)
                ->values(),
        };
    }
}
