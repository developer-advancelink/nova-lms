<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What the admin screens put on the page, which depends on who is looking.
 *
 * Two things here are decided rather than fixed: whether a listing carries a
 * department dimension at all, and what the dashboard shows a department
 * admin when there is nothing wrong. Both are invisible in the sense that
 * getting them backwards produces a page that still renders and still passes
 * every scoping test — a column of one repeated word, or a screen that cannot
 * be told from one that failed to load.
 */
class AdminScreenLayoutTest extends TestCase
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

    /* ---------------------------------------------------------------------
     | The department dimension
     |
     | A listing shows it only when it can hold more than one department's
     | rows. Matched on the markup rather than the word, which appears in
     | plenty of prose on these pages.
     * ------------------------------------------------------------------ */

    public function test_a_department_admins_account_list_drops_the_department_column(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        User::factory()->student('SPT')->create();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertDontSee('>Department<', false);
    }

    public function test_the_central_admins_account_list_keeps_it(): void
    {
        $admin = User::factory()->allDepartmentsAdmin()->create();
        User::factory()->student('SPT')->create();
        User::factory()->student('PE')->create();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('>Department<', false);
    }

    public function test_a_department_admins_module_list_drops_the_department_column(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());

        $this->actingAs($admin)
            ->get('/admin/courses')
            ->assertOk()
            ->assertSee('SPT101')
            ->assertDontSee('>Department<', false);
    }

    public function test_the_central_admins_module_list_keeps_it(): void
    {
        $admin = User::factory()->allDepartmentsAdmin()->create();
        $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $this->module('PE101', 'PE', User::factory()->lecturer('PE')->create());

        $this->actingAs($admin)
            ->get('/admin/courses')
            ->assertOk()
            ->assertSee('>Department<', false);
    }

    public function test_the_filter_and_the_column_are_never_offered_apart(): void
    {
        User::factory()->student('SPT')->create();
        $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());

        $department = User::factory()->departmentAdmin('SPT')->create();
        $central = User::factory()->allDepartmentsAdmin()->create();
        $system = User::factory()->admin()->create();

        // One predicate answers both, so a page has the control and the
        // column or neither — never a filter for a dimension it does not
        // show, nor a column nobody can narrow by. The module screens are
        // listed only against the admins who can reach them; the system
        // admin's request there is refused before any of this renders.
        foreach ([
            ['/admin/users', [$department, $central, $system]],
            ['/admin/courses', [$department, $central]],
        ] as [$url, $admins]) {
            foreach ($admins as $admin) {
                $body = $this->actingAs($admin)->get($url)->assertOk()->getContent();

                $this->assertSame(
                    str_contains($body, 'id="department"'),
                    str_contains($body, '>Department<'),
                    "The department filter and the department column disagreed on {$url} for ".$admin->roleLabel().'.'
                );
            }
        }
    }

    /* ---------------------------------------------------------------------
     | The department admin's dashboard
     * ------------------------------------------------------------------ */

    public function test_each_count_links_to_the_list_behind_it(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        // A number with no way through is where a new admin stops: the thing
        // you want after reading "10 students" is the ten students.
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('/admin/users?role=student', false)
            ->assertSee('/admin/users?role=lecturer', false)
            ->assertSee('/admin/users?role=admin', false)
            ->assertSee('/admin/courses', false);
    }

    public function test_a_department_with_nothing_wrong_says_so(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        $student = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());

        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        // Without this the page is a row of numbers and nothing else, which
        // reads exactly like a page that did not finish loading.
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Nothing is waiting on you')
            ->assertDontSee('Modules with no students')
            ->assertDontSee('Students not enrolled in anything');
    }

    public function test_both_kinds_of_gap_are_reported_as_one_queue(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        User::factory()->student('SPT')->create(['name' => 'Nobody Enrolled']);
        $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Needs your attention')
            ->assertSee('Modules with no students')
            ->assertSee('Students not enrolled in anything')
            ->assertDontSee('Nothing is waiting on you');
    }

    /* ---------------------------------------------------------------------
     | Forms, and the choices they stop offering
     * ------------------------------------------------------------------ */

    public function test_a_department_admin_is_not_asked_to_pick_their_own_department(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        User::factory()->lecturer('SPT')->create();

        // The picker gated the lecturer list and the module code behind it,
        // so this admin had to choose from a menu of one before the form
        // would work at all.
        $this->actingAs($admin)
            ->get('/admin/courses/create')
            ->assertOk()
            ->assertDontSee('Select a department')
            ->assertDontSee('Pick a department first')
            ->assertSee('name="department" value="SPT"', false);
    }

    public function test_the_central_admin_is_still_asked_because_they_have_a_choice(): void
    {
        $admin = User::factory()->allDepartmentsAdmin()->create();
        User::factory()->lecturer('SPT')->create();
        User::factory()->lecturer('PE')->create();

        $this->actingAs($admin)
            ->get('/admin/courses/create')
            ->assertOk()
            ->assertSee('Select a department');
    }

    public function test_the_department_a_module_belongs_to_is_still_posted(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        $lecturer = User::factory()->lecturer('SPT')->create();

        // Hiding the control must not stop it being submitted, or every
        // module this admin creates would fail validation.
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'code' => 'SPT900',
                'name' => 'Made without picking a department',
                'department' => 'SPT',
                'lecturer_id' => $lecturer->id,
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
            ])
            ->assertRedirect(route('admin.courses.index'));

        $this->assertSame('SPT', Course::where('code', 'SPT900')->first()?->department);
    }

    /* ---------------------------------------------------------------------
     | The roster's department check
     * ------------------------------------------------------------------ */

    public function test_a_roster_says_nothing_about_department_when_it_agrees(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        $student = User::factory()->student('SPT')->create();

        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $module))
            ->assertOk()
            ->assertDontSee('This student is not in');
    }

    public function test_a_roster_speaks_up_when_a_student_is_in_the_wrong_department(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());

        // Written straight to the table, which is the only way this state
        // arises — the enrolment endpoint refuses it. The pill is the one
        // thing that would surface such a row, so quietening the column for
        // the ordinary case must not quieten this.
        $wrong = User::factory()->student('PE')->create(['name' => 'Wrong Department']);
        Enrollment::create(['user_id' => $wrong->id, 'course_id' => $module->id]);

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $module))
            ->assertOk()
            ->assertSee('Wrong Department')
            ->assertSee('This student is not in SPT.');
    }

    /* ---------------------------------------------------------------------
     | The shared profile, which three roles use
     * ------------------------------------------------------------------ */

    public function test_an_admins_profile_does_not_ask_student_questions(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        // The wording had two branches for three roles, so an admin landed
        // on the student side: a "Student ID", a "Program", and a list of
        // enrolled courses that could only ever be empty.
        $this->actingAs($admin)
            ->get('/admin/account')
            ->assertOk()
            ->assertSee('Staff ID')
            ->assertDontSee('Student ID')
            ->assertDontSee('Program')
            ->assertDontSee('Enrolled Courses');
    }

    public function test_a_student_still_gets_the_student_wording(): void
    {
        $student = User::factory()->student('SPT')->create();

        $this->actingAs($student)
            ->get('/account')
            ->assertOk()
            ->assertSee('Student ID')
            ->assertSee('Program')
            ->assertSee('Enrolled Courses');
    }

    public function test_a_lecturer_still_gets_the_courses_they_teach(): void
    {
        $lecturer = User::factory()->lecturer('SPT')->create();

        $this->actingAs($lecturer)
            ->get('/lecturer/account')
            ->assertOk()
            ->assertSee('Staff ID')
            ->assertSee('Courses Teaching');
    }

    /* ---------------------------------------------------------------------
     | The central admin's dashboard
     |
     | The same queue, asked across both departments. It used to report only
     | accounts with no department, so the admin who runs everything saw less
     | than either admin who runs one thing.
     * ------------------------------------------------------------------ */

    public function test_the_central_admin_is_shown_gaps_in_both_departments(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create();

        User::factory()->student('SPT')->create(['name' => 'Adrift In SPT']);
        $this->module('PE101', 'PE', User::factory()->lecturer('PE')->create());

        $this->actingAs($central)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Modules with no students')
            ->assertSee('PE101')
            ->assertSee('Students not enrolled in anything')
            ->assertSee('Adrift In SPT');
    }

    public function test_an_account_with_no_department_is_one_problem_not_two(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create();

        // No department and no enrollment. Reported once, as the department
        // gap, because enrolling them is impossible until that is fixed — a
        // queue that lists it twice never empties in one pass.
        $stray = User::factory()->student('SPT')->create([
            'name' => 'Belongs Nowhere',
            'department' => null,
        ]);

        $response = $this->actingAs($central)->get('/admin/dashboard')->assertOk();

        $response->assertSee('Accounts without a department');
        $response->assertDontSee('Students not enrolled in anything');
        $this->assertSame(1, substr_count($response->getContent(), $stray->name));
    }

    public function test_the_central_admins_clean_slate_says_so_too(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create();
        $student = User::factory()->student('SPT')->create();
        $module = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());

        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        $this->actingAs($central)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Nothing is waiting on you');
    }

    public function test_each_department_figure_opens_that_departments_list(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create();

        // Narrowed to one department: the point of the figure is that it
        // counts SPT, so the list behind it has to as well.
        //
        // Escaped rather than raw, because a two-parameter href carries an
        // &amp; in the markup and the raw route string would never match.
        $this->actingAs($central)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee(route('admin.users.index', ['department' => 'SPT', 'role' => 'student']))
            ->assertSee(route('admin.users.index', ['department' => 'PE', 'role' => 'lecturer']))
            ->assertSee(route('admin.courses.index', ['department' => 'PE']));
    }

    public function test_the_system_admin_keeps_a_report_rather_than_a_queue(): void
    {
        $system = User::factory()->admin()->create();
        User::factory()->student('SPT')->create(['name' => 'Adrift In SPT']);

        // Running the system is not running a department: these gaps belong
        // to the admins who can actually close them.
        $this->actingAs($system)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('You administer NOVA itself')
            ->assertDontSee('Needs your attention')
            ->assertDontSee('Adrift In SPT');
    }

    public function test_the_other_departments_gaps_are_not_this_admins_queue(): void
    {
        $spt = User::factory()->departmentAdmin('SPT')->create();
        $sptStudent = User::factory()->student('SPT')->create();
        $sptModule = $this->module('SPT101', 'SPT', User::factory()->lecturer('SPT')->create());
        Enrollment::create(['user_id' => $sptStudent->id, 'course_id' => $sptModule->id]);

        // PE is in a mess, and none of it belongs on the SPT dashboard.
        User::factory()->student('PE')->create(['name' => 'Adrift In PE']);
        $this->module('PE101', 'PE', User::factory()->lecturer('PE')->create());

        $this->actingAs($spt)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Nothing is waiting on you')
            ->assertDontSee('Adrift In PE')
            ->assertDontSee('PE101');
    }
}
