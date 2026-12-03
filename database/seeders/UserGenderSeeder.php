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
        'pe.admin@nova.edu'       => 'male',
        'hanafi@nova.edu'             => 'male',
        'aisyah@nova.edu'             => 'female',
        'ali@nova.edu'                => 'male',
        'haziq.firdaus@nova.edu'      => 'male',
        'mohd.taufik@nova.edu'        => 'male',
        'nadia@nova.edu'              => 'female',
        'norhayati.salleh@nova.edu'   => 'female',
        'shafiq@nova.edu'             => 'male',
        'shah@nova.edu'               => 'male',
        'syafiqah.liyana@nova.edu'    => 'female',
        'zainal.abidin@nova.edu'      => 'male',

        // SPT
        'spt.admin@nova.edu'      => 'female',
        'rashid@nova.edu'             => 'male',
        'amin@nova.edu'               => 'male',
        'zuhairah@nova.edu'           => 'female',
        'dayang.suriani@nova.edu'     => 'female',
        'faiz.rahman@nova.edu'        => 'male',
        'hakim.danial@nova.edu'       => 'male',
        'iskandar.zulkarnain@nova.edu'=> 'male',
        'khairul.anwar@nova.edu'      => 'male',
        'masayu.hartini@nova.edu'     => 'female',
        'nurul.izzati@nova.edu'       => 'female',
        'siti@nova.edu'               => 'female',

        // No department
        'admin@nova.edu'          => 'female',
        'oversight@nova.edu'      => 'male',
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
