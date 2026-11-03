<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\User;
use App\Support\AssignmentSort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Where a student stands on each assignment, and the order that puts the work
 * they can still do at the top.
 *
 * The status is derived from the submission and the due date together. Before
 * this, two of the three places that showed it only read the due date, so an
 * assignment already handed in still said "Closed" — which is what most of the
 * reading half of this is about.
 */
class AssignmentStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $lecturer;
    private Course $course;

    /** @var array<string, Assignment> */
    private array $assignments = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create();
        $this->student = User::factory()->student('SPT')->create();

        $this->course = Course::create([
            'code' => 'SPT101', 'name' => 'Module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    private function assignment(string $title, string $due): Assignment
    {
        return $this->assignments[$title] = Assignment::create([
            'course_id' => $this->course->id,
            'title' => $title,
            'total_marks' => 100,
            'due_date' => $due,
        ]);
    }

    private function submit(Assignment $assignment, ?float $score = null): Submission
    {
        return Submission::create(array_filter([
            'assignment_id' => $assignment->id,
            'user_id' => $this->student->id,
            'submitted_at' => now()->subDay(),
            'score' => $score,
            'max_score' => $score === null ? null : 100,
        ], fn ($v) => $v !== null));
    }

    /**
     * One of each: two still open, two missed, one waiting, one marked.
     */
    private function spread(): void
    {
        $this->assignment('ONGOINGSOON', now()->addDays(2));
        $this->assignment('ONGOINGLATER', now()->addDays(10));
        $this->assignment('MISSEDRECENT', now()->subDays(5));
        $this->assignment('MISSEDOLD', now()->subDays(20));

        $this->submit($this->assignment('WAITING', now()->subDays(3)));
        $this->submit($this->assignment('MARKED', now()->subDays(7)), 80);
    }

    private function mine(): \Illuminate\Support\Collection
    {
        return AssignmentSort::index(
            Submission::where('user_id', $this->student->id)->get()
        );
    }

    /* ---------------------------------------------------------------------
     | The status itself
     * ------------------------------------------------------------------ */

    public function test_nothing_handed_in_and_still_open_is_ongoing(): void
    {
        $a = $this->assignment('A', now()->addDay());

        $this->assertSame(AssignmentStatus::Ongoing, AssignmentStatus::of($a, null));
    }

    public function test_nothing_handed_in_and_the_date_gone_is_not_submitted(): void
    {
        $a = $this->assignment('A', now()->subDay());

        $this->assertSame(AssignmentStatus::NotSubmitted, AssignmentStatus::of($a, null));
    }

    public function test_handed_in_and_unmarked_is_submitted(): void
    {
        $a = $this->assignment('A', now()->subDay());

        // Past its due date, but handed in: the clock alone is not the answer.
        $this->assertSame(AssignmentStatus::Submitted, AssignmentStatus::of($a, $this->submit($a)));
    }

    public function test_handed_in_and_marked_is_graded(): void
    {
        $a = $this->assignment('A', now()->subDay());

        $this->assertSame(AssignmentStatus::Graded, AssignmentStatus::of($a, $this->submit($a, 70)));
    }

    public function test_a_letter_typed_before_scores_existed_still_counts_as_marked(): void
    {
        $a = $this->assignment('A', now()->subDay());

        $old = Submission::create([
            'assignment_id' => $a->id,
            'user_id' => $this->student->id,
            'grade' => 'B+',
        ]);

        $this->assertSame(AssignmentStatus::Graded, AssignmentStatus::of($a, $old));
    }

    /* ---------------------------------------------------------------------
     | The order
     * ------------------------------------------------------------------ */

    private function groupTitles(string $sort): array
    {
        return AssignmentSort::groups($this->course->assignments()->get(), $this->mine(), $sort)
            ->map(fn (array $group) => [
                $group['status']?->value,
                $group['assignments']->pluck('title')->all(),
            ])
            ->all();
    }

    public function test_status_order_leads_with_what_can_still_be_done(): void
    {
        $this->spread();

        $this->assertSame([
            // Ongoing first, soonest due at the top: the next thing to do.
            ['ongoing', ['ONGOINGSOON', 'ONGOINGLATER']],
            // Then what was missed, most recent first, like any other history.
            ['not_submitted', ['MISSEDRECENT', 'MISSEDOLD']],
            ['submitted', ['WAITING']],
            ['graded', ['MARKED']],
        ], $this->groupTitles('status'));
    }

    public function test_a_group_with_nothing_in_it_is_not_shown(): void
    {
        $this->assignment('ONLYONE', now()->addDay());

        // One heading, not four with three empties under them.
        $this->assertSame([['ongoing', ['ONLYONE']]], $this->groupTitles('status'));
    }

    public function test_the_flat_orders_come_through_as_one_unlabelled_group(): void
    {
        $this->spread();

        [$status, $titles] = $this->groupTitles('due')[0];

        $this->assertNull($status, 'A flat order has no heading.');
        $this->assertSame(
            ['MISSEDOLD', 'MARKED', 'MISSEDRECENT', 'WAITING', 'ONGOINGSOON', 'ONGOINGLATER'],
            $titles
        );
    }

    public function test_due_date_can_be_reversed(): void
    {
        $this->spread();

        [, $titles] = $this->groupTitles('due_desc')[0];

        $this->assertSame('ONGOINGLATER', $titles[0]);
        $this->assertSame('MISSEDOLD', end($titles));
    }

    public function test_titles_can_be_sorted_alphabetically(): void
    {
        $this->spread();

        [, $titles] = $this->groupTitles('title')[0];

        $this->assertSame(['MARKED', 'MISSEDOLD', 'MISSEDRECENT', 'ONGOINGLATER', 'ONGOINGSOON', 'WAITING'], $titles);
    }

    public function test_an_unknown_order_falls_back_rather_than_failing(): void
    {
        $this->assertSame(AssignmentSort::DEFAULT, AssignmentSort::from('; drop table assignments'));
        $this->assertSame(AssignmentSort::DEFAULT, AssignmentSort::from(null));
    }

    /* ---------------------------------------------------------------------
     | The screens
     * ------------------------------------------------------------------ */

    public function test_the_assignments_tab_groups_by_status(): void
    {
        $this->spread();

        $html = $this->actingAs($this->student)
            ->get("/courses/{$this->course->id}?section=assignments")
            ->assertOk()
            ->assertSee('Ongoing')
            ->assertSee('Not submitted')
            ->assertSee('Submitted')
            ->getContent();

        $this->assertLessThan(
            strpos($html, 'MISSEDRECENT'),
            strpos($html, 'ONGOINGSOON'),
            'Work that can still be done belongs above work that cannot.'
        );

        $this->assertLessThan(
            strpos($html, 'MARKED'),
            strpos($html, 'WAITING'),
            'Waiting on a mark belongs above work already marked.'
        );
    }

    public function test_the_assignments_tab_reorders_from_the_url(): void
    {
        $this->spread();

        $html = $this->actingAs($this->student)
            ->get("/courses/{$this->course->id}?section=assignments&order=title")
            ->assertOk()
            ->getContent();

        $this->assertLessThan(
            strpos($html, 'WAITING'),
            strpos($html, 'MARKED'),
            'Alphabetical order should put MARKED above WAITING.'
        );
    }

    public function test_a_hand_typed_order_does_not_break_the_page(): void
    {
        $this->spread();

        $this->actingAs($this->student)
            ->get("/courses/{$this->course->id}?section=assignments&order=nonsense")
            ->assertOk();
    }

    public function test_submitted_work_no_longer_reads_as_closed(): void
    {
        // The bug this replaces: the home card and the assignments tab read
        // the due date alone, so handed-in work past its date said "Closed".
        $late = $this->assignment('HANDEDIN', now()->subDays(2));
        $this->submit($late);

        foreach (['home', 'assignments'] as $section) {
            $this->actingAs($this->student)
                ->get("/courses/{$this->course->id}?section={$section}")
                ->assertOk()
                ->assertSee('HANDEDIN')
                ->assertSee('Submitted')
                ->assertDontSee('Closed');
        }
    }

    public function test_the_dashboard_to_do_list_speaks_the_same_language(): void
    {
        $this->spread();

        $html = $this->actingAs($this->student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ongoing')
            ->assertSee('Not submitted')
            // The old wording is gone: one list must not call a status
            // something the module pages do not.
            ->assertDontSee('Overdue')
            // Handed-in work has nothing left to do, so it stays off the list.
            ->assertDontSee('WAITING')
            ->assertDontSee('MARKED')
            ->getContent();

        $this->assertLessThan(
            strpos($html, 'MISSEDRECENT'),
            strpos($html, 'ONGOINGSOON'),
            'What can still be done belongs above what was missed, here too.'
        );
    }

    public function test_the_two_lists_on_the_page_keep_their_own_parameters(): void
    {
        $this->spread();

        // The gradebook reads `sort` and the assignments tab reads `order`, so
        // one tab's choice can never be read as the other's.
        $this->actingAs($this->student)
            ->get("/courses/{$this->course->id}?section=grades&sort=highest")
            ->assertOk()
            ->assertSee('Highest grade first');

        $this->actingAs($this->student)
            ->get("/courses/{$this->course->id}?section=assignments&order=due")
            ->assertOk()
            ->assertSee('Due date (soonest)');
    }
}
