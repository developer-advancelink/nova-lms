<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admins are department-scoped.
 *
 * There are two kinds, told apart by one column. An admin WITH a department
 * runs that department; an admin WITHOUT one runs the system and no
 * department. These are the boundaries between them — the ones that would let
 * one department's admin reach the other's people, modules or files, and the
 * one that would let them escalate out of their department altogether.
 */
class DepartmentAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $sptAdmin;
    private User $peAdmin;

    private User $sptLecturer;
    private User $sptStudent;
    private User $peLecturer;
    private User $peStudent;

    private Course $sptCourse;
    private Course $peCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->admin()->create(['name' => 'NOVA Administrator']);
        $this->sptAdmin = User::factory()->departmentAdmin('SPT')->create(['name' => 'SPT Admin']);
        $this->peAdmin = User::factory()->departmentAdmin('PE')->create(['name' => 'PE Admin']);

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
     | Accounts
     * ------------------------------------------------------------------ */

    public function test_a_department_admin_lists_only_their_own_departments_accounts(): void
    {
        $this->actingAs($this->sptAdmin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Student SPT')
            ->assertSee('Dr SPT')
            ->assertDontSee('Student PE')
            ->assertDontSee('Dr PE');
    }

    public function test_a_department_admin_cannot_open_an_account_from_the_other_department(): void
    {
        $this->actingAs($this->sptAdmin)
            ->get(route('admin.users.edit', $this->peStudent))
            ->assertNotFound();
    }

    public function test_a_department_admin_cannot_edit_an_account_from_the_other_department(): void
    {
        $this->actingAs($this->sptAdmin)->patch(route('admin.users.update', $this->peStudent), [
            'name' => 'Hijacked',
            'email' => $this->peStudent->email,
            'role' => 'student',
            'department' => 'SPT',
        ])->assertNotFound();

        $this->assertSame('Student PE', $this->peStudent->fresh()->name);
    }

    public function test_a_department_admin_cannot_delete_or_reset_across_the_boundary(): void
    {
        $this->actingAs($this->sptAdmin)
            ->delete(route('admin.users.destroy', $this->peStudent))
            ->assertNotFound();

        $this->actingAs($this->sptAdmin)
            ->post(route('admin.users.password', $this->peStudent), ['password' => 'Str0ng!Passw0rd'])
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $this->peStudent->id]);
    }

    public function test_a_department_admin_cannot_reach_the_super_admin(): void
    {
        // The super admin belongs to no department, so they are nobody's to
        // manage but their own.
        $this->actingAs($this->sptAdmin)
            ->get(route('admin.users.edit', $this->superAdmin))
            ->assertNotFound();
    }

    public function test_a_department_admin_cannot_move_themselves_to_the_other_department(): void
    {
        $this->actingAs($this->sptAdmin)->patch(route('admin.users.update', $this->sptAdmin), [
            'name' => $this->sptAdmin->name,
            'email' => $this->sptAdmin->email,
            'role' => 'admin',
            'department' => 'PE',
        ])->assertSessionHasErrors('department');

        $this->assertSame('SPT', $this->sptAdmin->fresh()->department);
    }

    /* ---------------------------------------------------------------------
     | Modules and rosters
     * ------------------------------------------------------------------ */

    public function test_a_department_admin_cannot_open_the_other_departments_module(): void
    {
        $this->actingAs($this->sptAdmin)
            ->get(route('admin.courses.show', $this->peCourse))
            ->assertNotFound();

        $this->actingAs($this->sptAdmin)
            ->get(route('admin.courses.edit', $this->peCourse))
            ->assertNotFound();
    }

    public function test_a_department_admin_cannot_delete_the_other_departments_module(): void
    {
        $this->actingAs($this->sptAdmin)
            ->delete(route('admin.courses.destroy', $this->peCourse))
            ->assertNotFound();

        $this->assertDatabaseHas('courses', ['id' => $this->peCourse->id]);
    }

    public function test_a_department_admin_cannot_touch_the_other_departments_roster(): void
    {
        Enrollment::create(['user_id' => $this->peStudent->id, 'course_id' => $this->peCourse->id]);

        $this->actingAs($this->sptAdmin)
            ->delete(route('admin.courses.students.destroy', [$this->peCourse, $this->peStudent]))
            ->assertNotFound();

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_a_department_admin_runs_their_own_department_fully(): void
    {
        $this->actingAs($this->sptAdmin)
            ->post(route('admin.courses.students.store', $this->sptCourse), ['user_id' => $this->sptStudent->id])
            ->assertRedirect();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $this->sptStudent->id,
            'course_id' => $this->sptCourse->id,
        ]);
    }

    /* ---------------------------------------------------------------------
     | The super admin
     * ------------------------------------------------------------------ */

    public function test_the_super_admin_sees_admin_accounts_only(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('SPT Admin')
            ->assertSee('PE Admin')
            ->assertDontSee('Student SPT')
            ->assertDontSee('Dr PE');
    }

    public function test_the_super_admin_cannot_manage_a_student(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admin.users.edit', $this->sptStudent))
            ->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.users.destroy', $this->sptStudent))
            ->assertNotFound();
    }

    public function test_the_super_admin_can_appoint_a_department_admin(): void
    {
        $this->actingAs($this->superAdmin)->post('/admin/users', [
            'name' => 'New PE Admin',
            'email' => 'new.pe.admin@nova.edu',
            'role' => 'admin',
            'admin_scope' => 'department',
            'department' => 'PE',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'new.pe.admin@nova.edu',
            'role' => 'admin',
            'admin_scope' => 'department',
            'department' => 'PE',
        ]);
    }

    public function test_the_super_admin_cannot_create_students_or_lecturers(): void
    {
        // Appointing teaching staff is department work, which is not theirs.
        foreach (['student', 'lecturer'] as $role) {
            $this->actingAs($this->superAdmin)->post('/admin/users', [
                'name' => 'Someone',
                'email' => "someone.{$role}@nova.edu",
                'role' => $role,
                'department' => 'SPT',
                'password' => 'Str0ng!Passw0rd',
                'password_confirmation' => 'Str0ng!Passw0rd',
            ])->assertSessionHasErrors('role');


            $this->assertDatabaseMissing('users', ['email' => "someone.{$role}@nova.edu"]);
        }
    }

    public function test_the_super_admin_has_no_module_or_roster_screens(): void
    {
        // Routes with no {course} to resolve are refused by the middleware.
        $this->actingAs($this->superAdmin)->get('/admin/courses')->assertForbidden();
        $this->actingAs($this->superAdmin)->get('/admin/courses/create')->assertForbidden();

        // Routes that name a module are stopped a step earlier: Laravel
        // substitutes bindings in the web group, before route middleware, and
        // Course::visibleTo() returns nothing for a super admin. 404 rather
        // than 403 is the better answer anyway — it says nothing about
        // whether that module exists.
        $this->actingAs($this->superAdmin)
            ->get(route('admin.courses.show', $this->sptCourse))
            ->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->post(route('admin.courses.students.store', $this->sptCourse), ['user_id' => $this->sptStudent->id])
            ->assertNotFound();

        $this->assertDatabaseCount('enrollments', 0);
    }

    /* ---------------------------------------------------------------------
     | Dashboards
     * ------------------------------------------------------------------ */

    public function test_each_dashboard_shows_its_own_scope(): void
    {
        $this->actingAs($this->sptAdmin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Sekolah Pertukangan Tentera (SPT)')
            ->assertDontSee('Administrators');

        $this->actingAs($this->superAdmin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Administrators')
            ->assertSee('You administer NOVA itself');
    }

    /* ---------------------------------------------------------------------
     | The chat boundary still holds
     * ------------------------------------------------------------------ */

    public function test_no_kind_of_admin_has_a_chat(): void
    {
        foreach ([$this->superAdmin, $this->sptAdmin] as $admin) {
            $this->actingAs($admin)
                ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->sptStudent->id])
                ->assertForbidden();
        }
    }
}
