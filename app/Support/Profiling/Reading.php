<?php

namespace App\Support\Profiling;

/**
 * What a set of answers says, and how much of it to believe.
 *
 * A reading is derived, never stored: the answers are the record, and the
 * cut-offs here will change once there are enough of them to compare against
 * local norms rather than fixed numbers. Storing scores would freeze today's
 * cut-offs into every profile ever taken.
 *
 * Nothing in here decides anything. It places a dot on a line and says how
 * confident it is — the counsellor reads it next to the file and the
 * interview, and the interview wins.
 */
class Reading
{
    /** Below this a scale reads as a strength, above `WATCH` as work to do. */
    private const STRENGTH_BELOW = 38;

    private const WATCH_BELOW = 62;

    public const STRENGTH = 'Strength';

    public const WATCH = 'Watch';

    public const WORK_ON = 'Work on';

    public const SKIPPED = 'Skipped';

    /** @param array<int|string, mixed> $answers */
    public function __construct(
        private readonly array $answers = [],
        private readonly ?int $secondsTaken = null,
    ) {}

    /** The 1-5 answer to a statement, or null if skipped or never reached. */
    public function answer(int $statement): ?int
    {
        $value = $this->answers[$statement] ?? null;

        return is_int($value) || (is_string($value) && ctype_digit($value))
            ? (int) $value
            : null;
    }

    public function skipped(int $statement): bool
    {
        return ($this->answers[$statement] ?? null) === Instrument::SKIPPED;
    }

    public function answeredCount(): int
    {
        return count(array_filter(
            array_keys(Instrument::STATEMENTS),
            fn (int $n) => $this->answer($n) !== null,
        ));
    }

    public function skippedCount(): int
    {
        return count(array_filter(
            array_keys(Instrument::STATEMENTS),
            fn (int $n) => $this->skipped($n),
        ));
    }

    public function isComplete(): bool
    {
        return $this->answeredCount() + $this->skippedCount() === Instrument::count();
    }

    /**
     * Where each scale sits, 0 (healthiest) to 100, with its band.
     *
     * A scale whose two statements were both skipped has no position at all
     * rather than a default one, because a missing answer is not a middling
     * answer and drawing it in the middle would say something nobody said.
     *
     * @return array<string, array{position: ?float, band: string, low: string, high: string, statements: array{0: int, 1: int}}>
     */
    public function scales(): array
    {
        $out = [];

        foreach (Instrument::SCALES as $name => $scale) {
            $positive = $this->answer($scale['positive']);
            $negative = $this->answer($scale['negative']);

            // The positively worded statement is reversed, so both end up
            // pointing the same way: higher means more of the problem.
            $parts = array_filter(
                [$positive === null ? null : 6 - $positive, $negative],
                fn (?int $v) => $v !== null,
            );

            $position = $parts === []
                ? null
                : ((array_sum($parts) / count($parts)) - 1) / 4 * 100;

            $out[$name] = [
                'position' => $position,
                'band' => $this->bandFor($position),
                'low' => $scale['low'],
                'high' => $scale['high'],
                'statements' => [$scale['positive'], $scale['negative']],
            ];
        }

        return $out;
    }

    public function bandFor(?float $position): string
    {
        if ($position === null) {
            return self::SKIPPED;
        }

        return match (true) {
            $position < self::STRENGTH_BELOW => self::STRENGTH,
            $position < self::WATCH_BELOW => self::WATCH,
            default => self::WORK_ON,
        };
    }

    public function band(string $scale): string
    {
        return $this->scales()[$scale]['band'] ?? self::SKIPPED;
    }

    /**
     * Low mood on more than half the days.
     *
     * This one is not advisory. A positive mood screen gets a psychologist's
     * review whatever else the profile says, which is why it is asked for by
     * name rather than left for somebody to notice in the chart.
     */
    public function moodFlag(): bool
    {
        return $this->band('Mood') === self::WORK_ON;
    }

    public function peerFlag(): bool
    {
        return $this->band('Peer pull') === self::WORK_ON;
    }

    /** Paired statements that should disagree, and do. */
    public function isConsistent(): bool
    {
        foreach (Instrument::CONSISTENCY_PAIRS as [$positive, $negative]) {
            $a = $this->answer($positive);
            $b = $this->answer($negative);

            if ($a === null || $b === null) {
                continue;
            }

            if (abs((6 - $a) - $b) > 1) {
                return false;
            }
        }

        return true;
    }

    public function endorsedCandour(): bool
    {
        $answer = $this->answer(Instrument::CANDOUR_STATEMENT);

        return $answer !== null && $answer >= 4;
    }

    public function secondsPerStatement(): ?float
    {
        $attempted = $this->answeredCount() + $this->skippedCount();

        if ($this->secondsTaken === null || $attempted === 0) {
            return null;
        }

        return $this->secondsTaken / $attempted;
    }

    public function wasRushed(): bool
    {
        $pace = $this->secondsPerStatement();

        return $pace !== null && $pace < Instrument::RUSHED_SECONDS_PER_STATEMENT;
    }

    public function hasManySkips(): bool
    {
        return $this->skippedCount() > Instrument::MANY_SKIPS;
    }

    /**
     * Whether to lean on this profile or on the interview.
     *
     * Low confidence never means the person is in trouble. It means the
     * answers may not reflect how they really are, which is a reason to ask
     * rather than a reason to record anything.
     */
    public function hasLowConfidence(): bool
    {
        return ! $this->isConsistent()
            || $this->endorsedCandour()
            || $this->wasRushed()
            || $this->hasManySkips();
    }

