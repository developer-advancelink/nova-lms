<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Handing work in, as a set of files.
 *
 * Two halves earn their place here. One is that adding ADDS: a report and
 * its appendix are one submission, and an upload that quietly replaced the
 * last one would lose half the work. The other is what the download
 * refuses — a submission is the one thing in NOVA a classmate must not
 * read, and Course::visibleTo() is no help there, because the classmate is
 * on the module too.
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

    /** @param list<string> $names */
    private function handIn(array $names = ['my-essay.pdf'], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->student)->post(
            route('student.submissions.store', [$this->course, $this->assignment]),
            ['files' => array_map(
                fn ($n) => UploadedFile::fake()->create($n, 64, 'application/pdf'),
                $names,
            )],
        );
    }

    private function submission(): ?Submission
    {
        return Submission::where('user_id', $this->student->id)->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Handing in
    |--------------------------------------------------------------------------
    */

    public function test_a_student_can_hand_in_several_files_at_once(): void
    {
        $this->handIn(['report.pdf', 'appendix.pdf'])->assertRedirect();

        $submission = $this->submission();

        $this->assertNotNull($submission);
        $this->assertCount(2, $submission->files);
        $this->assertEqualsCanonicalizing(
            ['report.pdf', 'appendix.pdf'],
            $submission->files->pluck('original_name')->all(),
        );

        foreach ($submission->files as $file) {
            Storage::disk('public')->assertExists($file->file_url);
            $this->assertSame(64 * 1024, $file->size);
        }
    }

    public function test_handing_in_again_adds_rather_than_replaces(): void
    {
        $this->handIn(['report.pdf']);
        $this->handIn(['appendix.pdf']);

        // One submission, two files. Replacing would have lost the report.
        $this->assertSame(1, Submission::count());
        $this->assertCount(2, $this->submission()->files);
    }

    public function test_the_hand_in_time_moves_with_the_latest_file(): void
    {
        $this->travelTo(now()->subDays(2));
        $this->handIn(['report.pdf']);
        $first = $this->submission()->submitted_at;

        $this->travelBack();
        $this->handIn(['appendix.pdf']);

        $this->assertTrue($this->submission()->submitted_at->gt($first));
    }

    public function test_a_late_hand_in_is_accepted_and_said_to_be_late(): void
    {
        $this->assignment->update(['due_date' => now()->subDays(3)]);

        $this->handIn()
            ->assertRedirect()
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'after the deadline'));

        $this->assertNotNull($this->submission());
    }

    public function test_a_late_submission_says_so_and_by_how_much(): void
    {
        $this->assignment->update(['due_date' => now()->subDays(3)->subHours(4)]);
        $this->handIn(['report.pdf']);

        $this->actingAs($this->student)
            ->get(route('student.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertSee('Late Submission')
            // Absolute and two-part, so a student can see how far over they
            // were without working it out from two timestamps.
            ->assertSee('3 days 4 hours after the deadline');
    }

    public function test_the_lecturer_sees_which_work_was_late(): void
    {
        $this->assignment->update(['due_date' => now()->subDays(3)->subHours(4)]);
        $this->handIn(['report.pdf']);

        // Scanning a cohort, the marker should not have to compare
        // timestamps row by row to find the late ones.
        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=grades&assignment={$this->assignment->id}")
            ->assertOk()
            ->assertSee('Late · 3 days 4 hours');
    }

    public function test_the_lecturer_sees_no_late_marker_on_punctual_work(): void
    {
        $this->handIn(['report.pdf']);

        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=grades&assignment={$this->assignment->id}")
            ->assertOk()
            ->assertDontSee('Late ·');
    }

    public function test_work_handed_in_on_time_says_nothing_about_lateness(): void
    {
        $this->handIn(['report.pdf']);

        $this->actingAs($this->student)
            ->get(route('student.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertDontSee('Late Submission');
    }

    /*
    |--------------------------------------------------------------------------
    | Taking a file back out
    |--------------------------------------------------------------------------
    */

    public function test_a_student_can_remove_one_file_and_keep_the_rest(): void
    {
        $this->handIn(['report.pdf', 'appendix.pdf']);

        $appendix = SubmissionFile::where('original_name', 'appendix.pdf')->first();

        $this->actingAs($this->student)
            ->delete(route('submissions.file.destroy', $appendix))
            ->assertRedirect();

        $this->assertCount(1, $this->submission()->fresh()->files);
        $this->assertSame('report.pdf', $this->submission()->files->first()->original_name);
        Storage::disk('public')->assertMissing($appendix->file_url);
    }

    public function test_removing_the_last_file_clears_the_submission(): void
    {
        $this->handIn(['only.pdf']);
        $file = SubmissionFile::first();

        $this->actingAs($this->student)
            ->delete(route('submissions.file.destroy', $file))
            ->assertRedirect();

        // An empty submission row would have the page report that work was
        // handed in when none was.
        $this->assertNull($this->submission());
    }

    public function test_removing_the_last_file_keeps_a_row_that_carries_feedback(): void
    {
        $this->handIn(['only.pdf']);

        $this->submission()->update(['feedback' => 'Resubmit this, please.']);

        $this->actingAs($this->student)
            ->delete(route('submissions.file.destroy', SubmissionFile::first()));

        // What the lecturer wrote is not the student's to delete.
        $this->assertNotNull($this->submission());
        $this->assertSame('Resubmit this, please.', $this->submission()->feedback);
    }

    public function test_a_classmate_cannot_remove_your_file(): void
    {
        $this->handIn(['report.pdf']);

        $classmate = User::factory()->student('SPT')->create();
        Enrollment::create(['user_id' => $classmate->id, 'course_id' => $this->course->id]);

        $this->actingAs($classmate)
            ->delete(route('submissions.file.destroy', SubmissionFile::first()))
            ->assertNotFound();

        $this->assertCount(1, $this->submission()->files);
    }

    public function test_a_lecturer_cannot_remove_it_either(): void
    {
        $this->handIn(['report.pdf']);

        // A lecturer who disagrees with a submission marks it accordingly.
        $this->actingAs($this->lecturer)
            ->delete(route('submissions.file.destroy', SubmissionFile::first()))
            ->assertNotFound();

        $this->assertCount(1, $this->submission()->files);
    }

    /*
    |--------------------------------------------------------------------------
    | Once it is marked
    |--------------------------------------------------------------------------
    */

    public function test_marked_work_takes_no_more_files(): void
    {
        $this->handIn(['report.pdf']);
        $this->submission()->update(['score' => 41, 'max_score' => 50]);

        $this->handIn(['sneaky.pdf'])->assertForbidden();

        $this->assertCount(1, $this->submission()->fresh()->files);
    }

    public function test_marked_work_cannot_have_files_removed(): void
    {
        $this->handIn(['report.pdf']);
        $this->submission()->update(['score' => 41, 'max_score' => 50]);

        $this->actingAs($this->student)
            ->delete(route('submissions.file.destroy', SubmissionFile::first()))
            ->assertForbidden();

        $this->assertCount(1, $this->submission()->fresh()->files);
    }

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    */

    public function test_the_cap_counts_what_is_already_there(): void
    {
        $this->handIn(array_map(fn ($i) => "part-{$i}.pdf", range(1, Submission::MAX_FILES)));
        $this->assertCount(Submission::MAX_FILES, $this->submission()->files);

        $this->handIn(['one-too-many.pdf'])->assertSessionHasErrors('files');

        $this->assertCount(Submission::MAX_FILES, $this->submission()->fresh()->files);
    }

    public function test_an_unacceptable_file_type_is_refused(): void
    {
        $this->actingAs($this->student)->post(
            route('student.submissions.store', [$this->course, $this->assignment]),
            ['files' => [UploadedFile::fake()->create('payload.exe', 10)]],
        )->assertSessionHasErrors('files.0');

        $this->assertSame(0, Submission::count());
    }

    public function test_a_file_over_the_limit_is_refused(): void
    {
        $this->actingAs($this->student)->post(
            route('student.submissions.store', [$this->course, $this->assignment]),
            ['files' => [UploadedFile::fake()->create('huge.pdf', 11 * 1024, 'application/pdf')]],
        )->assertSessionHasErrors('files.0');

        $this->assertSame(0, Submission::count());
    }

    public function test_a_refused_upload_leaves_no_empty_submission_behind(): void
    {
        $this->actingAs($this->student)->post(
            route('student.submissions.store', [$this->course, $this->assignment]),
            ['files' => []],
        )->assertSessionHasErrors('files');

        // The row is created only once the checks pass; otherwise the page
        // would say work had been handed in with nothing attached.
        $this->assertSame(0, Submission::count());
    }

    /*
    |--------------------------------------------------------------------------
    | Who may do any of this
    |--------------------------------------------------------------------------
    */

    public function test_a_student_not_on_the_module_cannot_hand_in(): void
    {
        $this->handIn(as: User::factory()->student('SPT')->create())->assertNotFound();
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
    | Reading the files back
    |--------------------------------------------------------------------------
    */

    public function test_the_student_can_download_their_own_work(): void
    {
        $this->handIn(['my-essay.pdf']);

        $this->actingAs($this->student)
            ->get(route('submissions.file', SubmissionFile::first()))
            ->assertOk()
            ->assertDownload('my-essay.pdf');
    }

    public function test_the_lecturer_can_download_it(): void
    {
        $this->handIn(['my-essay.pdf']);

        $this->actingAs($this->lecturer)
            ->get(route('submissions.file', SubmissionFile::first()))
            ->assertOk();
    }

    public function test_a_classmate_cannot_read_it(): void
    {
        $this->handIn(['my-essay.pdf']);

        $classmate = User::factory()->student('SPT')->create();
        Enrollment::create(['user_id' => $classmate->id, 'course_id' => $this->course->id]);

        // The module is visible to them, which is exactly why visibleTo()
        // on its own would have let this through.
        $this->actingAs($classmate)
            ->get(route('submissions.file', SubmissionFile::first()))
            ->assertNotFound();
    }

    public function test_a_lecturer_from_another_department_cannot(): void
    {
        $this->handIn(['my-essay.pdf']);

        $this->actingAs(User::factory()->lecturer('PE')->create())
            ->get(route('submissions.file', SubmissionFile::first()))
            ->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | What the pages show
    |--------------------------------------------------------------------------
    */

    public function test_the_lecturer_sees_every_file_on_the_grading_screen(): void
    {
        $this->handIn(['report.pdf', 'appendix.pdf']);

        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=grades&assignment={$this->assignment->id}")
            ->assertOk()
            ->assertSee('report.pdf')
            ->assertSee('appendix.pdf');
    }

    public function test_the_assignment_page_lists_the_files_and_offers_removal(): void
    {
        $this->handIn(['report.pdf', 'appendix.pdf']);

        $this->actingAs($this->student)
            ->get(route('student.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertSee('2 files attached')
            ->assertSee('report.pdf')
            ->assertSee('Add another file')
            // The confirmation this trigger carries. Not the URL: removing
            // and downloading share it and differ only by method.
            ->assertSee('It will no longer be part of what your lecturer marks.');
    }

    public function test_the_page_closes_once_marked(): void
    {
        $this->handIn(['report.pdf']);
        $this->submission()->update(['score' => 41, 'max_score' => 50]);

        $this->actingAs($this->student)
            ->get(route('student.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertDontSee('Add another file')
            // The remove trigger is gone. Keyed on its confirmation rather
            // than its URL, which removing and downloading share, and
            // rather than the method field, which the always-present
            // confirmation modal also carries.
            ->assertDontSee('It will no longer be part of what your lecturer marks.')
            ->assertSee('This has been marked, so it can no longer be changed.')
            // Still readable: a student may always read their own work back.
            ->assertSee(route('submissions.file', SubmissionFile::first()), false);
    }
}
