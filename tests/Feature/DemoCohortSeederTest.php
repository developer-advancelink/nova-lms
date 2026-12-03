<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\DemoCohortSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The seeder that fills both departments out to a believable size.
 *
 * Worth testing because its whole job is to be safe to re-run against a
 * database somebody has been editing by hand: it has to add what is missing,
 * leave alone what is not, and know about the one student who is empty on
 * purpose. None of that is visible from reading the output once.
 */
class DemoCohortSeederTest extends TestCase
{
    use RefreshDatabase;

    private function studentsIn(string $department): int
    {
        return User::where('role', 'student')->where('department', $department)->count();
    }

    public function test_it_fills_both_departments_from_nothing(): void
    {
        $this->seed(DemoCohortSeeder::class);

        // Per department: SPT runs three trades, PE five.
        foreach (['SPT' => 3, 'PE' => 5] as $department => $modules) {
            $this->assertSame($modules, Course::where('department', $department)->count());
            $this->assertSame(10, $this->studentsIn($department));
        }
    }

    public function test_every_module_ends_up_with_a_roster(): void
    {
        $this->seed(DemoCohortSeeder::class);

        // An empty module is the thing the admin dashboard flags, so a seeder
        // that creates a department's worth of them has not helped.
        $this->assertSame(0, Course::doesntHave('enrollments')->count());
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->seed(DemoCohortSeeder::class);

        $before = [User::count(), Course::count(), Enrollment::count()];

        $this->seed(DemoCohortSeeder::class);

        $this->assertSame($before, [User::count(), Course::count(), Enrollment::count()]);
    }

    public function test_it_tops_up_rather_than_duplicating_what_is_there(): void
    {
        $lecturer = User::factory()->lecturer('SPT')->create();

        $existing = Course::create([
            'code' => 'CS101',
            'name' => 'Web Development',
            'department' => 'SPT',
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $this->seed(DemoCohortSeeder::class);

        $this->assertSame(3, Course::where('department', 'SPT')->count());
        $this->assertSame(1, Course::where('code', 'CS101')->count());

        // Not overwritten, and not re-pointed at a different lecturer.
        $this->assertSame('Web Development', $existing->fresh()->name);
        $this->assertSame($lecturer->id, $existing->fresh()->lecturer_id);
    }

    public function test_the_student_left_out_on_purpose_stays_out(): void
    {
        $amin = User::factory()->student('SPT')->create(['email' => 'amin@nova.edu']);

        $this->seed(DemoCohortSeeder::class);

        // Enrolling them would quietly cost the isolation tests the one row
        // that tells enrollment scoping apart from department scoping.
        $this->assertSame(0, $amin->fresh()->enrollments()->count());
    }

    public function test_a_student_added_by_hand_is_given_a_roster(): void
    {
        $added = User::factory()->student('PE')->create(['email' => 'added.later@nova.edu']);

        $this->seed(DemoCohortSeeder::class);

        $this->assertGreaterThan(0, $added->fresh()->enrollments()->count());
    }

    public function test_a_roster_somebody_arranged_is_left_as_it_is(): void
    {
        $lecturer = User::factory()->lecturer('PE')->create();
        $student = User::factory()->student('PE')->create();

        $module = Course::create([
            'code' => 'PE999',
            'name' => 'Hand-made module',
            'department' => 'PE',
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $student->id, 'course_id' => $module->id]);

        $this->seed(DemoCohortSeeder::class);

        // One module already, so this student is not a straggler and gains
        // nothing — being in few modules is not the same as being in none.
        $this->assertSame([$module->id], $student->fresh()->enrollments()->pluck('course_id')->all());
    }
}