    /** The one line that says why confidence is where it is. */
    public function confidenceReason(): string
    {
        return match (true) {
            ! $this->isConsistent() => __('Paired statements disagree'),
            $this->endorsedCandour() => __('Candour check endorsed'),
            $this->wasRushed() => __('Answered very fast'),
            $this->hasManySkips() => __(':count skipped', ['count' => $this->skippedCount()]),
            default => __('Checks all passed'),
        };
    }

    /**
     * Readiness to change, as a stage rather than a score.
     *
     * Null where the two statements were skipped: a counsellor covers it in
     * conversation instead, and a guess here would be read as a finding.
     */
    public function readinessStage(): ?string
    {
        return match ($this->band('Readiness')) {
            self::STRENGTH => __('Ready to act'),
            self::WATCH => __('Getting ready'),
            self::WORK_ON => __('Not yet'),
            default => null,
        };
    }

    /**
     * The handful of things worth raising, in the order they matter.
     *
     * Empty is a real answer and is left empty rather than padded: a profile
     * with nothing standing out should say so.
     *
     * @return array<int, array{text: string, statements: string}>
     */
    public function standouts(): array
    {
        $out = [];

        if ($this->peerFlag()) {
            $out[] = ['text' => __('Goes along with friends even when they think it is wrong.'), 'statements' => 'Q6 · Q9'];
        }

        if ($this->moodFlag()) {
            $out[] = ['text' => __('Low mood on more than half the days in the past two weeks.'), 'statements' => 'Q10 · Q11'];
        }

        if ($this->band('Temper') === self::WORK_ON) {
            $out[] = ['text' => __('Hits back when provoked rather than walking away.'), 'statements' => 'Q2 · Q4'];
        }

        if (($this->answer(13) ?? 0) >= 4) {
            $out[] = ['text' => __('Says health and wellbeing matter most right now.'), 'statements' => 'Q13'];
        }

        if (($this->answer(12) ?? 0) >= 4) {
            $out[] = ['text' => __('Talks to someone they trust when things go wrong.'), 'statements' => 'Q12'];
        }

        if (($this->answer(16) ?? 0) >= 4) {
            $out[] = ['text' => __('Would like to train for work with their hands.'), 'statements' => 'Q16'];
        }

        return $out;
    }

    /**
     * How the answers were given — the four checks, each with its verdict.
     *
     * `ok` false means the check is the reason to be careful, not that the
     * person did anything wrong.
     *
     * @return array<int, array{text: string, ok: bool, label: string}>
     */
    public function reliability(): array
    {
        $pace = $this->secondsPerStatement();

        return [
            [
                'text' => $this->isConsistent()
                    ? __('Paired statements agree with each other')
                    : __('Paired statements contradict each other'),
                'ok' => $this->isConsistent(),
                'label' => 'Q1/Q3 · Q2/Q4',
            ],
            [
                'text' => match (true) {
                    $this->endorsedCandour() => __('Agreed that they have never been angry with anyone — answers may be aimed at looking good'),
                    $this->answer(Instrument::CANDOUR_STATEMENT) === null => __('Candour check skipped'),
                    default => __('Candour check not endorsed'),
                },
                'ok' => ! $this->endorsedCandour(),
                'label' => 'Q7',
            ],
            [
                'text' => match (true) {
                    $pace === null => __('Pace not measured'),
                    $this->wasRushed() => __('Answered faster than the statements can be read'),
                    default => __('Normal pace, :seconds per statement', ['seconds' => round($pace).'s']),
                },
                'ok' => ! $this->wasRushed(),
                'label' => __('Pace'),
            ],
            [
                'text' => __(':skipped of :total skipped', [
                    'skipped' => $this->skippedCount(),
                    'total' => Instrument::count(),
                ]),
                'ok' => ! $this->hasManySkips(),
                'label' => __('Answered'),
            ],
        ];
    }

    /**
     * The same six areas, in the words the person who answered would use.
     *
     * Their own copy says what they said, not where a cut-off puts them. The
     * banded chart is a counsellor's instrument and reads very differently
     * without one in the room, so this is what their own page shows.
     *
     * @return array<int, array{area: string, text: string, tone: string}>
     */
    public function inPlainWords(): array
    {
        $plain = [
            'Self-control' => ['You said you usually think things through before you act.', 'You said you sometimes act before thinking it through.'],
            'Temper' => ['You said you walk away rather than hit back.', 'You said you find it hard to walk away when provoked.'],
            'Attitudes' => ['You said what happened was your own doing.', 'You said you feel people like you do not get a fair chance.'],
            'Peer pull' => ['You said you can say no to your friends.', 'You said you go along with friends even when you think it is wrong.'],
            'Mood' => ['You said you have been coping these past two weeks.', 'You said you have felt low on most days these past two weeks.'],
            'Readiness' => ['You said you want things to be different when you leave.', 'You said there is not much you need to change.'],
        ];

        $out = [];

        foreach ($this->scales() as $name => $scale) {
            if ($scale['band'] === self::SKIPPED) {
                $out[] = [
                    'area' => $name,
                    'text' => __('You skipped the questions about this.'),
                    'tone' => 'skipped',
                ];

                continue;
            }

            $strength = $scale['band'] === self::STRENGTH;

            $out[] = [
                'area' => $name,
                'text' => __($plain[$name][$strength ? 0 : 1]),
                'tone' => $strength ? 'strength' : 'talk',
            ];
        }

        return $out;
    }
}
