<?php

namespace Tests\Feature\Profiling;

use App\Models\ProfileAccess;
use App\Models\PsychologicalProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The two promises the system now actually keeps.
 *
 * "If something here is wrong, say so and it gets written down next to the
 * result" was printed on every participant's page with nothing behind it,
 * and anybody could read anybody's profile without leaving a trace. Both
 * are the kind of thing that is only noticed once it matters, so they are
 * pinned here.
 */
class AccountabilityTest extends TestCase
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

    private function profileFor(User $student): PsychologicalProfile
    {
        return PsychologicalProfile::create([
            'user_id' => $student->id, 'round' => 1,
            'answers' => [1 => 4, 2 => 4, 3 => 2, 4 => 2, 5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2,
                10 => 4, 11 => 2, 12 => 4, 13 => 4, 14 => 5, 15 => 1, 16 => 5],
            'started_at' => now(), 'completed_at' => now(), 'seconds_taken' => 300,
        ]);
    }

    public function test_a_disagreement_is_recorded_and_shown_to_the_person_who_made_it(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->profileFor($student);

        $this->actingAs($counsellor)
            ->post(route('profiling.note', $student), ['note' => 'Says the temper question was about one argument years ago.'])
            ->assertRedirect(route('profiling.review', $student));

        $profile = $student->fresh()->psychologicalProfile;

        $this->assertSame('Says the temper question was about one argument years ago.', $profile->participant_note);
        $this->assertSame($counsellor->id, $profile->noted_by);
        $this->assertNotNull($profile->noted_at);

        // The point of the promise: they can see it was kept.
        $this->actingAs($student->fresh())->get(route('profiling.results'))
            ->assertOk()
            ->assertSee('What you said about this')
            ->assertSee('one argument years ago', false);
    }

    public function test_a_note_can_be_withdrawn(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->profileFor($student);

        $this->actingAs($counsellor)->post(route('profiling.note', $student), ['note' => 'Disputes the mood questions.']);
        $this->actingAs($counsellor)->post(route('profiling.note', $student), ['note' => '']);

        $profile = $student->fresh()->psychologicalProfile;

        $this->assertNull($profile->participant_note);
        $this->assertNull($profile->noted_by);
    }

    public function test_a_note_cannot_be_written_by_someone_who_is_not_their_counsellor(): void
    {
        $student = $this->student();
        $this->profileFor($student);

        $stranger = User::factory()->create(['role' => 'lecturer', 'department' => 'VOC']);

        $this->actingAs($stranger)
            ->post(route('profiling.note', $student), ['note' => 'Anything'])
            ->assertNotFound();

        $this->assertNull($student->fresh()->psychologicalProfile->participant_note);
    }

    public function test_every_read_of_a_profile_is_recorded(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->profileFor($student);

        $this->actingAs($counsellor)->get(route('profiling.review', $student))->assertOk();

        $access = ProfileAccess::where('subject_id', $student->id)->first();

        $this->assertNotNull($access, 'reading a profile must leave a trace');
        $this->assertSame($counsellor->id, $access->reader_id);
        $this->assertSame(ProfileAccess::PROFILE, $access->context);
    }

    public function test_opening_the_plan_is_recorded_separately(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->profileFor($student);

        $this->actingAs($counsellor)->get(route('profiling.plan', $student))->assertOk();

        $this->assertSame(ProfileAccess::PLAN,
            ProfileAccess::where('subject_id', $student->id)->first()->context);
    }

    public function test_reading_your_own_profile_is_not_logged(): void
    {
        $student = $this->student();
        $this->profileFor($student);

        $this->actingAs($student->fresh())->get(route('profiling.results'))->assertOk();

        // Otherwise the list of who else has looked is buried under the
        // subject's own visits, which is the one thing it must not be.
        $this->assertSame(0, ProfileAccess::where('subject_id', $student->id)->count());
    }

    public function test_the_person_is_shown_who_has_read_their_profile(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->profileFor($student);

        $this->actingAs($counsellor)->get(route('profiling.review', $student));

        $this->actingAs($student->fresh())->get(route('profiling.results'))
            ->assertOk()
            ->assertSee('Who has read this')
            ->assertSee($counsellor->name);
    }
}
