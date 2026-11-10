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
 * This is the file a different institution replaces. The codes here are the
 * ones the Ministry of Defence build uses and the ones already written into
 * users.department and courses.department; a fresh deployment elsewhere
 * swaps the list and nothing else moves, because nothing in the application
 * names a department.
 *
 * firstOrCreate, so running it against a database that already has these —
 * including one the create-table migration backfilled — changes nothing, and
 * a name or accent an admin has edited since is left alone.
 */
class DepartmentSeeder extends Seeder
{
    /**
     * @var array<int, array{code: string, name: string, accent: string}>
     */
    public const DEPARTMENTS = [
        ['code' => 'SPT', 'name' => 'Sekolah Pertukangan Tentera (SPT)', 'accent' => 'sky'],
        ['code' => 'PE',  'name' => 'Pusat Evolusi (PE)',                'accent' => 'emerald'],
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $position => $department) {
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
