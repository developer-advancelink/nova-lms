<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The gradebook opens on a list and drills into one assignment.
 *
 * Every cohort rendered on one page meant a module with a term of work behind
 * it answered "who still needs marking?" with several screens of scrolling and
 * a form per student per assignment. These pin the two states, and the rule
 * that the chosen assignment has to belong to the module being looked at.
 */
class LecturerGradebookTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private Course $course;
    private Assignment $first;
    private Assignment $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create();

        $this->course = $this->module('SPT101');

        $this->first = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Field Plot Layout',
            'total_marks' => 50,
            'due_date' => '2026-06-01 23:59:00',
        ]);

        $this->second = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Nursery Report',
            'total_marks' => 40,
            'due_date' => '2026-06-08 23:59:00',
        ]);

        $student = User::factory()->student('SPT')->create(['name' => 'Hakim Danial']);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $this->course->id]);
    }

    private function module(string $code): Course
    {
        return Course::create([
            'code' => $code, 'name' => $code.' module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);
    }

    private function gradebook(array $query = [])
    {
        return $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?".http_build_query($query + ['section' => 'grades']));
    }

    public function test_it_lists_the_assignments_and_marks_nobody_yet(): void
    {
        $this->gradebook()
            ->assertOk()
            ->assertSee('Field Plot Layout')
            ->assertSee('Nursery Report')
            // The point of the list: no cohort is rendered until one is
            // chosen, so the page cannot grow with the term.
            ->assertDontSee('Hakim Danial')
            ->assertDontSee('name="score"', false);
    }

    public function test_picking_an_assignment_opens_its_cohort(): void
    {
        $this->gradebook(['assignment' => $this->first->id])
            ->assertOk()
            ->assertSee('Field Plot Layout')
            ->assertSee('Hakim Danial')
            // The marking row itself: a score box and somewhere to write.
            ->assertSee('name="score"', false)
            ->assertSee('name="feedback"', false);
    }

    public function test_only_the_chosen_assignment_is_rendered(): void
    {
        $html = $this->gradebook(['assignment' => $this->first->id])->getContent();

        // One marking form per student, for one assignment — not one per
        // student per assignment, which is the whole reason for the list.
        $this->assertSame(
            1,
            substr_count($html, 'name="score"'),
            'The gradebook rendered a marking row for more than the chosen assignment.'
        );
    }

    public function test_reordering_the_cohort_keeps_the_assignment_open(): void
    {
        // The sort control is a GET form, so it has to carry the choice with
        // it or changing the order drops the marker back to the list.
        $this->gradebook(['assignment' => $this->first->id, 'sort' => 'ungraded'])
            ->assertOk()
            ->assertSee('Hakim Danial')
            ->assertSee('name="score"', false);
    }

    public function test_an_assignment_from_another_module_is_not_opened(): void
    {
        $other = $this->module('SPT202');

        $theirs = Assignment::create([
            'course_id' => $other->id,
            'title' => 'Someone Elses Work',
            'total_marks' => 100,
            'due_date' => '2026-06-01 23:59:00',
        ]);

        // Hand-edited ?assignment= pointing at a different module. It resolves
        // against this module's own assignments, so it simply comes back as
        // the list rather than marking work from somewhere else.
        $this->gradebook(['assignment' => $theirs->id])
            ->assertOk()
            ->assertDontSee('Someone Elses Work')
            ->assertSee('Field Plot Layout')
            ->assertDontSee('name="score"', false);
    }
}
