<?php

namespace App\Enums;

use App\Models\Assignment;
use App\Models\Submission;

/**
 * Where one student stands on one assignment.
 *
 * Not a stored column: it is the pair (is there a submission, is it marked)
 * crossed with the due date, and all three of those already live elsewhere.
 * Storing it would mean a status that could fall out of step with the
 * submission it describes, and a nightly job to age Ongoing into NotSubmitted.
 *
 * The student course page showed three different answers to this question
 * before — the module tab read the submission, while the assignments tab and
 * the home card only knew whether the due date had passed, so an assignment
 * that had been handed in still read as "Closed". This is the one answer all
 * of them now ask for.
 */
enum AssignmentStatus: string
{
    /** Nothing handed in, still open. The only one that needs doing. */
    case Ongoing = 'ongoing';

    /** Nothing handed in and the due date has gone. */
    case NotSubmitted = 'not_submitted';

    /** Handed in, waiting on the lecturer. */
    case Submitted = 'submitted';

    /** Handed in and marked. */
    case Graded = 'graded';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The status of one assignment for the student whose submission this is.
     *
     * $submission is whatever that student has for this assignment, or null if
     * they have nothing. A row with no mark still counts as handed in: the
     * lecturer creates one when marking, and a student creates one when
     * submitting, so its existence is the fact that matters here.
     */
    public static function of(Assignment $assignment, ?Submission $submission): self
    {
        if ($submission !== null) {
            // letterGrade() covers both a score and a letter typed before
            // scores existed, so neither kind of marked work reads as pending.
            return $submission->letterGrade() !== null ? self::Graded : self::Submitted;
        }

        return $assignment->due_date?->isPast() ? self::NotSubmitted : self::Ongoing;
    }

    /**
     * Where this sits when the list is ordered by what needs doing.
     *
     * Ongoing first because it is the only one a student can still act on;
     * then what they missed, which they may still need to raise with a
     * lecturer; then work already handed in, where there is nothing to do but
     * wait; and finally what is finished.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Ongoing => 0,
            self::NotSubmitted => 1,
            self::Submitted => 2,
            self::Graded => 3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Ongoing => __('Ongoing'),
            self::NotSubmitted => __('Not submitted'),
            self::Submitted => __('Submitted'),
            self::Graded => __('Graded'),
        };
    }

    /**
     * The heading above its group, which says how many as well as which.
     */
    public function groupLabel(int $count): string
    {
        return $this->label().' · '.$count;
    }

    /**
     * Amber for what is still to do, rose for what was missed, navy for work
     * handed in and waiting, emerald for what is finished.
     */
    public function pillClasses(): string
    {
        return match ($this) {
            self::Ongoing => 'text-amber-700 bg-amber-50 border-amber-200',
            self::NotSubmitted => 'text-rose-700 bg-rose-50 border-rose-200',
            self::Submitted => 'text-[var(--brand)] bg-[var(--surface)] border-[var(--line)]',
            self::Graded => 'text-emerald-700 bg-emerald-50 border-emerald-200',
        };
    }

    /** The bar down the side of a group heading, in the same colours. */
    public function accentClasses(): string
    {
        return match ($this) {
            self::Ongoing => 'bg-amber-400',
            self::NotSubmitted => 'bg-rose-400',
            self::Submitted => 'bg-[var(--brand)]',
            self::Graded => 'bg-emerald-400',
        };
    }

    public static function tryFromValue(?string $value): ?self
    {
        return $value === null || $value === '' ? null : self::tryFrom($value);
    }
}
