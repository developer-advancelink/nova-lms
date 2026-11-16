<?php

namespace App\Models;

use App\Support\GradeScale;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $fillable = [
        'assignment_id',
        'user_id',
        'file_url',
        'original_name',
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

    public function hasFile(): bool
    {
        return filled($this->file_url);
    }

    /**
     * Lower-case extension of the stored file, or null.
     */
    public function extension(): ?string
    {
        if (! $this->file_url) {
            return null;
        }

        $ext = strtolower(pathinfo($this->file_url, PATHINFO_EXTENSION));

        return $ext === '' ? null : $ext;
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
