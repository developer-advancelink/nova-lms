<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * The departments this build ships with.
 *
 * Separated from DatabaseSeeder because it is the first thing that has to
 * exist: accounts and modules store a department code, and the admin forms
 * offer the set of departments as their allow-list, so with none of these
 * rows an admin can be given no department and every department-scoped form
 * rejects everything.
 *
 * The list comes from the institution's profile in config/tenant.php, not
 * from here, so a different deployment changes one config entry and nothing
 * else moves — nothing in the application names a department.
 *
 * firstOrCreate, so running it against a database that already has these —
 * including one the create-table migration backfilled — changes nothing, and
 * a name or accent an admin has edited since is left alone.
 */
class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('tenant.departments', []) as $position => $department) {
            Department::firstOrCreate(
                ['code' => $department['code']],
                [
                    'name' => $department['name'],
                    'accent' => $department['accent'],
                    'position' => $position,
                ]
            );
        }

        Department::forgetCached();
    }
}
