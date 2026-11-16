<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Opening one assignment.
 *
 * Most of what matters here is what the page refuses to show. The URL
 * carries two ids a student can edit by hand, so the tests that earn their
 * place are the ones that try: another module's assignment, another
 * department's module, a module they are not enrolled in, and somebody
 * else's mark.
 */
class StudentAssignmentDetailTest extends TestCase
{
    use RefreshDatabase;

    private function module(string $code, string $department, User $lecturer): Course
    {
        return Course::create([
            'code' => $code,
            'name' => $code.' module',
            'department' => $department,
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
    }

    private function assignment(Course $course, string $title, string $when = '+7 days'): Assignment
    {
        return Assignment::create([
            'course_id' => $course->id,
            'title' => $title,
            'description' => "Brief for {$title}.",
            'due_date' => now()->modify($when),
            'total_marks' => 50,
        ]);
    }

    public function test_an_enrolled_student_sees_the_brief_in_full(): void
    {
        $student = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $assignment = $this->assignment($module, 'Portfolio Review');
        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        $this->actingAs($student)
            ->get(route('student.assignments.show', [$module, $assignment]))
            ->assertOk()
            ->assertSee('Portfolio Review')
            ->assertSee('Brief for Portfolio Review.')
            ->assertSee('50 marks')
            ->assertSee('Your submission');
    }

    public function test_it_shows_the_mark_and_the_feedback_once_graded(): void
    {
        $student = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $assignment = $this->assignment($module, 'Problem Set 1', '-10 days');
        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        Submission::create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'submitted_at' => now()->subDays(11),
            'score' => 41,
            'max_score' => 50,
            'feedback' => 'Clear reasoning throughout.',
        ]);

        // The list can only fit a mark; the feedback is the reason this
        // page exists.
        $this->actingAs($student)
            ->get(route('student.assignments.show', [$module, $assignment]))
            ->assertOk()
            ->assertSee('Clear reasoning throughout.')
            ->assertSee('41 / 50');
    }

    public function test_an_assignment_from_another_module_is_not_found(): void
    {
        $student = User::factory()->student('SPT')->create();
        $lecturer = User::factory()->lecturer('SPT')->create();

        $mine = $this->module('SPT101', 'SPT', $lecturer);
        $other = $this->module('SPT202', 'SPT', $lecturer);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $mine->id]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $other->id]);

        $elsewhere = $this->assignment($other, 'Not This One');

        // Both ids are real and both modules are the student's, but the
        // pairing is wrong. Without the scoped binding this would render
        // another module's brief under this module's heading.
        $this->actingAs($student)
            ->get("/courses/{$mine->id}/assignments/{$elsewhere->id}")
            ->assertNotFound();
    }

    public function test_a_module_the_student_is_not_enrolled_in_is_not_found(): void
    {
        $student = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $assignment = $this->assignment($module, 'Closed Book');

        // Same department, no enrollment.
        $this->actingAs($student)
            ->get("/courses/{$module->id}/assignments/{$assignment->id}")
            ->assertNotFound();
    }

    public function test_another_departments_assignment_is_not_found(): void
    {
        $student = User::factory()->student('SPT')->create();
        $peModule = $this->module('PE101', 'PE', User::factory()->lecturer('PE')->create());
        $assignment = $this->assignment($peModule, 'Doctrine Essay');

        // Even with an enrollment row written straight to the table, the
        // department boundary holds.
        Enrollment::create(['user_id' => $student->id, 'course_id' => $peModule->id]);

        $this->actingAs($student)
            ->get("/courses/{$peModule->id}/assignments/{$assignment->id}")
            ->assertNotFound();
    }

    public function test_it_never_shows_another_students_mark(): void
    {
        $mine = User::factory()->student('SPT')->create();
        $theirs = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $assignment = $this->assignment($module, 'Shared Task', '-5 days');

        foreach ([$mine, $theirs] as $s) {
            Enrollment::create(['user_id' => $s->id, 'course_id' => $module->id]);
        }

        Submission::create([
            'assignment_id' => $assignment->id,
            'user_id' => $theirs->id,
            'submitted_at' => now()->subDays(6),
            'score' => 48,
            'max_score' => 50,
            'feedback' => 'Outstanding work, top of the cohort.',
        ]);

        // The submission is loaded by assignment AND user. Loading it off
        // the assignment alone would put a classmate's mark on this page.
        $this->actingAs($mine)
            ->get(route('student.assignments.show', [$module, $assignment]))
            ->assertOk()
            ->assertDontSee('Outstanding work, top of the cohort.')
            // The rendered score, not the bare number: '48' on its own also
            // matches the Tailwind class w-48 on the search box, which makes
            // the assertion look meaningful while testing nothing.
            ->assertDontSee('48 / 50')
            // Their own empty state, overdue, with the form still offered:
            // a missed deadline does not close the hand-in.
            ->assertSee('The deadline has passed and you have not handed anything in.')
            ->assertSee('Hand in your work');
    }

    public function test_the_list_links_to_each_assignment(): void
    {
        $student = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $assignment = $this->assignment($module, 'Portfolio Review');
        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        $this->actingAs($student)
            ->get("/courses/{$module->id}?section=assignments")
            ->assertOk()
            ->assertSee(route('student.assignments.show', [$module, $assignment]), false);
    }

    public function test_a_lecturer_cannot_reach_the_student_page(): void
    {
        $lecturer = User::factory()->lecturer('SPT')->create();
        $module = $this->module('SPT101', 'SPT', $lecturer);
        $assignment = $this->assignment($module, 'Portfolio Review');

        // The student middleware guards the whole group; a lecturer has
        // their own view of the same assignment.
        $this->actingAs($lecturer)
            ->get("/courses/{$module->id}/assignments/{$assignment->id}")
            ->assertRedirect();
    }
}
