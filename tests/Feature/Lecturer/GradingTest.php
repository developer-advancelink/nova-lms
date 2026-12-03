<?php

namespace Tests\Feature\Lecturer;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\User;
use App\Support\GradeScale;
use App\Support\ModuleOutline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Scores, derived letter grades, and the module outline's week/type grouping.
 *
 * The point of recording marks is that a grade can be checked against them, so
 * these tests pin that the letter is always derived from the score and the two
 * can never disagree.
 */
class GradingTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private Course $course;
    private Assignment $assignment;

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

        $this->assignment = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Database Design',
            'week' => '2',
            'total_marks' => 50,
            'due_date' => '2026-06-01',
        ]);
    }

    private function gradeUrl(): string
    {
        return "/lecturer/courses/{$this->course->id}/assignments/{$this->assignment->id}/grade/{$this->student->id}";
    }

    /* ------------------------------------------------------------------ */

    public function test_the_grade_scale_bands_are_correct_at_their_boundaries(): void
    {
        $this->assertSame('A', GradeScale::letterFor(80));
        $this->assertSame('A-', GradeScale::letterFor(79.9));
        $this->assertSame('A-', GradeScale::letterFor(75));
        $this->assertSame('B+', GradeScale::letterFor(74.9));
        $this->assertSame('C', GradeScale::letterFor(50));
        $this->assertSame('D', GradeScale::letterFor(40));
        $this->assertSame('F', GradeScale::letterFor(39.9));
        $this->assertSame('F', GradeScale::letterFor(0));
        $this->assertNull(GradeScale::letterFor(null));
    }

    public function test_saving_a_score_derives_the_percentage_and_letter(): void
    {
        $this->actingAs($this->lecturer)
            ->post($this->gradeUrl(), ['score' => 39, 'feedback' => 'Good structure.'])
            ->assertRedirect();

        $submission = Submission::first();

        $this->assertEquals(39, $submission->score);
        // Denominator snapshotted from the assignment.
        $this->assertEquals(50, $submission->max_score);
        $this->assertSame(78.0, $submission->percentage());
        $this->assertSame('A-', $submission->letterGrade());
        // Stored grade agrees with the derived one.
        $this->assertSame('A-', $submission->grade);
        $this->assertSame('39 / 50', $submission->scoreLabel());
    }

    public function test_a_score_above_the_assignment_total_is_rejected(): void
    {
        $this->actingAs($this->lecturer)
            ->post($this->gradeUrl(), ['score' => 51])
            ->assertSessionHasErrors('score');

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_a_negative_score_is_rejected(): void
    {
        $this->actingAs($this->lecturer)
            ->post($this->gradeUrl(), ['score' => -1])
            ->assertSessionHasErrors('score');
    }

    public function test_clearing_the_score_clears_the_derived_grade(): void
    {
        $this->actingAs($this->lecturer)->post($this->gradeUrl(), ['score' => 39]);
        $this->assertSame('A-', Submission::first()->grade);

        $this->actingAs($this->lecturer)->post($this->gradeUrl(), ['score' => '']);

        $submission = Submission::first();
        $this->assertNull($submission->score);
        $this->assertNull($submission->grade);
        $this->assertFalse($submission->hasScore());
        $this->assertNull($submission->percentage());
    }

    public function test_changing_the_assignment_total_does_not_move_already_marked_work(): void
    {
        $this->actingAs($this->lecturer)->post($this->gradeUrl(), ['score' => 39]);

        // The lecturer later re-scales the assignment.
        $this->assignment->update(['total_marks' => 100]);

        $submission = Submission::first()->fresh();

        // Still 39/50 = 78%, not 39/100 = 39%.
        $this->assertEquals(50, $submission->max_score);
        $this->assertSame(78.0, $submission->percentage());
        $this->assertSame('A-', $submission->letterGrade());
    }

    public function test_an_assignment_without_a_total_falls_back_to_100(): void
    {
        $this->assignment->update(['total_marks' => null]);

        $this->assertSame(100, $this->assignment->fresh()->marksTotal());

        $this->actingAs($this->lecturer)->post($this->gradeUrl(), ['score' => 65]);

        $this->assertSame('B', Submission::first()->letterGrade());
    }

    public function test_a_legacy_letter_grade_with_no_score_still_displays(): void
    {
        // Rows marked before scores existed keep their typed letter.
        $submission = Submission::create([
            'assignment_id' => $this->assignment->id,
            'user_id' => $this->student->id,
            'grade' => 'B+',
        ]);

        $this->assertFalse($submission->hasScore());
        $this->assertNull($submission->percentage());
        $this->assertSame('B+', $submission->letterGrade());
    }

    public function test_the_class_average_covers_only_scored_submissions(): void
    {
        $other = User::factory()->student('SPT')->create();
        Enrollment::create(['user_id' => $other->id, 'course_id' => $this->course->id]);

        Submission::create([
            'assignment_id' => $this->assignment->id,
            'user_id' => $this->student->id,
            'score' => 40, 'max_score' => 50,
        ]);
        // Ungraded: must not drag the average down as a zero.
        Submission::create([
            'assignment_id' => $this->assignment->id,
            'user_id' => $other->id,
        ]);

        $this->assertSame(80.0, $this->assignment->fresh()->load('submissions')->averagePercentage());
    }

    /* ------------------------------------------------------------------ */

    public function test_the_module_outline_groups_by_week_then_type(): void
    {
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'W1 Slides', 'type' => 'slides', 'week' => '1']);
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'W1 Tutorial', 'type' => 'tutorial', 'week' => 'Week 1']);
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'W2 Notes', 'type' => 'notes', 'week' => '2']);

        $outline = ModuleOutline::forCourse($this->course->fresh()->load(['materials', 'assignments']));

        // "1" and "Week 1" are the same week, not two blocks.
        $this->assertSame(['Week 1', 'Week 2'], array_keys($outline));
        $this->assertSame(['slides', 'tutorial'], array_keys($outline['Week 1']));
        // The assignment is in week 2 and closes that week.
        $this->assertSame(['notes', 'assignment'], array_keys($outline['Week 2']));
    }

    public function test_items_without_a_week_fall_into_an_unscheduled_block_last(): void
    {
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'Handbook', 'type' => 'notes', 'week' => null]);

        $outline = ModuleOutline::forCourse($this->course->fresh()->load(['materials', 'assignments']));

        $this->assertSame(ModuleOutline::UNSCHEDULED, array_key_last($outline));
    }

    public function test_weeks_sort_numerically_not_alphabetically(): void
    {
        foreach (['10', '2', '1'] as $week) {
            CourseMaterial::create([
                'course_id' => $this->course->id,
                'title' => "Slides {$week}", 'type' => 'slides', 'week' => $week,
            ]);
        }

        $outline = ModuleOutline::forCourse($this->course->fresh()->load(['materials', 'assignments']));

        // Week 10 last, not between 1 and 2.
        $this->assertSame(['Week 1', 'Week 2', 'Week 10'], array_keys($outline));
    }

    public function test_a_type_the_lecturer_named_gets_its_own_group(): void
    {
        // This used to be folded into 'notes' so that nothing vanished from
        // the outline. Lecturers can name their own type now, so a type NOVA
        // does not ship keeps its name and heads its own block instead.
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'Mystery', 'type' => 'podcast', 'week' => '1']);

        $outline = ModuleOutline::forCourse($this->course->fresh()->load(['materials', 'assignments']));

        $this->assertArrayHasKey('podcast', $outline['Week 1']);
        $this->assertSame('Mystery', $outline['Week 1']['podcast'][0]->model->title);
        $this->assertSame('Podcast', ModuleOutline::label('podcast'));
    }

    public function test_a_named_type_sorts_after_the_built_in_ones_and_before_assignments(): void
    {
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'Deck', 'type' => 'slides', 'week' => '1']);
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'Reading', 'type' => 'case study', 'week' => '1']);
        Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Week one task',
            'week' => '1',
            'due_date' => now()->addWeek(),
        ]);

        $outline = ModuleOutline::forCourse($this->course->fresh()->load(['materials', 'assignments']));

        // Materials first in their shipped order, then anything named, then
        // the week's assignments, which always close it.
        $this->assertSame(
            ['slides', 'case study', 'assignment'],
            array_values(array_filter(
                array_keys($outline['Week 1']),
                fn ($k) => in_array($k, ['slides', 'case study', 'assignment'], true),
            )),
        );
    }

    public function test_assignment_is_refused_as_a_named_type(): void
    {
        // Assignments are not materials. A module filed under that word would
        // land in the week's assignment block, which cannot draw it.
        $this->assertSame('notes', ModuleOutline::normaliseType('assignment'));
        $this->assertSame('notes', ModuleOutline::normaliseType('  '));
    }

    public function test_a_named_type_is_case_folded_so_it_groups_once(): void
    {
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'One', 'type' => 'Case Study', 'week' => '1']);
        CourseMaterial::create(['course_id' => $this->course->id, 'title' => 'Two', 'type' => 'case study', 'week' => '1']);

        $outline = ModuleOutline::forCourse($this->course->fresh()->load(['materials', 'assignments']));

        $this->assertCount(2, $outline['Week 1']['case study']);
    }
}
