<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    protected $fillable = ['course_id', 'title', 'description', 'week', 'total_marks', 'due_date'];

    protected $casts = [
        'due_date' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function submissionByUser(int $userId)
    {
        return $this->submissions()->where('user_id', $userId)->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Week grouping
    |--------------------------------------------------------------------------
    | Assignments sit in the same week blocks as course materials on the module
    | tab, so they expose the same shape: a week label and a type.
    */

    /**
     * Assignments have one fixed type; materials vary. Both are grouped by it.
     */
    public function materialType(): string
    {
        return 'assignment';
    }

    /**
     * Marks total, falling back to 100 so a lecturer grading an assignment that
     * predates total_marks still gets a sensible denominator to adjust.
     */
    public function marksTotal(): int
    {
        return $this->total_marks ?? 100;
    }

    /**
     * Class average across graded submissions, as a percentage — the headline
     * number for checking a cohort's marks look right.
     */
    public function averagePercentage(): ?float
    {
        $scored = $this->submissions->filter(fn ($s) => $s->hasScore());

        if ($scored->isEmpty()) {
            return null;
        }

        return round($scored->avg(fn ($s) => $s->percentage()), 1);
    }
}
