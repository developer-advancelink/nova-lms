<?php

namespace Tests\Feature\Profiling;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PsychologicalProfile;
use App\Models\User;
use App\Support\Profiling\Instrument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Psychological profiling, end to end.
 *
 * The rules worth pinning are not the happy path — they are the ones a
 * future change could quietly break and nobody would notice until a client
 * saw it: that the feature does not exist in builds that did not buy it,
 * that refusing is recorded rather than ignored, that a student's own copy
 * does not show them the banded chart, and that a lecturer who does not
 * teach someone cannot read their profile.
 */
class ProfilingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenant.features.profiling' => true]);
    }

    private function student(): User
    {
        return User::factory()->create(['role' => 'student', 'department' => 'VOC']);
    }

    private function counsellorTeaching(User $student): User
    {
        $counsellor = User::factory()->create(['role' => 'lecturer', 'department' => 'VOC']);

        $course = Course::create([
            'code' => 'VOC101',
            'name' => 'Woodwork Workshop',
            'department' => 'VOC',
            'lecturer_id' => $counsellor->id,
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonths(3),
        ]);

        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $counsellor;
    }

    /** Answers that put every scale in a known band. */
    private function steadyAnswers(): array
    {
        return [1 => 4, 2 => 4, 3 => 2, 4 => 2, 5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2,
            10 => 4, 11 => 2, 12 => 4, 13 => 4, 14 => 5, 15 => 1, 16 => 5];
    }

    public function test_the_feature_does_not_exist_where_the_institution_did_not_buy_it(): void
    {
        config(['tenant.features.profiling' => false]);

        $student = $this->student();

        // 404 and not 403: where the feature is off these screens are not
        // hidden, they are absent, and "forbidden" would advertise them.
        $this->actingAs($student)->get(route('profiling.intro'))->assertNotFound();
        $this->actingAs($student)->get(route('profiling.results'))->assertNotFound();
        $this->actingAs($student)->post(route('profiling.defer'))->assertNotFound();
    }

    public function test_a_student_is_invited_on_their_dashboard_until_they_answer_or_decline(): void
    {
        $student = $this->student();

        $this->actingAs($student)->get('/dashboard')
            ->assertOk()
            ->assertSee('Getting to know you')
            ->assertSee('Not now');

        $this->actingAs($student)->post(route('profiling.defer'))->assertRedirect();

        // A fresh instance, because actingAs() hands every request the same
        // model and its relation cache -- a real second request does not.
        $this->actingAs($student->fresh())->get('/dashboard')
            ->assertOk()
            ->assertSee('Put aside for now')
            ->assertDontSee('Not now');
    }

    public function test_declining_is_recorded_rather_than_left_as_an_absence(): void
    {
        $student = $this->student();

        $this->actingAs($student)->post(route('profiling.defer'));

        $profile = PsychologicalProfile::where('user_id', $student->id)->first();

        $this->assertNotNull($profile, 'declining should leave a record');
        $this->assertTrue($profile->isDeferred());
        $this->assertFalse($profile->isComplete());
    }

    public function test_each_part_is_saved_as_it_is_finished(): void
    {
        $student = $this->student();

        $this->actingAs($student)
            ->post(route('profiling.part.store', 1), ['answers' => [1 => 4, 2 => 4, 3 => 2, 4 => 2]])
            ->assertRedirect(route('profiling.part', 2));

        $profile = PsychologicalProfile::where('user_id', $student->id)->first();

        $this->assertSame([1 => 4, 2 => 4, 3 => 2, 4 => 2], $profile->answers);
        $this->assertFalse($profile->isComplete(), 'one part is not the whole questionnaire');

        // A later part must not wipe an earlier one.
        $this->actingAs($student)
            ->post(route('profiling.part.store', 2), ['answers' => [5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2]]);

        $this->assertSame(4, $profile->fresh()->answers[1]);
        $this->assertSame(5, $profile->fresh()->answers[5]);
    }

    public function test_a_statement_can_be_skipped_and_is_not_scored(): void
    {
        $student = $this->student();

        $this->actingAs($student)->post(route('profiling.part.store', 1), [
            'answers' => [1 => Instrument::SKIPPED, 3 => Instrument::SKIPPED],
        ]);

        $reading = PsychologicalProfile::where('user_id', $student->id)->first()->reading();

        $this->assertSame(2, $reading->skippedCount());
        $this->assertNull($reading->scales()['Self-control']['position'],
            'a skipped pair has no position, not a middling one');
        $this->assertSame('Skipped', $reading->band('Self-control'));
    }

    public function test_finishing_the_last_part_completes_the_profile(): void
    {
        $student = $this->student();

        foreach (array_keys(Instrument::PARTS) as $part) {
            $answers = [];
            foreach (array_keys(Instrument::part($part)) as $statement) {
                $answers[$statement] = $this->steadyAnswers()[$statement];
            }

            $this->actingAs($student)->post(route('profiling.part.store', $part), ['answers' => $answers]);
        }

        $profile = PsychologicalProfile::where('user_id', $student->id)->first();

        $this->assertTrue($profile->isComplete());
        $this->assertTrue($profile->reading()->isComplete());
    }

    public function test_a_students_own_copy_is_in_plain_words_and_carries_no_cut_offs(): void
    {
        $student = $this->student();

        PsychologicalProfile::create([
            'user_id' => $student->id,
            'answers' => $this->steadyAnswers(),
            'started_at' => now(),
            'completed_at' => now(),
            'seconds_taken' => 300,
        ]);

        $response = $this->actingAs($student)->get(route('profiling.results'))->assertOk();

        $response->assertSee('What you told us');
        $response->assertSee('You said you walk away rather than hit back.');
        $response->assertSee('A starting point, not a verdict.');

        // The banded chart and the reliability checks are a counsellor's
        // instrument. Read alone in a cell they say something nobody meant.
        $response->assertDontSee('Work on');
        $response->assertDontSee('Low confidence');
        $response->assertDontSee('Reliability checks');
    }

    public function test_a_counsellor_reads_the_chart_and_the_confidence_checks(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellorTeaching($student);

        PsychologicalProfile::create([
            'user_id' => $student->id,
            'answers' => $this->steadyAnswers(),
            'started_at' => now(),
            'completed_at' => now(),
            'seconds_taken' => 300,
        ]);

        $this->actingAs($counsellor)->get(route('profiling.review', $student))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('The six areas')
            ->assertSee('Good confidence')
            ->assertSee('Reliability checks')
            ->assertSee('never used for discipline, privileges or release', false);
    }

    public function test_a_lecturer_who_does_not_teach_the_student_cannot_read_the_profile(): void
    {
        $student = $this->student();
        $this->counsellorTeaching($student);

        $stranger = User::factory()->create(['role' => 'lecturer', 'department' => 'VOC']);

        PsychologicalProfile::create([
            'user_id' => $student->id,
            'answers' => $this->steadyAnswers(),
            'completed_at' => now(),
        ]);

        // Same department, teaches none of their modules. 404 rather than
        // 403, so the status code does not confirm the profile exists.
        $this->actingAs($stranger)->get(route('profiling.review', $student))->assertNotFound();
    }

    public function test_a_student_cannot_reach_the_counsellors_view_of_anyone(): void
    {
        $student = $this->student();
        $other = $this->student();

        $this->actingAs($student)->get(route('profiling.review', $other))
            ->assertStatus(302);
    }

    public function test_a_counsellor_is_told_the_difference_between_declined_and_never_asked(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellorTeaching($student);

        $this->actingAs($counsellor)->get(route('profiling.review', $student))
            ->assertOk()
            ->assertSee('They have not been through the questionnaire yet.');

        PsychologicalProfile::create(['user_id' => $student->id, 'deferred_at' => now()]);

        $this->actingAs($counsellor->fresh())->get(route('profiling.review', $student->fresh()))
            ->assertOk()
            ->assertSee('put it aside', false);
    }
}
