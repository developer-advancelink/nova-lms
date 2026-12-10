<?php

namespace Tests\Feature\Profiling;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PsychologicalProfile;
use App\Models\RehabilitationPlan;
use App\Models\User;
use App\Support\Profiling\Needs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The counsellor's caseload, and the plans drawn from it.
 *
 * The rules here are about reach and about approval: who may see everybody,
 * who may not, that a plan starts life as a suggestion, and that revising
 * the assessment behind one takes the signature off it. The last is the
 * easiest to break and the worst to get wrong — a plan nobody agreed to
 * that looks exactly like one somebody did.
 */
class CaseloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenant.features.profiling' => true]);
    }

    private function counsellor(): User
    {
        return User::factory()->create([
            'role' => 'lecturer',
            'department' => 'VOC',
            'is_counsellor' => true,
        ]);
    }

    private function lecturer(): User
    {
        return User::factory()->create(['role' => 'lecturer', 'department' => 'VOC']);
    }

    private function student(string $name = 'A Participant'): User
    {
        return User::factory()->create(['role' => 'student', 'department' => 'VOC', 'name' => $name]);
    }

    private function completedProfile(User $student, bool $lowMood = false): PsychologicalProfile
    {
        return PsychologicalProfile::create([
            'user_id' => $student->id,
            'answers' => [1 => 4, 2 => 4, 3 => 2, 4 => 2, 5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2,
                10 => $lowMood ? 1 : 4, 11 => $lowMood ? 5 : 2, 12 => 4, 13 => 4, 14 => 5, 15 => 1, 16 => 5],
            'started_at' => now(),
            'completed_at' => now(),
            'seconds_taken' => 300,
        ]);
    }

    public function test_a_counsellor_reaches_every_participant_and_a_lecturer_does_not(): void
    {
        $counsellor = $this->counsellor();
        $lecturer = $this->lecturer();
        $student = $this->student();

        $this->assertTrue($counsellor->teaches($student), 'a caseload is everybody');
        $this->assertFalse($lecturer->teaches($student), 'a roster is not');

        $this->actingAs($counsellor)->get(route('profiling.caseload'))->assertOk();
        $this->actingAs($counsellor)->get(route('profiling.review', $student))->assertOk();

        // A lecturer keeps the roster screens and gets no caseload at all.
        $this->actingAs($lecturer)->get(route('profiling.caseload'))->assertNotFound();
        $this->actingAs($lecturer)->get(route('profiling.plans'))->assertNotFound();
        $this->actingAs($lecturer)->get(route('profiling.plan', $student))->assertNotFound();
    }

    public function test_the_caseload_is_absent_where_the_institution_did_not_buy_profiling(): void
    {
        config(['tenant.features.profiling' => false]);

        $this->actingAs($this->counsellor())->get(route('profiling.caseload'))->assertNotFound();
    }

    public function test_a_student_cannot_reach_the_caseload(): void
    {
        $this->actingAs($this->student())->get(route('profiling.caseload'))->assertStatus(302);
    }

    public function test_confirming_needs_drafts_a_plan_that_is_not_yet_approved(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->completedProfile($student);

        $this->actingAs($counsellor)
            ->post(route('profiling.plan.draft', $student), [
                'needs' => array_fill_keys(array_keys(Needs::ALL), Needs::HIGH),
            ])
            ->assertRedirect(route('profiling.plan', $student));

        $plan = RehabilitationPlan::where('user_id', $student->id)->first();

        $this->assertNotNull($plan);
        $this->assertTrue($plan->isDraft());
        $this->assertFalse($plan->isApproved(), 'a draft is a suggestion, not a plan');
        $this->assertNotEmpty($plan->programmes);
        $this->assertSame($counsellor->id, $plan->drafted_by);
    }

    public function test_a_positive_mood_screen_puts_the_wellbeing_review_first(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->completedProfile($student, lowMood: true);

        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $student), [
            'needs' => Needs::defaults($student->psychologicalProfile),
        ]);

        $programmes = RehabilitationPlan::where('user_id', $student->id)->first()->programmes;

        $this->assertStringContainsString('Wellbeing review', $programmes[0]['name'],
            'nothing should be scheduled before a psychologist has looked');
        $this->assertTrue($programmes[0]['required']);
    }

    public function test_approving_records_who_signed_it(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->completedProfile($student);

        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $student), [
            'needs' => Needs::defaults(null),
        ]);
        $this->actingAs($counsellor)->post(route('profiling.plan.approve', $student))->assertRedirect();

        $plan = RehabilitationPlan::where('user_id', $student->id)->first();

        $this->assertTrue($plan->isApproved());
        $this->assertSame($counsellor->id, $plan->approved_by);
        $this->assertNotNull($plan->approved_at);
    }

    public function test_revising_the_needs_withdraws_the_approval(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->completedProfile($student);

        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $student), [
            'needs' => Needs::defaults(null),
        ]);
        $this->actingAs($counsellor)->post(route('profiling.plan.approve', $student));

        $this->assertTrue(RehabilitationPlan::where('user_id', $student->id)->first()->isApproved());

        // A plan approved against one assessment is not approved against a
        // different one.
        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $student), [
            'needs' => array_fill_keys(array_keys(Needs::ALL), Needs::LOW),
        ]);

        $plan = RehabilitationPlan::where('user_id', $student->id)->first();

        $this->assertFalse($plan->isApproved(), 'revising the needs must take the signature off');
        $this->assertNull($plan->approved_by);
        $this->assertTrue($plan->isDraft());
    }

    public function test_a_plan_cannot_be_approved_before_it_is_drafted(): void
    {
        $student = $this->student();

        $this->actingAs($this->counsellor())
            ->post(route('profiling.plan.approve', $student))
            ->assertNotFound();
    }

    public function test_the_dashboard_queues_a_flagged_profile_above_paperwork(): void
    {
        $counsellor = $this->counsellor();

        $flagged = $this->student('Flagged Participant');
        $this->completedProfile($flagged, lowMood: true);

        $waiting = $this->student('Waiting Participant');
        $this->completedProfile($waiting);
        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $waiting), [
            'needs' => Needs::defaults(null),
        ]);

        $response = $this->actingAs($counsellor)->get(route('profiling.caseload'))->assertOk();

        $body = $response->getContent();

        $this->assertNotFalse(strpos($body, 'Flagged Participant'));
        $this->assertNotFalse(strpos($body, 'Waiting Participant'));
        $this->assertLessThan(
            strpos($body, 'Waiting Participant'),
            strpos($body, 'Flagged Participant'),
            'a positive mood screen outranks a draft awaiting a signature',
        );
    }

    public function test_the_plans_list_filters_on_what_is_outstanding(): void
    {
        $counsellor = $this->counsellor();

        $withPlan = $this->student('Has A Plan');
        $this->completedProfile($withPlan);
        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $withPlan), [
            'needs' => Needs::defaults(null),
        ]);

        $withoutProfile = $this->student('No Profile Here');

        // Scoped to the table: the alerts bell in the shared topbar names
        // whoever has a draft plan waiting, on every page.
        $table = $this->mainOf(
            $this->actingAs($counsellor)->get(route('profiling.plans', ['show' => 'awaiting']))->assertOk()
        );

        $this->assertStringContainsString('Has A Plan', $table);
        $this->assertStringNotContainsString('No Profile Here', $table);

        $table = $this->mainOf(
            $this->actingAs($counsellor)->get(route('profiling.plans', ['show' => 'no-profile']))->assertOk()
        );

        $this->assertStringContainsString('No Profile Here', $table);
        $this->assertStringNotContainsString('Has A Plan', $table);
    }

    public function test_the_programmes_screen_counts_only_confirmed_assessments(): void
    {
        $counsellor = $this->counsellor();
        $student = $this->student();
        $this->completedProfile($student);

        $this->actingAs($counsellor)->get(route('profiling.programmes'))
            ->assertOk()
            ->assertSee('No plans drafted yet.');

        $this->actingAs($counsellor)->post(route('profiling.plan.draft', $student), [
            'needs' => array_fill_keys(array_keys(Needs::ALL), Needs::HIGH),
        ]);

        $this->actingAs($counsellor)->get(route('profiling.programmes'))
            ->assertOk()
            ->assertSee('Literacy &amp; numeracy', false);
    }

    public function test_a_lecturer_who_teaches_the_student_still_reads_the_profile_but_gets_no_plan_button(): void
    {
        $lecturer = $this->lecturer();
        $student = $this->student();
        $this->completedProfile($student);

        $course = Course::create([
            'code' => 'VOC101', 'name' => 'Woodwork Workshop', 'department' => 'VOC',
            'lecturer_id' => $lecturer->id, 'start_date' => now()->subMonth(), 'end_date' => now()->addMonths(3),
        ]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($lecturer)->get(route('profiling.review', $student))
            ->assertOk()
            ->assertSee('The six areas')
            ->assertDontSee('Draw up a plan');
    }
}
