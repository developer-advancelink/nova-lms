<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\User;
use App\Support\GradeSort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ordering the two gradebooks.
 *
 * The interesting cases are all about ungraded rows: they have no score, so
 * they must not land at either end of a score order and read as a result
 * somebody was given.
 */
class GradeSortTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private Course $course;
    private Assignment $assignment;

    /** @var array<string, User> */
    private array $students = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr Rashid']);

        $this->course = Course::create([
            'code' => 'SPT101', 'name' => 'Module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        $this->assignment = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Assignment 1',
            'total_marks' => 100,
            'due_date' => '2026-06-01 23:59:00',
        ]);

        // Zara scores highest, Ahmad lowest, Mei is not marked at all.
        foreach ([['Ahmad', 40], ['Mei', null], ['Zara', 90]] as [$name, $score]) {
            $student = User::factory()->student('SPT')->create(['name' => $name]);
            Enrollment::create(['user_id' => $student->id, 'course_id' => $this->course->id]);
            $this->students[$name] = $student;

            if ($score !== null) {
                Submission::create([
                    'assignment_id' => $this->assignment->id,
                    'user_id' => $student->id,
                    'score' => $score,
                    'max_score' => 100,
                ]);
            }
        }

        $this->course->load('students', 'assignments.submissions');
        $this->assignment->load('submissions');
    }

    private function order(string $sort): array
    {
        return GradeSort::students($this->course->students, $this->assignment, $sort)
            ->pluck('name')
            ->all();
    }

    /* ---------------------------------------------------------------------
     | Lecturer gradebook
     * ------------------------------------------------------------------ */

    public function test_the_default_is_alphabetical(): void
    {
        $this->assertSame(['Ahmad', 'Mei', 'Zara'], $this->order(GradeSort::LECTURER_DEFAULT));
    }

    public function test_names_can_be_reversed(): void
    {
        $this->assertSame(['Zara', 'Mei', 'Ahmad'], $this->order('name_desc'));
    }

    public function test_highest_first_puts_the_unmarked_student_last(): void
    {
        // Mei has no score. Sorting her to the top would read as a zero.
        $this->assertSame(['Zara', 'Ahmad', 'Mei'], $this->order('highest'));
    }

    public function test_lowest_first_also_puts_the_unmarked_student_last(): void
    {
        $this->assertSame(['Ahmad', 'Zara', 'Mei'], $this->order('lowest'));
    }

    public function test_needs_grading_is_how_you_find_the_unmarked(): void
    {
        $this->assertSame(['Mei', 'Ahmad', 'Zara'], $this->order('ungraded'));
    }

    public function test_an_unknown_sort_falls_back_rather_than_failing(): void
    {
        $sort = GradeSort::from('; drop table users', GradeSort::LECTURER_OPTIONS, GradeSort::LECTURER_DEFAULT);

        $this->assertSame(GradeSort::LECTURER_DEFAULT, $sort);
    }

    /* ---------------------------------------------------------------------
     | Student gradebook
     * ------------------------------------------------------------------ */

    private function submissionsFor(User $student)
    {
        return Submission::where('user_id', $student->id)->with('assignment')->get();
    }

    public function test_a_students_grades_sort_by_score_and_by_assignment(): void
    {
        $student = $this->students['Zara'];

        $second = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Another task',
            'total_marks' => 100,
            'due_date' => '2026-07-01 23:59:00',
        ]);

        Submission::create([
            'assignment_id' => $second->id,
            'user_id' => $student->id,
            'score' => 20,
            'max_score' => 100,
        ]);

        $titles = fn (string $sort) => GradeSort::submissions($this->submissionsFor($student), $sort)
            ->map(fn ($s) => $s->assignment->title)
            ->all();

        $this->assertSame(['Assignment 1', 'Another task'], $titles('highest'));
        $this->assertSame(['Another task', 'Assignment 1'], $titles('lowest'));
        $this->assertSame(['Another task', 'Assignment 1'], $titles('assignment'));
    }

    public function test_awaiting_a_grade_comes_first_when_asked_for(): void
    {
        $student = $this->students['Zara'];

        $pending = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Unmarked task',
            'total_marks' => 100,
            'due_date' => '2026-08-01 23:59:00',
        ]);

        Submission::create([
            'assignment_id' => $pending->id,
            'user_id' => $student->id,
        ]);

        $titles = GradeSort::submissions($this->submissionsFor($student), 'pending')
            ->map(fn ($s) => $s->assignment->title)
            ->all();

        $this->assertSame('Unmarked task', $titles[0]);
    }

    /* ---------------------------------------------------------------------
     | The screens
     * ------------------------------------------------------------------ */

    public function test_the_lecturer_gradebook_reorders_from_the_url(): void
    {
        $response = $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=grades&assignment={$this->assignment->id}&sort=ungraded")
            ->assertOk();

        $html = $response->getContent();

        // Mei is unmarked, so "needs grading" must place her above Ahmad.
        $this->assertLessThan(
            strpos($html, 'Ahmad'),
            strpos($html, 'Mei'),
            'The unmarked student should sort to the top under "needs grading".'
        );
    }

    public function test_the_student_gradebook_offers_its_own_options(): void
    {
        $this->actingAs($this->students['Zara'])
            ->get("/courses/{$this->course->id}?section=grades")
            ->assertOk()
            ->assertSee('Sort by')
            ->assertSee('Highest grade first')
            // The lecturer's options are about other people, so they must not
            // appear on a student's own gradebook.
            ->assertDontSee('Student name (A–Z)', false)
            ->assertDontSee('Needs grading first');
    }

    public function test_a_hand_typed_sort_does_not_break_the_page(): void
    {
        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=grades&sort=nonsense")
            ->assertOk();
    }
}
