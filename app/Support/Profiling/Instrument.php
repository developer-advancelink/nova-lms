<?php

namespace App\Support\Profiling;

/**
 * The questionnaire itself: sixteen statements, five parts, six scales.
 *
 * Kept apart from the model so the instrument can be read, reviewed and
 * argued about on its own. Everything here is deliberately plain data — the
 * scoring lives in Reading, and neither knows anything about HTTP.
 *
 * Two statements per scale, one worded each way round. That is not enough to
 * diagnose anything and is not meant to be: it is enough to raise a topic for
 * the interview, which is all a screening aid should claim. Q7 belongs to no
 * scale — it is the candour check — and Q12, Q13 and Q16 are asked because a
 * counsellor wants the answers, not because anything is scored from them.
 */
class Instrument
{
    /** The five parts, in the order they are put. */
    public const PARTS = [
        1 => 'How you act',
        2 => 'How you see things',
        3 => 'How you have been feeling',
        4 => 'What matters to you',
        5 => 'Changing things',
    ];

    /**
     * Statement number => [part, text].
     *
     * @var array<int, array{0: int, 1: string}>
     */
    public const STATEMENTS = [
        1 => [1, 'I think before I do something.'],
        2 => [1, 'If someone insults me, I walk away.'],
        3 => [1, 'I do things without thinking about what happens after.'],
        4 => [1, 'If someone pushes me, I push back.'],
        5 => [2, 'What happened was my own doing.'],
        6 => [2, 'I can say no to my friends.'],
        7 => [2, 'I have never been angry with anyone.'],
        8 => [2, 'People like me do not get a fair chance anyway.'],
        9 => [2, 'I go along with my friends even when I think it is wrong.'],
        10 => [3, 'In the last two weeks I have felt able to cope.'],
        11 => [3, 'In the last two weeks I have felt low most days.'],
        12 => [4, 'When things go wrong I talk to someone I trust.'],
        13 => [4, 'My health and wellbeing matter most to me right now.'],
        14 => [5, 'I want things to be different when I leave.'],
        15 => [5, 'There is nothing I need to change.'],
        16 => [5, 'I would like to train for work with my hands.'],
    ];

    /**
     * The five-point scale, lowest to highest.
     *
     * @var array<int, string>
     */
    public const RESPONSES = [
        1 => 'Strongly disagree',
        2 => 'Disagree',
        3 => 'Neither',
        4 => 'Agree',
        5 => 'Strongly agree',
    ];

    /** What a skipped statement is stored as. Not the same as unanswered. */
    public const SKIPPED = 'skip';

    /**
     * The six scales.
     *
     * `positive` is the statement where agreeing is the healthier answer and
     * is reversed before scoring; `negative` is the one where it is not. The
     * anchors are the words shown at either end of the chart, so a reader
     * never has to remember which direction the scale runs.
     *
     * @var array<string, array{positive: int, negative: int, low: string, high: string}>
     */
    public const SCALES = [
        'Self-control' => ['positive' => 1, 'negative' => 3, 'low' => 'Thinks before acting', 'high' => 'Acts on impulse'],
        'Temper' => ['positive' => 2, 'negative' => 4, 'low' => 'Walks away when provoked', 'high' => 'Hits back when provoked'],
        'Attitudes' => ['positive' => 5, 'negative' => 8, 'low' => 'Owns their choices', 'high' => 'Excuses offending'],
        'Peer pull' => ['positive' => 6, 'negative' => 9, 'low' => 'Stands apart from peers', 'high' => 'Goes along with peers'],
        'Mood' => ['positive' => 10, 'negative' => 11, 'low' => 'Coping well', 'high' => 'Low most days'],
        'Readiness' => ['positive' => 14, 'negative' => 15, 'low' => 'Ready to change', 'high' => 'Not ready yet'],
    ];

    /**
     * Agreeing with this one suggests answers aimed at looking good.
     *
     * Nobody has never been angry with anyone. It is not scored into any
     * scale; it only lowers confidence in the rest.
     */
    public const CANDOUR_STATEMENT = 7;

    /**
     * The pairs whose answers should disagree with each other.
     *
     * Q1 and Q3 say opposite things, as do Q2 and Q4. Someone answering the
     * same way to both is not reading them.
     *
     * @var array<int, array{0: int, 1: int}>
     */
    public const CONSISTENCY_PAIRS = [[1, 3], [2, 4]];

    /** Fewer seconds per statement than this and they were not read. */
    public const RUSHED_SECONDS_PER_STATEMENT = 2;

    /** More skips than this and the gaps have to be covered in the interview. */
    public const MANY_SKIPS = 2;

    public static function count(): int
    {
        return count(self::STATEMENTS);
    }

    /**
     * The statements in one part, in order.
     *
     * @return array<int, string>
     */
    public static function part(int $part): array
    {
        $out = [];

        foreach (self::STATEMENTS as $number => [$belongsTo, $text]) {
            if ($belongsTo === $part) {
                $out[$number] = $text;
            }
        }

        return $out;
    }

    public static function isPart(int $part): bool
    {
        return array_key_exists($part, self::PARTS);
    }

    public static function lastPart(): int
    {
        return (int) array_key_last(self::PARTS);
    }
}
