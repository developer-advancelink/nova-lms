<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Which portrait each seeded account shows.
 *
 * Keyed by email and applied after the accounts exist, rather than set at
 * each User::create() call: the accounts come from two seeders — the small
 * fixture set in DatabaseSeeder and the cohort in DemoCohortSeeder — and
 * splitting the list across both would mean reading two files to answer one
 * question, with no way to see at a glance who had been missed.
 *
 * Only ever fills a blank. An account whose gender somebody has already set
 * through the admin screen keeps it, so re-running this cannot overwrite a
 * correction with the value this file was born with.
 *
 * An address not listed here is left null and keeps the drawn placeholder,
 * which is also what every account created from now on starts as until an
 * admin chooses.
 */
class UserGenderSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const PORTRAITS = [
        // PE
        'pe.admin@nova.mindef.gov.bn'       => 'male',
        'hanafi@university.edu'             => 'male',
        'aisyah@university.edu'             => 'female',
        'ali@university.edu'                => 'male',
        'haziq.firdaus@university.edu'      => 'male',
        'mohd.taufik@university.edu'        => 'male',
        'nadia@university.edu'              => 'female',
        'norhayati.salleh@university.edu'   => 'female',
        'shafiq@university.edu'             => 'male',
        'shah@university.edu'               => 'male',
        'syafiqah.liyana@university.edu'    => 'female',
        'zainal.abidin@university.edu'      => 'male',

        // SPT
        'spt.admin@nova.mindef.gov.bn'      => 'female',
        'rashid@university.edu'             => 'male',
        'amin@university.edu'               => 'male',
        'zuhairah@university.edu'           => 'female',
        'dayang.suriani@university.edu'     => 'female',
        'faiz.rahman@university.edu'        => 'male',
        'hakim.danial@university.edu'       => 'male',
        'iskandar.zulkarnain@university.edu'=> 'male',
        'khairul.anwar@university.edu'      => 'male',
        'masayu.hartini@university.edu'     => 'female',
        'nurul.izzati@university.edu'       => 'female',
        'siti@university.edu'               => 'female',

        // No department
        'admin@nova.mindef.gov.bn'          => 'female',
        'oversight@nova.mindef.gov.bn'      => 'male',
    ];

    public function run(): void
    {
        $set = 0;

        foreach (self::PORTRAITS as $email => $gender) {
            $set += User::where('email', $email)
                ->whereNull('gender')
                ->update(['gender' => $gender]);
        }

        $this->command?->info(sprintf(
            '%d of %d portraits set; %d accounts still without one.',
            $set,
            count(self::PORTRAITS),
            User::whereNull('gender')->count(),
        ));
    }

    /**
     * Guards the list against the accounts drifting out from under it: an
     * address renamed in DatabaseSeeder would otherwise silently stop
     * matching and that person would quietly lose their portrait.
     *
     * @return array<int, string>
     */
    public static function emails(): array
    {
        return array_keys(self::PORTRAITS);
    }
}
