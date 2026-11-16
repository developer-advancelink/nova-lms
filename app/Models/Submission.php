<?php

namespace App\Models;

use App\Support\GradeScale;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    /**
     * Files one student may attach to one assignment.
     *
     * A ceiling rather than a considered limit: coursework arrives in a few
     * pieces, not fifty, and without one a single submission could fill the
     * disk a megabyte at a time.
     */
    public const MAX_FILES = 10;

    protected $fillable = [
        'assignment_id',
        'user_id',
        'score',
        'max_score',
        'grade',
        'feedback',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'score'        => 'decimal:2',
        'max_score'    => 'decimal:2',
    ];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function files()
    {
        return $this->hasMany(SubmissionFile::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Marks
    |--------------------------------------------------------------------------
    | `grade` is still stored, because it is what students see and what older
    | rows have. Where a score exists the letter is DERIVED from it, so the two
    | can never disagree; `grade` is only read directly for submissions marked
    | before scores existed.
    */

    /*
    |--------------------------------------------------------------------------
    | The work itself
    |--------------------------------------------------------------------------
    | A submission can exist without a file: rows predating uploads, and work
    | a lecturer collected in person and only recorded the mark for.
    */

    /**
     * Whether anything at all has been handed in.
     *
     * A submission can exist with no files: rows that predate uploads, and
     * work a lecturer collected in person and only recorded the mark for.
     */
    public function hasFiles(): bool
    {
        return $this->files()->exists();
    }

    /**
     * How many more files this submission will take.
     */
    public function remainingFileSlots(): int
    {
        return max(0, static::MAX_FILES - $this->files()->count());
    }

    /*
    |--------------------------------------------------------------------------
    | Lateness
    |--------------------------------------------------------------------------
    | Both the student's own page and the lecturer's grading row ask this, so
    | the comparison and the wording live here rather than in two views that
    | could drift apart.
    |
    | The assignment can be passed in. Every caller already has it loaded, and
    | reading it off the relation instead would be a query per row on a
    | grading screen listing a whole cohort.
    */

    public function isLate(?Assignment $assignment = null): bool
    {
        $due = ($assignment ?? $this->assignment)?->due_date;

        return $this->submitted_at !== null
            && $due !== null
            && $this->submitted_at->gt($due);
    }

    /**
     * How far past the deadline, as a duration — "3 days 4 hours".
     *
     * Absolute, so it does not read "3 days after", and capped at two parts:
     * minutes and seconds on a week-old submission only bury the number that
     * matters. Null when the work was on time.
     */
    public function lateness(?Assignment $assignment = null): ?string
    {
        if (! $this->isLate($assignment)) {
            return null;
        }

        $due = ($assignment ?? $this->assignment)->due_date;

        return $due->diffForHumans($this->submitted_at, [
            'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
            'parts' => 2,
        ]);
    }

    /**
     * Whether this is still the student's to replace.
     *
     * Open until it is marked. Once a score exists the mark refers to a
     * particular piece of work, and letting that work be swapped out
     * underneath it would leave the two describing different things.
     */
    public function isOpenToReplacement(): bool
    {
        return ! $this->hasScore();
    }

    public function hasScore(): bool
    {
        return $this->score !== null && $this->max_score !== null && (float) $this->max_score > 0;
    }

    /**
     * Score as a percentage, or null when this submission has no marks.
     */
    public function percentage(): ?float
    {
        if (! $this->hasScore()) {
            return null;
        }

        return round(((float) $this->score / (float) $this->max_score) * 100, 1);
    }

    /**
     * The letter: derived from the score when there is one, otherwise whatever
     * was typed before scores were recorded.
     */
    public function letterGrade(): ?string
    {
        return GradeScale::letterFor($this->percentage()) ?? $this->grade;
    }

    /**
     * "38 / 50" — the breakdown a lecturer validates against.
     */
    public function scoreLabel(): ?string
    {
        if (! $this->hasScore()) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $this->score, 2, '.', ''), '0'), '.')
            .' / '
            .rtrim(rtrim(number_format((float) $this->max_score, 2, '.', ''), '0'), '.');
    }

    public function gradePillClasses(): string
    {
        return GradeScale::pillClasses($this->letterGrade());
    }
}
