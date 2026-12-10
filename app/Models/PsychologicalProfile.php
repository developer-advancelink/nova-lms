<?php

namespace App\Models;

use App\Support\Profiling\Instrument;
use App\Support\Profiling\Reading;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person's answers to the questionnaire.
 *
 * The model holds the record and the state it is in; what the answers *say*
 * belongs to Reading, which this hands them to. Keeping the two apart is
 * what lets the instrument be rescored later without rewriting any rows.
 */
class PsychologicalProfile extends Model
{
    protected $fillable = [
        'user_id',
        'round',
        'answers',
        'started_at',
        'completed_at',
        'deferred_at',
        'seconds_taken',
        'participant_note',
        'noted_by',
        'noted_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'deferred_at' => 'datetime',
            'seconds_taken' => 'integer',
            'round' => 'integer',
            'noted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function notedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'noted_by');
    }

    public function hasNote(): bool
    {
        return filled($this->participant_note);
    }

    /**
     * Write down what the person said about their own result.
     *
     * Kept apart from the answers. The sitting is closed once finished, so
     * this does not reopen it: the record of what they said on the day
     * stands, and this sits beside it saying what they think of it.
     */
    public function recordNote(?string $note, User $counsellor): void
    {
        $this->forceFill([
            'participant_note' => filled($note) ? trim($note) : null,
            'noted_by' => filled($note) ? $counsellor->id : null,
            'noted_at' => filled($note) ? now() : null,
        ])->save();
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    public function isDeferred(): bool
    {
        return ! $this->isComplete() && $this->deferred_at !== null;
    }

    public function isInProgress(): bool
    {
        return ! $this->isComplete() && $this->started_at !== null;
    }

    /**
     * The sitting before this one, if it was finished.
     *
     * Unfinished sittings are skipped rather than compared against: half a
     * questionnaire is not a weaker reading, it is a different set of
     * questions, and the scales it is missing would read as change.
     */
    public function previousSitting(): ?self
    {
        return self::query()
            ->where('user_id', $this->user_id)
            ->where('id', '<', $this->id)
            ->whereNotNull('completed_at')
            ->orderByDesc('id')
            ->first();
    }

    /** This sitting against the one before it, or null if it is the first. */
    public function comparison(): ?\App\Support\Profiling\Comparison
    {
        if (! $this->isComplete()) {
            return null;
        }

        $previous = $this->previousSitting();

        return $previous === null
            ? null
            : new \App\Support\Profiling\Comparison($this->reading(), $previous->reading());
    }

    /** "First sitting", "Second sitting", and so on. */
    public function roundLabel(): string
    {
        return match ($this->round) {
            1 => __('First sitting'),
            2 => __('Second sitting'),
            3 => __('Third sitting'),
            default => __('Sitting :number', ['number' => $this->round]),
        };
    }

    public function reading(): Reading
    {
        return new Reading($this->answers ?? [], $this->seconds_taken);
    }

    /**
     * Record one part's answers and move the clock on.
     *
     * Answers merge rather than replace, so going back to an earlier part
     * and changing one statement does not wipe the four parts after it.
     *
     * @param  array<int|string, mixed>  $answers
     */
    public function recordAnswers(array $answers): void
    {
        $clean = [];

        foreach ($answers as $statement => $value) {
            $statement = (int) $statement;

            if (! array_key_exists($statement, Instrument::STATEMENTS)) {
                continue;
            }

            if ($value === Instrument::SKIPPED) {
                $clean[$statement] = Instrument::SKIPPED;

                continue;
            }

            if (is_numeric($value) && array_key_exists((int) $value, Instrument::RESPONSES)) {
                $clean[$statement] = (int) $value;
            }
        }

        $this->answers = array_replace($this->answers ?? [], $clean);

        if ($this->started_at === null) {
            $this->started_at = now();
        }

        // Measured from the first statement answered, not from whenever the
        // page happened to load: someone reading the introduction slowly is
        // not answering slowly, and a tab left open overnight is neither.
        $this->seconds_taken = max(0, now()->diffInSeconds($this->started_at, absolute: true));

        $this->save();
    }

    public function markComplete(): void
    {
        $this->forceFill([
            'completed_at' => now(),
            'deferred_at' => null,
        ])->save();
    }

    public function defer(): void
    {
        $this->forceFill(['deferred_at' => now()])->save();
    }

    /**
     * The first part with a statement still unanswered, or null if none.
     *
     * Used to drop somebody back where they stopped rather than at part one,
     * which is the difference between finishing a half-done questionnaire
     * and starting it again.
     */
    public function nextUnansweredPart(): ?int
    {
        $reading = $this->reading();

        foreach (array_keys(Instrument::PARTS) as $part) {
            foreach (array_keys(Instrument::part($part)) as $statement) {
                if ($reading->answer($statement) === null && ! $reading->skipped($statement)) {
                    return $part;
                }
            }
        }

        return null;
    }
}
