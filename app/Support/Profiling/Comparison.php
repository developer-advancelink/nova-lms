<?php

namespace App\Support\Profiling;

/**
 * Two sittings of the same questionnaire, side by side.
 *
 * What a single reading can say is limited by cut-offs that are fixed
 * guesses until this population has produced enough profiles to build local
 * norms from. A comparison does not depend on them: whichever way the
 * cut-offs eventually move, somebody who answered differently this time
 * answered differently, and that is the thing a counsellor can act on.
 *
 * Movement is reported against the scale, not against the band. A dot that
 * travelled fifteen points and stayed inside "Watch" has still moved, and
 * only reporting band changes would hide most of what happens between two
 * sittings six months apart.
 */
class Comparison
{
    /** Below this, a difference is noise rather than news. */
    private const MEANINGFUL = 6.0;

    public function __construct(
        private readonly Reading $now,
        private readonly Reading $before,
    ) {}

    public const BETTER = 'better';

    public const WORSE = 'worse';

    public const SAME = 'same';

    public const UNKNOWN = 'unknown';

    /**
     * Every scale, with where it was, where it is and which way that is.
     *
     * A scale runs from 0 (healthiest) upwards, so a fall is an
     * improvement — which is exactly the kind of thing a reader gets
     * backwards, hence `direction` rather than leaving them the arithmetic.
     *
     * @return array<string, array{now: ?float, before: ?float, change: ?float, direction: string, band: string, bandBefore: string, bandChanged: bool}>
     */
    public function scales(): array
    {
        $nowScales = $this->now->scales();
        $beforeScales = $this->before->scales();
        $out = [];

        foreach ($nowScales as $name => $scale) {
            $a = $beforeScales[$name]['position'] ?? null;
            $b = $scale['position'];

            $change = ($a === null || $b === null) ? null : $b - $a;

            $out[$name] = [
                'now' => $b,
                'before' => $a,
                'change' => $change,
                'direction' => match (true) {
                    $change === null => self::UNKNOWN,
                    $change <= -self::MEANINGFUL => self::BETTER,
                    $change >= self::MEANINGFUL => self::WORSE,
                    default => self::SAME,
                },
                'band' => $scale['band'],
                'bandBefore' => $beforeScales[$name]['band'] ?? Reading::SKIPPED,
                'bandChanged' => ($beforeScales[$name]['band'] ?? null) !== $scale['band']
                    && $a !== null && $b !== null,
            ];
        }

        return $out;
    }

    /** @return array<int, string> the scales that improved, by name. */
    public function improved(): array
    {
        return $this->named(self::BETTER);
    }

    /** @return array<int, string> the scales that went the other way. */
    public function worsened(): array
    {
        return $this->named(self::WORSE);
    }

    private function named(string $direction): array
    {
        return array_keys(array_filter(
            $this->scales(),
            fn (array $s) => $s['direction'] === $direction,
        ));
    }

    /**
     * Whether the second sitting can be believed more than the first.
     *
     * Answers often become more candid as trust builds, so a sitting that
     * passes its checks after one that did not is itself worth noticing —
     * it usually means the person decided to answer properly, not that
     * anything about them changed.
     */
    public function confidenceImproved(): bool
    {
        return $this->before->hasLowConfidence() && ! $this->now->hasLowConfidence();
    }

    public function confidenceWorsened(): bool
    {
        return ! $this->before->hasLowConfidence() && $this->now->hasLowConfidence();
    }

    /**
     * One plain sentence per scale that moved, for the person who answered.
     *
     * Only the scales that actually moved, and never a count or a score:
     * "you said you walk away more often than last time" is something a
     * person can recognise, and "Temper: 62 → 41" is not.
     *
     * @return array<int, array{text: string, tone: string}>
     */
    public function inPlainWords(): array
    {
        $plain = [
            'Self-control' => ['You said you think things through more than last time.', 'You said you act without thinking more than last time.'],
            'Temper' => ['You said you walk away more often than last time.', 'You said you find it harder to walk away than last time.'],
            'Attitudes' => ['You said more of what happened was your own doing.', 'You said you feel less fairly treated than last time.'],
            'Peer pull' => ['You said you can say no to friends more than last time.', 'You said you go along with friends more than last time.'],
            'Mood' => ['You said you have been coping better than last time.', 'You said you have felt lower than last time.'],
            'Readiness' => ['You said you want things to be different more than last time.', 'You said you see less that you want to change.'],
        ];

        $out = [];

        foreach ($this->scales() as $name => $scale) {
            if ($scale['direction'] === self::BETTER) {
                $out[] = ['text' => __($plain[$name][0]), 'tone' => self::BETTER];
            } elseif ($scale['direction'] === self::WORSE) {
                $out[] = ['text' => __($plain[$name][1]), 'tone' => self::WORSE];
            }
        }

        return $out;
    }

    public function nothingMoved(): bool
    {
        return $this->improved() === [] && $this->worsened() === [];
    }
}
