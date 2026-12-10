<?php

namespace Tests\Feature\Profiling;

use App\Models\PsychologicalProfile;
use App\Models\User;
use App\Support\Profiling\Comparison;
use App\Support\Profiling\Instrument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Answering the questionnaire again, six months on.
 *
 * The results page promised this before the schema could do it, which is
 * the bug these pin shut: a second sitting is a new row, the first survives
 * it, and the two can be compared. The rest is about who may open one and
 * what cannot be edited afterwards.
 */
class ReassessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenant.features.profiling' => true]);
    }

    private function counsellor(): User
    {
        return User::factory()->create(['role' => 'lecturer', 'department' => 'VOC', 'is_counsellor' => true]);
    }

    private function student(): User
    {
        return User::factory()->create(['role' => 'student', 'department' => 'VOC']);
    }

    /** Low mood and heavy peer pull. */
    private function struggling(): array
    {
        return [1 => 2, 2 => 2, 3 => 4, 4 => 4, 5 => 3, 6 => 2, 7 => 2, 8 => 4, 9 => 5,
            10 => 2, 11 => 5, 12 => 2, 13 => 5, 14 => 4, 15 => 2, 16 => 4];
    }

    /** The same person, six months on. */
    private function recovered(): array
    {
        return [1 => 4, 2 => 4, 3 => 2, 4 => 2, 5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2,
            10 => 5, 11 => 1, 12 => 4, 13 => 4, 14 => 5, 15 => 1, 16 => 5];
    }

    private function sitting(User $student, array $answers, int $round): PsychologicalProfile
    {
        return PsychologicalProfile::create([
            'user_id' => $student->id,
            'round' => $round,
            'answers' => $answers,
            'started_at' => now()->subMonths(7 - $round),
            'completed_at' => now()->subMonths(7 - $round),
            'seconds_taken' => 300,
        ]);
    }

    public function test_a_second_sitting_does_not_overwrite_the_first(): void
    {
        $student = $this->student();

        $first = $this->sitting($student, $this->struggling(), 1);
        $second = $this->sitting($student, $this->recovered(), 2);

        $this->assertSame(2, $student->psychologicalProfiles()->count(), 'both sittings must survive');
        $this->assertTrue($first->fresh()->exists);
        $this->assertSame($second->id, $student->fresh()->psychologicalProfile->id,
            'the current profile is the most recent sitting');
    }

    public function test_the_comparison_reports_direction_not_just_bands(): void
    {
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);
        $second = $this->sitting($student, $this->recovered(), 2);

        $comparison = $second->comparison();

        $this->assertNotNull($comparison);
        $this->assertContains('Mood', $comparison->improved());
        $this->assertContains('Peer pull', $comparison->improved());
        $this->assertSame([], $comparison->worsened());

        // A fall is an improvement: the scales run from healthiest upwards.
        $mood = $comparison->scales()['Mood'];
        $this->assertLessThan(0, $mood['change']);
        $this->assertSame(Comparison::BETTER, $mood['direction']);
    }

    public function test_a_first_sitting_has_nothing_to_compare_against(): void
    {
        $student = $this->student();
        $first = $this->sitting($student, $this->struggling(), 1);

        $this->assertNull($first->comparison(), 'one reading is not a direction');
    }

    public function test_an_unfinished_sitting_is_not_compared_against(): void
    {
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);

        // Abandoned halfway: its missing scales would read as change.
        PsychologicalProfile::create([
            'user_id' => $student->id, 'round' => 2,
            'answers' => [1 => 5, 2 => 5], 'started_at' => now(),
        ]);

        $third = $this->sitting($student, $this->recovered(), 3);

        $this->assertSame(1, $third->previousSitting()->round,
            'the comparison should skip back to the last finished sitting');
    }

    public function test_a_counsellor_opens_the_next_sitting_and_a_student_cannot(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);

        $this->actingAs($counsellor)
            ->post(route('profiling.reassess', $student))
            ->assertRedirect(route('profiling.review', $student));

        $this->assertSame(2, $student->fresh()->psychologicalProfiles()->count());
        $this->assertSame(2, $student->fresh()->psychologicalProfile->round);

        // The participant has no route of their own to open one.
        $this->actingAs($student)->post(route('profiling.reassess', $student))->assertStatus(302);
    }

    public function test_only_one_sitting_is_open_at_a_time(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);

        $this->actingAs($counsellor)->post(route('profiling.reassess', $student));

        // A second click must not abandon the one just opened.
        $this->actingAs($counsellor)->post(route('profiling.reassess', $student))->assertStatus(409);

        $this->assertSame(2, $student->fresh()->psychologicalProfiles()->count());
    }

    public function test_a_finished_sitting_cannot_be_answered_again(): void
    {
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);

        // What they said on the day stays said: reopening it would make the
        // record into something they could be leaned on to revise.
        $this->actingAs($student)->get(route('profiling.intro'))
            ->assertRedirect(route('profiling.results'));

        $this->actingAs($student)->post(route('profiling.part.store', 1), ['answers' => [1 => 1]])
            ->assertRedirect(route('profiling.results'));

        $this->assertSame($this->struggling()[1], $student->fresh()->psychologicalProfile->answers[1],
            'the first sitting must be untouched');
    }

    public function test_a_reopened_sitting_puts_the_invitation_back_on_their_dashboard(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);

        $this->actingAs($student->fresh())->get('/dashboard')
            ->assertOk()
            ->assertSee('that is done');

        $this->actingAs($counsellor)->post(route('profiling.reassess', $student));

        $this->actingAs($student->fresh())->get('/dashboard')
            ->assertOk()
            ->assertSee('Getting to know you')
            ->assertSee('Not now');
    }

    public function test_their_own_copy_describes_the_change_in_plain_words(): void
    {
        $student = $this->student();
        $this->sitting($student, $this->struggling(), 1);
        $this->sitting($student, $this->recovered(), 2);

        $response = $this->actingAs($student->fresh())->get(route('profiling.results'))->assertOk();

        $response->assertSee('What has changed since last time');
        $response->assertSee('You said you have been coping better than last time.');

        // Still no cut-offs on their own page, comparison or not.
        $response->assertDontSee('Work on');
        $response->assertDontSee('Movement since the last sitting');
    }

    public function test_the_counsellor_is_warned_when_candour_rather_than_change_moved_the_dots(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();

        // First sitting endorses the candour check, so it was never reliable.
        $guarded = $this->recovered();
        $guarded[Instrument::CANDOUR_STATEMENT] = 5;
        $this->sitting($student, $guarded, 1);
        $this->sitting($student, $this->recovered(), 2);

        $comparison = $student->fresh()->psychologicalProfile->comparison();

        $this->assertTrue($comparison->confidenceImproved());

        $this->actingAs($counsellor)->get(route('profiling.review', $student))
            ->assertOk()
            ->assertSee('often candour rather than change', false);
    }
}
