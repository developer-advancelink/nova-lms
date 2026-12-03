<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What the announcements panel on a dashboard carries.
 *
 * It used to take only the notices with no module on them, leaving a
 * lecturer's "the practical moves to Thursday" on the module page — two
 * clicks from the screen a student actually opens. It now carries those too,
 * which makes the reach of a module notice worth pinning: it must follow the
 * roster, not the department.
 */
class DashboardNoticesTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $enrolled;
    private User $otherStudent;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr. Rashid']);
        $this->enrolled = User::factory()->student('SPT')->create(['name' => 'Amin Haziq']);

        // Same department, not on this module's roster.
        $this->otherStudent = User::factory()->student('SPT')->create(['name' => 'Siti Khadijah']);

        $this->course = Course::create([
            'code' => 'SPT101', 'name' => 'SPT module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->enrolled->id, 'course_id' => $this->course->id]);
    }

    private function moduleNotice(string $title): Announcement
    {
        return Announcement::create([
            'posted_by' => $this->lecturer->id,
            'course_id' => $this->course->id,
            'title' => $title,
            'body' => 'Body of '.$title,
        ]);
    }

    public function test_a_module_notice_reaches_the_dashboard_of_a_student_on_it(): void
    {
        $this->moduleNotice('Practical moved to Thursday');

        $this->actingAs($this->enrolled)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Practical moved to Thursday')
            // The badge names the module, which is how a mixed list stays
            // readable once department notices sit beside module ones.
            ->assertSee('SPT101');
    }

    public function test_it_does_not_reach_a_student_who_is_not_on_the_module(): void
    {
        $this->moduleNotice('Practical moved to Thursday');

        // Same department, so this is the case that would leak if the panel
        // ever filtered on department rather than on the roster.
        $this->actingAs($this->otherStudent)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Practical moved to Thursday');
    }

    public function test_the_lecturer_sees_their_own_module_notice(): void
    {
        $this->moduleNotice('Practical moved to Thursday');

        $this->actingAs($this->lecturer)
            ->get('/lecturer/dashboard')
            ->assertOk()
            ->assertSee('Practical moved to Thursday');
    }

    public function test_department_and_system_notices_still_arrive(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        Announcement::create([
            'posted_by' => $admin->id,
            'department' => 'SPT',
            'title' => 'Workshop induction is mandatory',
            'body' => 'Body',
        ]);

        Announcement::create([
            'posted_by' => $admin->id,
            'title' => 'Scheduled maintenance',
            'body' => 'Body',
        ]);

        $this->actingAs($this->enrolled)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Workshop induction is mandatory')
            ->assertSee('Scheduled maintenance');
    }
}
