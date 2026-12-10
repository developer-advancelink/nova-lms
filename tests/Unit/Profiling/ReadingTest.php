<?php

namespace Tests\Unit\Profiling;

use App\Support\Profiling\Instrument;
use App\Support\Profiling\Reading;
use Tests\TestCase;

/**
 * The scoring, on its own.
 *
 * These are the numbers the whole feature rests on, and the ones most
 * likely to be changed by somebody who has not read why they are what they
 * are. Each test says what the rule is for, not only what it returns.
 *
 * Boots the framework despite touching no database: Reading puts its wording
 * through __(), so the two institutions that run this in Bahasa Melayu get
 * the same reading as the ones that do not, and a translator has to exist
 * for any of it to be callable.
 */
class ReadingTest extends TestCase
{
    public function test_a_positively_worded_statement_is_reversed_before_scoring(): void
    {
        // Q1 "I think before I do something" agreed with strongly, Q3 "I do
        // things without thinking" disagreed with strongly. Both say the
        // same thing, and it is the healthy end of the scale.
        $reading = new Reading([1 => 5, 3 => 1]);

        $this->assertEqualsWithDelta(0, $reading->scales()['Self-control']['position'], 0.001);
        $this->assertSame(Reading::STRENGTH, $reading->band('Self-control'));

        // The mirror image: the unhealthy end.
        $mirrored = new Reading([1 => 1, 3 => 5]);

        $this->assertEqualsWithDelta(100, $mirrored->scales()['Self-control']['position'], 0.001);
        $this->assertSame(Reading::WORK_ON, $mirrored->band('Self-control'));
    }

    public function test_an_unanswered_scale_has_no_position_rather_than_a_middling_one(): void
    {
        $reading = new Reading([]);

        $this->assertNull($reading->scales()['Mood']['position']);
        $this->assertSame(Reading::SKIPPED, $reading->band('Mood'));

        // And a half-answered scale still scores, on the one it has.
        $half = new Reading([10 => 5]);
        $this->assertNotNull($half->scales()['Mood']['position']);
    }

    public function test_a_positive_mood_screen_is_flagged_whatever_else_the_profile_says(): void
    {
        $low = new Reading([10 => 1, 11 => 5]);
        $this->assertTrue($low->moodFlag());

        $coping = new Reading([10 => 5, 11 => 1]);
        $this->assertFalse($coping->moodFlag());
    }

    public function test_paired_statements_that_should_disagree_and_do_not_lower_confidence(): void
    {
        // Agreeing that you think before acting *and* that you act without
        // thinking. One of the two was not read.
        $contradictory = new Reading([1 => 5, 3 => 5]);

        $this->assertFalse($contradictory->isConsistent());
        $this->assertTrue($contradictory->hasLowConfidence());
        $this->assertSame('Paired statements disagree', $contradictory->confidenceReason());
    }

    public function test_endorsing_the_candour_statement_lowers_confidence(): void
    {
        $reading = new Reading([Instrument::CANDOUR_STATEMENT => 5]);

        $this->assertTrue($reading->endorsedCandour());
        $this->assertTrue($reading->hasLowConfidence());
    }

    public function test_answers_given_faster_than_they_can_be_read_lower_confidence(): void
    {
        // Four statements in three seconds.
        $rushed = new Reading([1 => 4, 2 => 4, 3 => 2, 4 => 2], 3);
        $this->assertTrue($rushed->wasRushed());
        $this->assertTrue($rushed->hasLowConfidence());

        $unhurried = new Reading([1 => 4, 2 => 4, 3 => 2, 4 => 2], 120);
        $this->assertFalse($unhurried->wasRushed());
        $this->assertFalse($unhurried->hasLowConfidence());

        // Never timed is not the same as answered instantly.
        $untimed = new Reading([1 => 4, 2 => 4, 3 => 2, 4 => 2]);
        $this->assertFalse($untimed->wasRushed());
    }

    public function test_many_skips_lower_confidence_but_a_few_do_not(): void
    {
        $few = new Reading(array_fill_keys([1, 2], Instrument::SKIPPED));
        $this->assertFalse($few->hasManySkips());

        $many = new Reading(array_fill_keys([1, 2, 3, 4], Instrument::SKIPPED));
        $this->assertTrue($many->hasManySkips());
        $this->assertTrue($many->hasLowConfidence());
    }

    public function test_readiness_is_a_stage_and_is_null_when_unanswered(): void
    {
        $this->assertSame('Ready to act', (new Reading([14 => 5, 15 => 1]))->readinessStage());
        $this->assertSame('Not yet', (new Reading([14 => 1, 15 => 5]))->readinessStage());
        $this->assertNull((new Reading([]))->readinessStage());
    }

    public function test_a_profile_with_nothing_remarkable_stands_out_for_nothing(): void
    {
        // Every scale a strength, and none of the three free-standing
        // statements endorsed.
        $reading = new Reading([
            1 => 5, 3 => 1, 2 => 5, 4 => 1, 5 => 5, 8 => 1,
            6 => 5, 9 => 1, 10 => 5, 11 => 1, 14 => 5, 15 => 1,
            12 => 1, 13 => 1, 16 => 1,
        ]);

        $this->assertSame([], $reading->standouts());
    }

    public function test_the_plain_words_cover_every_scale_and_name_no_bands(): void
    {
        $reading = new Reading([1 => 5, 3 => 1, 10 => 1, 11 => 5]);
        $plain = $reading->inPlainWords();

        $this->assertCount(count(Instrument::SCALES), $plain);

        foreach ($plain as $area) {
            $this->assertStringNotContainsStringIgnoringCase('work on', $area['text']);
            $this->assertStringNotContainsStringIgnoringCase('strength', $area['text']);
        }
    }

    public function test_every_scale_names_two_real_statements(): void
    {
        foreach ((new Reading([]))->scales() as $name => $scale) {
            foreach ($scale['statements'] as $statement) {
                $this->assertArrayHasKey($statement, Instrument::STATEMENTS,
                    $name.' points at a statement that does not exist');
            }
        }
    }
}
