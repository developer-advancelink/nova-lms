<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Departments moved from an enum to a table.
 *
 * The surface was kept deliberately identical so the ten places that read it
 * did not have to change, which means the risk is not that something fails
 * loudly — it is that something resolves to null and a screen quietly goes
 * blank, or that a third department appears and gets treated as the second.
 * These pin the parts an enum used to guarantee for free.
 */
class DepartmentsAsDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_shipped_pair_exists_in_its_familiar_order(): void
    {
        // Ordered, not just present: an enum has an order and every screen
        // that lists departments inherited it. Sorting by code would put PE
        // first and silently rearrange the dashboard.
        $this->assertSame(['SPT', 'PE'], Department::values());
    }

    public function test_seeding_again_changes_nothing(): void
    {
        $before = Department::cached()->pluck('id', 'code');

        $this->seed(DepartmentSeeder::class);

        $this->assertEquals($before, Department::cached()->pluck('id', 'code'));
    }

    public function test_a_code_resolves_to_its_name_and_colours(): void
    {
        $spt = Department::tryFromValue('SPT');

        $this->assertNotNull($spt);
        $this->assertSame('SPT', $spt->value);
        $this->assertSame('SPT', $spt->shortLabel());
        $this->assertSame('Sekolah Pertukangan Tentera (SPT)', $spt->label());
        $this->assertStringContainsString('sky', $spt->pillClasses());
        $this->assertStringContainsString('sky', $spt->stripeClasses());
    }

    public function test_an_unknown_or_missing_code_resolves_to_nothing(): void
    {
        // Null is ordinary — an admin belongs to no department — so this has
        // to be a quiet null rather than an exception.
        $this->assertNull(Department::tryFromValue(null));
        $this->assertNull(Department::tryFromValue(''));
        $this->assertNull(Department::tryFromValue('NOPE'));
    }

    public function test_a_third_department_is_offered_everywhere_the_first_two_are(): void
    {
        // The point of the exercise. An institution with three departments
        // should need no code change, so adding a row has to be enough.
        Department::create([
            'code' => 'LAW',
            'name' => 'School of Law',
            'accent' => 'violet',
            'position' => 2,
        ]);

        $this->assertSame(['SPT', 'PE', 'LAW'], Department::values());

        $law = Department::tryFromValue('LAW');
        $this->assertSame('School of Law', $law->label());
        $this->assertStringContainsString('violet', $law->pillClasses());
    }

    public function test_an_accent_nobody_defined_falls_back_rather_than_rendering_unstyled(): void
    {
        // Tailwind only ships classes it can see written down, so a colour
        // invented in the database has no stylesheet behind it. Falling back
        // to slate keeps a pill looking like a pill.
        $odd = Department::create([
            'code' => 'ODD',
            'name' => 'Department of Odd',
            'accent' => 'chartreuse',
            'position' => 9,
        ]);

        $this->assertStringContainsString('slate', $odd->pillClasses());
        $this->assertStringContainsString('slate', $odd->stripeClasses());
    }

    public function test_a_department_knows_its_people_and_its_modules(): void
    {
        $lecturer = User::factory()->lecturer('SPT')->create();
        User::factory()->student('PE')->create();

        Course::create([
            'code' => 'SPT900',
            'name' => 'Example',
            'department' => 'SPT',
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        // Joined on the code, because that is what users.department and
        // courses.department hold — the refactor deliberately did not turn
        // them into foreign keys.
        $spt = Department::tryFromValue('SPT');

        $this->assertSame(1, $spt->courses()->count());
        $this->assertTrue($spt->users()->where('id', $lecturer->id)->exists());
    }
}
