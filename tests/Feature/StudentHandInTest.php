<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Handing work in.
 *
 * The interesting half is what the download refuses. A submission is the
 * one thing in NOVA a classmate must not read, and Course::visibleTo() is
 * no help there: it returns the module, and the classmate is on it too.
 */
class StudentHandInTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $lecturer;

    private Course $course;

    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->lecturer = User::factory()->lecturer('SPT')->create();
        $this->student = User::factory()->student('SPT')->create();

        $this->course = Course::create([
            'code' => 'SPT101',
            'name' => 'SPT101 module',
            'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);

        $this->assignment = Assignment::create([
            'course_id' => $this->course->id,
            'title' => 'Portfolio Review',
            'due_date' => now()->addWeek(),
            'total_marks' => 50,
        ]);
    }

    private function handIn(?User $as = null, ?UploadedFile $file = null)
    {
        return $this->actingAs($as ?? $this->student)->post(
            route('student.submissions.store', [$this->course, $this->assignment]),
            ['file' => $file ?? UploadedFile::fake()->create('my-essay.pdf', 64, 'application/pdf')],
        );
    }

    public function test_a_student_can_hand_work_in(): void
    {
        $this->handIn()->assertRedirect();

        $submission = Submission::where('user_id', $this->student->id)->first();

        $this->assertNotNull($submission);
        $this->assertSame('my-essay.pdf', $submission->original_name);
        $this->assertNotNull($submission->submitted_at);
        Storage::disk('public')->assertExists($submission->file_url);
    }

    public function test_handing_in_again_replaces_rather_than_adds(): void
    {
        $this->handIn();
        $first = Submission::where('user_id', $this->student->id)->first();

        $this->handIn(file: UploadedFile::fake()->create('second-go.pdf', 64, 'application/pdf'));

        // One row, one file. Two copies would leave the lecturer guessing
        // which to mark, and the old one would sit on disk forever.
        $this->assertSame(1, Submission::where('user_id', $this->student->id)->count());

        $second = Submission::where('user_id', $this->student->id)->first();
        $this->assertSame('second-go.pdf', $second->original_name);
        Storage::disk('public')->assertMissing($first->file_url);
        Storage::disk('public')->assertExists($second->file_url);
    }

    public function test_marked_work_can_no_longer_be_replaced(): void
    {
        $this->handIn();

        Submission::where('user_id', $this->student->id)->update([
            'score' => 41,
            'max_score' => 50,
        ]);

        $this->handIn(file: UploadedFile::fake()->create('sneaky.pdf', 64, 'application/pdf'))
            ->assertForbidden();

        $this->assertSame(
            'my-essay.pdf',
            Submission::where('user_id', $this->student->id)->value('original_name'),
        );
    }

    public function test_a_late_hand_in_is_accepted_and_said_to_be_late(): void
    {
        $this->assignment->update(['due_date' => now()->subDays(3)]);

        $this->handIn()
            ->assertRedirect()
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'after the deadline'));

        $this->assertNotNull(Submission::where('user_id', $this->student->id)->first());
    }

    public function test_an_unacceptable_file_type_is_refused(): void
    {
        $this->handIn(file: UploadedFile::fake()->create('payload.exe', 10))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Submission::count());
    }

    public function test_a_file_over_the_limit_is_refused(): void
    {
        $this->handIn(file: UploadedFile::fake()->create('huge.pdf', 11 * 1024, 'application/pdf'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Submission::count());
    }

    public function test_a_student_not_on_the_module_cannot_hand_in(): void
    {
        $outsider = User::factory()->student('SPT')->create();

        $this->handIn(as: $outsider)->assertNotFound();
        $this->assertSame(0, Submission::count());
    }

    public function test_a_student_from_another_department_cannot_hand_in(): void
    {
        $other = User::factory()->student('PE')->create();
        Enrollment::create(['user_id' => $other->id, 'course_id' => $this->course->id]);

        $this->handIn(as: $other)->assertNotFound();
        $this->assertSame(0, Submission::count());
    }

    /*
    |--------------------------------------------------------------------------
    | Reading the file back
    |--------------------------------------------------------------------------
    */

    public function test_the_student_can_download_their_own_work(): void
    {
        $this->handIn();
        $submission = Submission::first();

        $this->actingAs($this->student)
            ->get(route('submissions.file', $submission))
            ->assertOk()
            ->assertDownload('my-essay.pdf');
    }

    public function test_the_lecturer_can_download_it(): void
    {
        $this->handIn();

        $this->actingAs($this->lecturer)
            ->get(route('submissions.file', Submission::first()))
            ->assertOk();
    }

    public function test_a_classmate_cannot(): void
    {
        $this->handIn();

        $classmate = User::factory()->student('SPT')->create();
        Enrollment::create(['user_id' => $classmate->id, 'course_id' => $this->course->id]);

        // The module is visible to them, which is exactly why visibleTo()
        // on its own would have let this through.
        $this->actingAs($classmate)
            ->get(route('submissions.file', Submission::first()))
            ->assertNotFound();
    }

    public function test_a_lecturer_from_another_department_cannot(): void
    {
        $this->handIn();

        $this->actingAs(User::factory()->lecturer('PE')->create())
            ->get(route('submissions.file', Submission::first()))
            ->assertNotFound();
    }

    public function test_the_lecturer_sees_the_file_on_the_grading_screen(): void
    {
        $this->handIn();

        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=grades")
            ->assertOk()
            ->assertSee('my-essay.pdf');
    }

    public function test_the_assignment_page_offers_the_form(): void
    {
        $this->actingAs($this->student)
            ->get(route('student.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertSee('Hand in your work')
            ->assertSee(route('student.submissions.store', [$this->course, $this->assignment]), false);
    }

    public function test_the_form_closes_once_marked(): void
    {
        $this->handIn();

        Submission::where('user_id', $this->student->id)->update([
            'score' => 41,
            'max_score' => 50,
        ]);

        $this->actingAs($this->student)
            ->get(route('student.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertDontSee('Replace your work')
            ->assertSee('This has been marked, so it can no longer be replaced.');
    }
}
