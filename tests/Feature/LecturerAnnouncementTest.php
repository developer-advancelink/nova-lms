<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Posting a module notice, and taking one back down.
 *
 * Posting was all there was. A module announcement could not be removed by
 * anyone: no lecturer route for it, and Announcement::scopeManageableBy()
 * excludes anything with a course on it, so the admin screens could not reach
 * them either. A typo reached every student on the module and stayed.
 *
 * The interesting case now is the one the materials route got wrong once: the
 * course segment of the URL has to be load-bearing, or a lecturer can pass
 * their own module's id and delete somebody else's notice.
 */
class LecturerAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $otherLecturer;
    private User $student;
    private Course $course;
    private Course $otherCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr. Rashid']);
        $this->otherLecturer = User::factory()->lecturer('SPT')->create(['name' => 'Awang Mohd Sufian']);
        $this->student = User::factory()->student('SPT')->create();

        $this->course = $this->module('SPT101', $this->lecturer);
        $this->otherCourse = $this->module('SPT202', $this->otherLecturer);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    private function module(string $code, User $lecturer): Course
    {
        return Course::create([
            'code' => $code, 'name' => $code.' module', 'department' => 'SPT',
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);
    }

    private function notice(Course $course, User $poster, string $title = 'Practical moved'): Announcement
    {
        return Announcement::create([
            'posted_by' => $poster->id,
            'course_id' => $course->id,
            'title' => $title,
            'body' => 'Body of '.$title,
        ]);
    }

    private function deleteUrl(Course $course, Announcement $announcement): string
    {
        return "/lecturer/courses/{$course->id}/announcements/{$announcement->id}";
    }

    public function test_the_lecturer_takes_their_own_notice_down(): void
    {
        $notice = $this->notice($this->course, $this->lecturer);

        $this->actingAs($this->lecturer)
            ->delete($this->deleteUrl($this->course, $notice))
            ->assertRedirect();

        $this->assertModelMissing($notice);
    }

    public function test_the_announcements_tab_offers_the_control(): void
    {
        $notice = $this->notice($this->course, $this->lecturer);

        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=announcements")
            ->assertOk()
            ->assertSee($this->deleteUrl($this->course, $notice), false);
    }

    public function test_a_student_is_offered_no_such_thing(): void
    {
        $notice = $this->notice($this->course, $this->lecturer);

        $this->actingAs($this->student)
            ->get("/courses/{$this->course->id}?section=announcements")
            ->assertOk()
            ->assertSee('Practical moved')
            ->assertDontSee($this->deleteUrl($this->course, $notice), false);
    }

    public function test_a_student_cannot_post_the_delete_either(): void
    {
        $notice = $this->notice($this->course, $this->lecturer);

        // The lecturer middleware on the whole prefix bounces anyone who is
        // not one, so this never reaches the policy.
        $this->actingAs($this->student)
            ->delete($this->deleteUrl($this->course, $notice))
            ->assertRedirect();

        $this->assertModelExists($notice);
    }

    public function test_the_course_in_the_url_has_to_be_the_notices_own(): void
    {
        $theirs = $this->notice($this->otherCourse, $this->otherLecturer, 'Not yours');

        // Dr. Rashid's own module id, somebody else's announcement id. Under
        // scopeBindings the announcement is looked for inside SPT101 and is
        // not there, so this is a 404 rather than a deletion.
        $this->actingAs($this->lecturer)
            ->delete($this->deleteUrl($this->course, $theirs))
            ->assertNotFound();

        $this->assertModelExists($theirs);
    }

    public function test_another_lecturer_cannot_reach_it_at_all(): void
    {
        $notice = $this->notice($this->course, $this->lecturer);

        // The honest URL this time, but it is not their module. {course}
        // resolves through Course::resolveRouteBinding(), which hides a module
        // they do not own — so it is a 404 before the policy is consulted,
        // and the module they cannot see does not confirm it exists.
        $this->actingAs($this->otherLecturer)
            ->delete($this->deleteUrl($this->course, $notice))
            ->assertNotFound();

        $this->assertModelExists($notice);
    }

    public function test_a_deleted_notice_leaves_the_students_dashboard(): void
    {
        $notice = $this->notice($this->course, $this->lecturer);

        $this->actingAs($this->student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Practical moved');

        $this->actingAs($this->lecturer)->delete($this->deleteUrl($this->course, $notice));

        $this->actingAs($this->student)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Practical moved');
    }
}
