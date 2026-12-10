<?php

namespace Tests\Feature\Admin;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Announcements and the audiences they reach.
 *
 * Two halves, and they are different questions. Who may POST to an audience is
 * AdminDirectory::announcementAudiences(); who may READ one is
 * Announcement::visibleTo(). A leak in the second is the dangerous one — it
 * would put an SPT notice in front of PE — so most of this is about reading.
 */
class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $systemAdmin;
    private User $overseer;
    private User $sptAdmin;
    private User $peAdmin;

    private User $sptLecturer;
    private User $sptStudent;
    private User $peStudent;

    private Course $sptCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->systemAdmin = User::factory()->admin()->create(['name' => 'System Admin']);
        $this->overseer = User::factory()->allDepartmentsAdmin()->create(['name' => 'Overseer']);
        $this->sptAdmin = User::factory()->departmentAdmin('SPT')->create(['name' => 'SPT Admin']);
        $this->peAdmin = User::factory()->departmentAdmin('PE')->create(['name' => 'PE Admin']);

        $this->sptLecturer = User::factory()->lecturer('SPT')->create();
        $this->sptStudent = User::factory()->student('SPT')->create();
        $this->peStudent = User::factory()->student('PE')->create();

        $this->sptCourse = Course::create([
            'code' => 'SPT101', 'name' => 'SPT module', 'department' => 'SPT',
            'lecturer_id' => $this->sptLecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->sptStudent->id, 'course_id' => $this->sptCourse->id]);
    }

    private function announce(
        User $admin,
        ?string $department,
        string $title,
        ?string $role = null
    ): \Illuminate\Testing\TestResponse {
        return $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'department' => $department ?? '',
            'audience_role' => $role ?? '',
            'title' => $title,
            'body' => 'Body of '.$title,
        ]);
    }

    /* ---------------------------------------------------------------------
     | Who may post to which audience
     * ------------------------------------------------------------------ */

    public function test_the_system_admin_announces_to_everyone(): void
    {
        $this->announce($this->systemAdmin, null, 'Maintenance Sunday')->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Maintenance Sunday',
            'course_id' => null,
            'department' => null,
        ]);
    }

    public function test_the_system_admin_cannot_announce_to_one_department(): void
    {
        // Running the system is not running a department, here as everywhere.
        $this->announce($this->systemAdmin, 'SPT', 'SPT only')
            ->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('announcements', ['title' => 'SPT only']);
    }

    public function test_an_overseer_announces_to_either_department(): void
    {
        foreach (['SPT', 'PE'] as $department) {
            $this->announce($this->overseer, $department, "Notice for {$department}")->assertRedirect();

            $this->assertDatabaseHas('announcements', [
                'title' => "Notice for {$department}",
                'department' => $department,
            ]);
        }
    }

    public function test_an_overseer_cannot_announce_to_everyone(): void
    {
        // System-wide notices are the system admin's; an overseer runs the
        // departments, not NOVA itself.
        $this->announce($this->overseer, null, 'Everyone')
            ->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('announcements', ['title' => 'Everyone']);
    }

    public function test_a_department_admin_announces_only_to_their_own(): void
    {
        $this->announce($this->sptAdmin, 'SPT', 'SPT notice')->assertRedirect();
        $this->assertDatabaseHas('announcements', ['title' => 'SPT notice', 'department' => 'SPT']);

        $this->announce($this->sptAdmin, 'PE', 'PE notice')->assertSessionHasErrors('department');
        $this->announce($this->sptAdmin, null, 'All notice')->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('announcements', ['title' => 'PE notice']);
        $this->assertDatabaseMissing('announcements', ['title' => 'All notice']);
    }

    public function test_a_lecturer_and_a_student_cannot_reach_these_screens(): void
    {
        foreach ([$this->sptLecturer, $this->sptStudent] as $person) {
            $this->actingAs($person)->get(route('admin.announcements.index'))->assertRedirect();
            $this->actingAs($person)->post(route('admin.announcements.store'), [
                'department' => 'SPT', 'title' => 'Nope', 'body' => 'Nope',
            ])->assertRedirect();
        }

        $this->assertDatabaseCount('announcements', 0);
    }

    /* ---------------------------------------------------------------------
     | Who may read one
     * ------------------------------------------------------------------ */

    private function seedNotices(): void
    {
        Announcement::create(['posted_by' => $this->systemAdmin->id, 'title' => 'EVERYONE', 'body' => 'b']);
        Announcement::create(['posted_by' => $this->sptAdmin->id, 'department' => 'SPT', 'title' => 'SPTONLY', 'body' => 'b']);
        Announcement::create(['posted_by' => $this->peAdmin->id, 'department' => 'PE', 'title' => 'PEONLY', 'body' => 'b']);
        Announcement::create(['posted_by' => $this->sptLecturer->id, 'course_id' => $this->sptCourse->id, 'title' => 'COURSEONLY', 'body' => 'b']);
    }

    private function titlesFor(User $user): array
    {
        return Announcement::visibleTo($user)->pluck('title')->sort()->values()->all();
    }

    public function test_a_student_reads_system_their_department_and_their_courses(): void
    {
        $this->seedNotices();

        $this->assertSame(['COURSEONLY', 'EVERYONE', 'SPTONLY'], $this->titlesFor($this->sptStudent));
    }

    public function test_a_student_never_reads_the_other_departments_notice(): void
    {
        $this->seedNotices();

        $this->assertSame(['EVERYONE', 'PEONLY'], $this->titlesFor($this->peStudent));
    }

    public function test_a_lecturer_reads_their_own_courses_notice(): void
    {
        $this->seedNotices();

        $this->assertSame(['COURSEONLY', 'EVERYONE', 'SPTONLY'], $this->titlesFor($this->sptLecturer));
    }

    public function test_a_student_not_enrolled_misses_the_course_notice(): void
    {
        $this->seedNotices();

        $outsider = User::factory()->student('SPT')->create();

        // Same department, no enrolment: the department notice reaches them,
        // the course one does not.
        $this->assertSame(['EVERYONE', 'SPTONLY'], $this->titlesFor($outsider));
    }

    public function test_an_overseer_reads_everything(): void
    {
        $this->seedNotices();

        // Both departments', the system-wide one, and the course one too:
        // Course::visibleTo() gives them every module, and an announcement on
        // a module they administer is theirs to read.
        $this->assertSame(
            ['COURSEONLY', 'EVERYONE', 'PEONLY', 'SPTONLY'],
            $this->titlesFor($this->overseer)
        );
    }

    public function test_the_system_admin_reads_only_the_system_wide_ones(): void
    {
        $this->seedNotices();

        $this->assertSame(['EVERYONE'], $this->titlesFor($this->systemAdmin));
    }

    public function test_a_guest_reads_nothing(): void
    {
        $this->seedNotices();

        $this->assertSame([], Announcement::visibleTo(null)->pluck('title')->all());
    }

    /* ---------------------------------------------------------------------
     | They actually reach the dashboards
     * ------------------------------------------------------------------ */

    public function test_the_notices_appear_on_the_dashboards(): void
    {
        $this->seedNotices();

        $this->actingAs($this->sptStudent)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('EVERYONE')
            ->assertSee('SPTONLY')
            ->assertDontSee('PEONLY')
            // A module notice reaches the dashboard too, for the people on
            // the module. It used to be left on the course page, which put a
            // lecturer's notice two clicks from the screen a student opens.
            ->assertSee('COURSEONLY');

        $this->actingAs($this->sptLecturer)
            ->get('/lecturer/dashboard')
            ->assertOk()
            ->assertSee('SPTONLY')
            ->assertSee('COURSEONLY')
            ->assertDontSee('PEONLY');
    }

    /* ---------------------------------------------------------------------
     | Withdrawing
     * ------------------------------------------------------------------ */

    public function test_an_admin_withdraws_only_what_is_in_their_reach(): void
    {
        $this->seedNotices();

        $spt = Announcement::where('title', 'SPTONLY')->sole();
        $pe = Announcement::where('title', 'PEONLY')->sole();
        $everyone = Announcement::where('title', 'EVERYONE')->sole();
        $course = Announcement::where('title', 'COURSEONLY')->sole();

        // The other department's, the system-wide one, and a course's are all
        // out of an SPT admin's reach.
        foreach ([$pe, $everyone, $course] as $other) {
            $this->actingAs($this->sptAdmin)
                ->delete(route('admin.announcements.destroy', $other))
                ->assertNotFound();
        }

        $this->actingAs($this->sptAdmin)
            ->delete(route('admin.announcements.destroy', $spt))
            ->assertRedirect();

        $this->assertDatabaseMissing('announcements', ['id' => $spt->id]);
        $this->assertDatabaseCount('announcements', 3);
    }

    public function test_the_system_admin_cannot_withdraw_a_departments_notice(): void
    {
        $this->seedNotices();

        $this->actingAs($this->systemAdmin)
            ->delete(route('admin.announcements.destroy', Announcement::where('title', 'SPTONLY')->sole()))
            ->assertNotFound();
    }

    public function test_the_listing_shows_only_what_that_admin_manages(): void
    {
        $this->seedNotices();

        // Scoped to the listing. A system-wide notice is visible to a
        // department admin -- it reaches them, it is just not theirs to
        // manage -- so it legitimately appears in the alerts bell that the
        // shared topbar now carries on every page.
        $listing = $this->mainOf(
            $this->actingAs($this->sptAdmin)->get(route('admin.announcements.index'))->assertOk()
        );

        $this->assertStringContainsString('SPTONLY', $listing);
        $this->assertStringNotContainsString('PEONLY', $listing);
        $this->assertStringNotContainsString('EVERYONE', $listing);

        $listing = $this->mainOf(
            $this->actingAs($this->systemAdmin)->get(route('admin.announcements.index'))->assertOk()
        );

        $this->assertStringContainsString('EVERYONE', $listing);
        $this->assertStringNotContainsString('SPTONLY', $listing);
    }

    /* ---------------------------------------------------------------------
     | Narrowing to staff or to students
     |
     | `department` says which department hears a notice; `audience_role` says
     | who in it. The pair is what stops two admins posting into one
     | undifferentiated channel. The narrowing may only ever shrink an
     | audience, never reach outside it, which is what most of this checks.
     * ------------------------------------------------------------------ */

    private function narrowedNotices(): void
    {
        Announcement::create([
            'posted_by' => $this->sptAdmin->id, 'department' => 'SPT',
            'audience_role' => 'staff', 'title' => 'SPTSTAFF', 'body' => 'b',
        ]);

        Announcement::create([
            'posted_by' => $this->sptAdmin->id, 'department' => 'SPT',
            'audience_role' => 'student', 'title' => 'SPTSTUDENTS', 'body' => 'b',
        ]);

        Announcement::create([
            'posted_by' => $this->peAdmin->id, 'department' => 'PE',
            'audience_role' => 'staff', 'title' => 'PESTAFF', 'body' => 'b',
        ]);
    }

    public function test_a_staff_notice_does_not_reach_students(): void
    {
        $this->narrowedNotices();

        $this->assertContains('SPTSTAFF', $this->titlesFor($this->sptLecturer));
        $this->assertNotContains('SPTSTAFF', $this->titlesFor($this->sptStudent));
    }

    public function test_a_staff_notice_reaches_the_departments_admins(): void
    {
        $this->narrowedNotices();

        // Staff means lecturers AND admins: they run the department, so a
        // notice to the people teaching in it is theirs to read.
        $this->assertContains('SPTSTAFF', $this->titlesFor($this->sptAdmin));
    }

    public function test_a_student_notice_does_not_reach_lecturers_or_admins(): void
    {
        $this->narrowedNotices();

        $this->assertContains('SPTSTUDENTS', $this->titlesFor($this->sptStudent));
        $this->assertNotContains('SPTSTUDENTS', $this->titlesFor($this->sptLecturer));
        $this->assertNotContains('SPTSTUDENTS', $this->titlesFor($this->sptAdmin));
    }

    public function test_narrowing_cannot_reach_outside_the_department(): void
    {
        $this->narrowedNotices();

        // A PE staff notice is still a PE notice. Being staff somewhere else
        // is not being staff here.
        $this->assertNotContains('PESTAFF', $this->titlesFor($this->sptLecturer));
        $this->assertNotContains('PESTAFF', $this->titlesFor($this->sptAdmin));
    }

    public function test_a_course_notice_is_untouched_by_the_role_clause(): void
    {
        $this->seedNotices();

        // Course announcements never set a role, so both the enrolled student
        // and the lecturer still read one.
        $this->assertContains('COURSEONLY', $this->titlesFor($this->sptStudent));
        $this->assertContains('COURSEONLY', $this->titlesFor($this->sptLecturer));
    }

    public function test_an_overseer_may_still_address_students(): void
    {
        // The reason the group is a per-post choice rather than fixed to the
        // sender's rank: this admin runs both departments and is the only one
        // who can say a thing to each of them once.
        $this->announce($this->overseer, 'SPT', 'OVERSEERTOSTUDENTS', 'student')->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'OVERSEERTOSTUDENTS',
            'department' => 'SPT',
            'audience_role' => 'student',
        ]);

        $this->assertContains('OVERSEERTOSTUDENTS', $this->titlesFor($this->sptStudent));
        $this->assertNotContains('OVERSEERTOSTUDENTS', $this->titlesFor($this->peStudent));
    }

    public function test_a_department_admin_may_narrow_to_staff(): void
    {
        $this->announce($this->sptAdmin, 'SPT', 'MARKSDUEFRIDAY', 'staff')->assertRedirect();

        $this->assertContains('MARKSDUEFRIDAY', $this->titlesFor($this->sptLecturer));
        $this->assertNotContains('MARKSDUEFRIDAY', $this->titlesFor($this->sptStudent));
    }

    public function test_an_absent_group_means_no_narrowing(): void
    {
        $this->actingAs($this->sptAdmin)->post(route('admin.announcements.store'), [
            'department' => 'SPT',
            'title' => 'NOGROUP',
            'body' => 'b',
        ])->assertRedirect();

        // Failing open here widens nothing: it can only ever mean the audience
        // that was already validated.
        $this->assertDatabaseHas('announcements', [
            'title' => 'NOGROUP',
            'audience_role' => null,
        ]);

        $this->assertContains('NOGROUP', $this->titlesFor($this->sptStudent));
        $this->assertContains('NOGROUP', $this->titlesFor($this->sptLecturer));
    }

    public function test_an_invented_group_is_rejected(): void
    {
        $this->announce($this->sptAdmin, 'SPT', 'MADEUP', 'commandants')
            ->assertSessionHasErrors('audience_role');

        $this->assertDatabaseMissing('announcements', ['title' => 'MADEUP']);
    }

    public function test_the_badge_names_the_group(): void
    {
        $this->narrowedNotices();

        $this->assertSame('SPT · Staff', Announcement::where('title', 'SPTSTAFF')->sole()->audienceLabel());
        $this->assertSame('SPT · Students', Announcement::where('title', 'SPTSTUDENTS')->sole()->audienceLabel());

        // "Everyone · Staff" would contradict itself, so a narrowed
        // system-wide notice reads as the group alone.
        $systemStaff = Announcement::create([
            'posted_by' => $this->systemAdmin->id,
            'audience_role' => 'staff', 'title' => 'ALLSTAFF', 'body' => 'b',
        ]);

        $this->assertSame('All Staff', $systemStaff->audienceLabel());

        // An unnarrowed one is unchanged.
        Announcement::create(['posted_by' => $this->sptAdmin->id, 'department' => 'SPT', 'title' => 'PLAIN', 'body' => 'b']);
        $this->assertSame('SPT', Announcement::where('title', 'PLAIN')->sole()->audienceLabel());
    }

    public function test_an_admin_can_withdraw_a_notice_they_cannot_themselves_read(): void
    {
        $this->narrowedNotices();

        $studentsOnly = Announcement::where('title', 'SPTSTUDENTS')->sole();

        // Managing and receiving are different questions: the SPT admin is
        // staff, so this never reaches their dashboard, but it is still their
        // department's notice to withdraw.
        $this->assertNotContains('SPTSTUDENTS', $this->titlesFor($this->sptAdmin));

        $this->actingAs($this->sptAdmin)
            ->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('SPTSTUDENTS');

        $this->actingAs($this->sptAdmin)
            ->delete(route('admin.announcements.destroy', $studentsOnly))
            ->assertRedirect();

        $this->assertDatabaseMissing('announcements', ['id' => $studentsOnly->id]);
    }

    public function test_the_form_opens_on_the_group_each_admin_usually_means(): void
    {
        $directory = app(\App\Services\AdminDirectory::class);

        // Each department admin handles their own students, so the admin above
        // them mostly has staff to brief.
        $this->assertSame('staff', $directory->defaultAnnouncementRole($this->overseer));
        $this->assertSame('', $directory->defaultAnnouncementRole($this->sptAdmin));
        $this->assertSame('', $directory->defaultAnnouncementRole($this->systemAdmin));

        // A default and not a restriction: all three get the whole choice.
        foreach ([$this->overseer, $this->sptAdmin, $this->systemAdmin] as $admin) {
            $this->actingAs($admin)
                ->get(route('admin.announcements.index'))
                ->assertOk()
                ->assertSee('Who should see it')
                ->assertSee('Staff only')
                ->assertSee('Students only');
        }
    }

    public function test_a_narrowed_notice_reaches_the_right_dashboards(): void
    {
        $this->narrowedNotices();

        $this->actingAs($this->sptStudent)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('SPTSTUDENTS')
            ->assertDontSee('SPTSTAFF');

        $this->actingAs($this->sptLecturer)
            ->get('/lecturer/dashboard')
            ->assertOk()
            ->assertSee('SPTSTAFF')
            ->assertDontSee('SPTSTUDENTS');
    }
}
