<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin who runs every department.
 *
 * The third of four kinds. Its whole point is reaching across the boundary the
 * department admins cannot, so most of this is the reverse of
 * DepartmentAdminTest: the same crossings, expected to succeed.
 *
 * What it must NOT reach is the pair of admins who belong to no department —
 * the system admin and any peer overseer — because those are the system
 * admin's to manage, and nothing here should let one overseer remove another.
 */
class AllDepartmentsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $overseer;
    private User $superAdmin;
    private User $sptAdmin;

    private User $sptLecturer;
    private User $sptStudent;
    private User $peLecturer;
    private User $peStudent;

    private Course $sptCourse;
    private Course $peCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->overseer = User::factory()->allDepartmentsAdmin()->create(['name' => 'Overseer']);
        $this->superAdmin = User::factory()->admin()->create(['name' => 'System Admin']);
        $this->sptAdmin = User::factory()->departmentAdmin('SPT')->create(['name' => 'SPT Admin']);

        $this->sptLecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr SPT']);
        $this->sptStudent = User::factory()->student('SPT')->create(['name' => 'Student SPT']);
        $this->peLecturer = User::factory()->lecturer('PE')->create(['name' => 'Dr PE']);
        $this->peStudent = User::factory()->student('PE')->create(['name' => 'Student PE']);

        $this->sptCourse = $this->module('SPT101', 'SPT', $this->sptLecturer);
        $this->peCourse = $this->module('PE101', 'PE', $this->peLecturer);
    }

    private function module(string $code, string $department, User $lecturer): Course
    {
        return Course::create([
            'code' => $code, 'name' => $code.' module', 'department' => $department,
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);
    }

    /* ---------------------------------------------------------------------
     | Reach across both departments
     * ------------------------------------------------------------------ */

    public function test_they_see_every_departments_modules(): void
    {
        $this->assertEqualsCanonicalizing(
            ['SPT101', 'PE101'],
            Course::visibleTo($this->overseer)->pluck('code')->all()
        );

        $this->actingAs($this->overseer)
            ->get('/admin/courses')
            ->assertOk()
            ->assertSee('SPT101')
            ->assertSee('PE101');
    }

    public function test_they_see_every_departments_accounts(): void
    {
        $this->actingAs($this->overseer)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Student SPT')
            ->assertSee('Student PE')
            ->assertSee('Dr SPT')
            ->assertSee('Dr PE');
    }

    public function test_they_can_filter_the_account_list_by_department(): void
    {
        $this->actingAs($this->overseer)
            ->get('/admin/users?department=SPT')
            ->assertOk()
            ->assertSee('Student SPT')
            ->assertDontSee('Student PE');

        $this->actingAs($this->overseer)
            ->get('/admin/users?department=PE')
            ->assertOk()
            ->assertSee('Student PE')
            ->assertDontSee('Student SPT');
    }

    public function test_the_department_filter_is_offered_to_them_but_not_to_a_department_admin(): void
    {
        $this->actingAs($this->overseer)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('All departments')
            // "No department" would select nothing for them: every account
            // they can see has one.
            ->assertDontSee('Administers the system');

        $this->actingAs($this->sptAdmin)
            ->get('/admin/users')
            ->assertOk()
            ->assertDontSee('All departments');
    }

    public function test_the_modules_header_does_not_claim_they_have_a_department(): void
    {
        $this->actingAs($this->overseer)
            ->get('/admin/courses')
            ->assertOk()
            ->assertSee('across every department')
            // They belong to none, so this would be wrong, not merely vague.
            ->assertDontSee('your department');
    }

    public function test_they_can_edit_an_account_in_either_department(): void
    {
        foreach ([$this->sptStudent, $this->peStudent] as $person) {
            $this->actingAs($this->overseer)
                ->get(route('admin.users.edit', $person))
                ->assertOk();
        }
    }

    public function test_they_can_manage_a_module_in_either_department(): void
    {
        foreach ([$this->sptCourse, $this->peCourse] as $course) {
            $this->actingAs($this->overseer)
                ->get(route('admin.courses.show', $course))
                ->assertOk();
        }
    }

    public function test_they_can_enrol_a_student_in_either_department(): void
    {
        $this->actingAs($this->overseer)
            ->post(route('admin.courses.students.store', $this->peCourse), ['user_id' => $this->peStudent->id])
            ->assertRedirect();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $this->peStudent->id,
            'course_id' => $this->peCourse->id,
        ]);
    }

    public function test_they_can_create_a_module_in_either_department(): void
    {
        $this->actingAs($this->overseer)->post('/admin/courses', [
            'code' => 'PE300',
            'name' => 'Advanced Doctrine',
            'department' => 'PE',
            'lecturer_id' => $this->peLecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ])->assertRedirect(route('admin.courses.index'));

        $this->assertDatabaseHas('courses', ['code' => 'PE300', 'department' => 'PE']);
    }

    public function test_they_can_appoint_a_department_admin_in_either_department(): void
    {
        $this->actingAs($this->overseer)->post('/admin/users', [
            'name' => 'New PE Admin',
            'email' => 'new.pe@nova.edu',
            'role' => 'admin',
            'admin_scope' => 'department',
            'department' => 'PE',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'new.pe@nova.edu',
            'admin_scope' => 'department',
            'department' => 'PE',
        ]);
    }

    /* ---------------------------------------------------------------------
     | Where their reach stops
     * ------------------------------------------------------------------ */

    public function test_they_cannot_appoint_an_admin_as_wide_as_themselves(): void
    {
        // Only the system admin hands out the department-less scopes. An
        // overseer minting peers would make the set of them ungovernable.
        foreach (['all', 'system'] as $scope) {
            $this->actingAs($this->overseer)->post('/admin/users', [
                'name' => 'Peer',
                'email' => "peer.{$scope}@nova.edu",
                'role' => 'admin',
                'admin_scope' => $scope,
                'password' => 'Str0ng!Passw0rd',
                'password_confirmation' => 'Str0ng!Passw0rd',
            ])->assertSessionHasErrors('admin_scope');

            $this->assertDatabaseMissing('users', ['email' => "peer.{$scope}@nova.edu"]);
        }
    }

    public function test_they_cannot_touch_the_system_admin(): void
    {
        $this->actingAs($this->overseer)
            ->get(route('admin.users.edit', $this->superAdmin))
            ->assertNotFound();

        $this->actingAs($this->overseer)
            ->delete(route('admin.users.destroy', $this->superAdmin))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $this->superAdmin->id]);
    }

    public function test_they_cannot_touch_another_overseer(): void
    {
        $peer = User::factory()->allDepartmentsAdmin()->create(['name' => 'Other Overseer']);

        $this->actingAs($this->overseer)
            ->delete(route('admin.users.destroy', $peer))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $peer->id]);
    }

    public function test_they_cannot_widen_or_narrow_their_own_access(): void
    {
        $this->actingAs($this->overseer)->patch(route('admin.users.update', $this->overseer), [
            'name' => $this->overseer->name,
            'email' => $this->overseer->email,
            'role' => 'admin',
            'admin_scope' => 'department',
            'department' => 'SPT',
        ])->assertSessionHasErrors('admin_scope');

        $this->assertSame('all', $this->overseer->fresh()->admin_scope);
    }

    /* ---------------------------------------------------------------------
     | The other admins are unaffected
     * ------------------------------------------------------------------ */

    public function test_a_department_admin_still_cannot_see_the_overseer(): void
    {
        // The overseer belongs to no department, so they are not SPT's to edit.
        $this->actingAs($this->sptAdmin)
            ->get(route('admin.users.edit', $this->overseer))
            ->assertNotFound();
    }

    public function test_the_system_admin_still_manages_the_overseer(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admin.users.edit', $this->overseer))
            ->assertOk();
    }

    public function test_the_dashboard_offers_a_way_into_both_departments(): void
    {
        $this->actingAs($this->overseer)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('You run every department')
            ->assertSee('Sekolah Pertukangan Tentera (SPT)')
            ->assertSee('Pusat Evolusi (PE)')
            // The links are what separates this from the system admin's view.
            ->assertSee(route('admin.courses.index', ['department' => 'PE']), false);
    }

    public function test_the_nav_offers_the_module_screens_they_can_reach(): void
    {
        // The link was gated on "is a department admin" while the route was
        // gated on "manages modules", so this admin could reach /admin/courses
        // but had no way to click through to it. Both now ask AdminDirectory.
        $this->actingAs($this->overseer)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('/admin/courses', false);

        $this->actingAs($this->superAdmin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('/admin/courses', false);
    }

    public function test_they_have_no_chat_either(): void
    {
        $this->actingAs($this->overseer)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->sptStudent->id])
            ->assertForbidden();
    }
}
