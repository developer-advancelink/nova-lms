<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What the signed-in person's chip calls them.
 *
 * The role alone cannot say who is signed in: four accounts can all be "Admin"
 * while one runs SPT, one runs PE, one runs both and one runs no department at
 * all, and "Lecturer" leaves out the department the person teaches in. The
 * distinguishing part goes in the label.
 */
class RoleLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_department_admin_is_named_after_their_department(): void
    {
        $this->assertSame(
            'SPT Admin',
            User::factory()->departmentAdmin('SPT')->create()->roleLabel()
        );

        $this->assertSame(
            'PE Admin',
            User::factory()->departmentAdmin('PE')->create()->roleLabel()
        );
    }

    public function test_the_wider_admins_are_named_after_their_reach(): void
    {
        $this->assertSame('System Admin', User::factory()->admin()->create()->roleLabel());

        $this->assertSame(
            'Central Admin',
            User::factory()->allDepartmentsAdmin()->create()->roleLabel()
        );
    }

    public function test_lecturers_and_students_are_named_after_their_department(): void
    {
        $this->assertSame('SPT Lecturer', User::factory()->lecturer('SPT')->create()->roleLabel());
        $this->assertSame('PE Student', User::factory()->student('PE')->create()->roleLabel());
    }

    public function test_an_account_with_no_department_keeps_the_bare_role(): void
    {
        // The fail-closed state the accounts screen flags in red: there is
        // nothing to prefix, so nothing is prefixed.
        $stray = User::factory()->student('SPT')->create();
        $stray->forceFill(['department' => null])->save();

        $this->assertSame('Student', $stray->fresh()->roleLabel());
    }

    public function test_a_lecturers_chip_names_their_department(): void
    {
        $lecturer = User::factory()->lecturer('PE')->create(['name' => 'Dr Hanafi']);

        $this->actingAs($lecturer)
            ->get('/lecturer/dashboard')
            ->assertOk()
            ->assertSee('PE Lecturer');
    }

    public function test_an_admin_row_with_no_scope_says_the_least_that_is_true(): void
    {
        $broken = User::factory()->admin()->create();
        $broken->forceFill(['admin_scope' => null, 'department' => null])->save();

        $this->assertSame('Admin', $broken->fresh()->roleLabel());
    }

    public function test_the_chip_carries_it_on_every_admin_screen(): void
    {
        $spt = User::factory()->departmentAdmin('SPT')->create(['name' => 'Hajah Mariam']);

        $this->actingAs($spt)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('SPT Admin')
            // The bare word would mean this admin looks the same as the one
            // running the other department.
            ->assertDontSee('>Admin<', false);
    }

    public function test_a_persons_own_profile_agrees_with_their_chip(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create();

        $this->actingAs($central)
            ->get('/admin/account')
            ->assertOk()
            ->assertSee('Central Admin');
    }

    public function test_the_badge_and_the_chip_call_it_the_same_thing(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create(['name' => 'Pengiran Osman']);

        $this->actingAs($central)
            ->get(route('admin.dashboard'))
            ->assertOk()
            // The chip in the corner and the badge beside the name.
            ->assertSee('Central Admin')
            ->assertSee('Central')
            ->assertDontSee('Oversight');
    }

    public function test_the_account_filter_still_means_every_department(): void
    {
        $central = User::factory()->allDepartmentsAdmin()->create();

        // The filter's first option is the plain words "All departments" and
        // keeps them: it is a choice about which accounts to show, not the
        // name of a kind of admin.
        $this->actingAs($central)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('All departments');
    }
}
