<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Enough of a cohort for each department to look like a real one.
 *
 * DatabaseSeeder builds a deliberately small set of accounts and modules, each
 * one there to cover a specific case the tests care about — the student
 * enrolled in nothing, the module nobody can see from the other department.
 * That leaves two departments of two modules apiece, which is too thin to
 * judge a listing, a filter, a roster or a gradebook by.
 *
 * This tops each department up to the size it should run at — three modules
 * for SPT, five for PE — and ten students apiece. It counts what is already
 * there rather than assuming, and it only ever adds, so:
 *
 *   - running it twice does nothing the second time;
 *   - accounts renamed or added by hand keep their names and their rosters;
 *   - the students DatabaseSeeder leaves in no module on purpose stay that
 *     way, by name, so the dashboard panel that reports them keeps a case to
 *     report.
 *
 * Any other student in no module is given one, whoever created them — an
 * account that can see nothing is the one state a demo should not be left in.
 *
 * Run on its own with:  php artisan db:seed --class=DemoCohortSeeder
 */
class DemoCohortSeeder extends Seeder
{
    /**
     * How many modules a department is filled out to.
     *
     * Per department rather than one number for all: SPT runs three trades
     * and PE five, and a single constant quietly invented modules for
     * whichever department was smaller.
     *
     * @var array<string, int>
     */
    private function modulesPerDepartment(string $department): int
    {
        $catalogue = $this->catalogue();

        return count($catalogue[$department] ?? []) ?: self::MODULES_PER_DEPARTMENT_DEFAULT;
    }

    /** For a department this seeder has no size on record for. */
    private const MODULES_PER_DEPARTMENT_DEFAULT = 5;

    private const STUDENTS_PER_DEPARTMENT = 10;

    /** Each student joins this many modules, spread so no module is empty. */
    private const MODULES_PER_STUDENT = 3;

    /**
     * Left in no module deliberately, and so skipped here.
     *
     * DatabaseSeeder creates this student enrolled in nothing so the tests can
     * tell "department isolation works" apart from "enrollment isolation
     * works" — passing one looks like passing both without a row like this —
     * and so the admin dashboard's "students not enrolled in anything" panel
     * has something to show. Enrolling them would quietly remove both.
     *
     * @var array<int, string>
     */
    private const UNENROLLED_ON_PURPOSE = [
        'amin@nova.edu',
    ];

    private const TERM_START = '2026-05-20';

    private const TERM_END = '2026-12-20';

    /**
     * Candidate modules, drawn on in order for whatever the department is
     * short of. A code already in use is skipped rather than overwritten.
     *
     * @var array<string, array<int, array{0: string, 1: string, 2: string}>>
     */
    /**
     * Candidate modules for whatever a department is short of, built from
     * the institution's own catalogue rather than written out here. The
     * Ministry's trades, the prison's workshops and the bureau's
     * enforcement modules all arrive through the same door.
     *
     * @return array<string, list<array{0: string, 1: string, 2: string}>>
     */
    private function catalogue(): array
    {
        $departments = config('tenant.departments');
        $byDepartment = [];

        foreach (config('tenant.modules') as $slot => $module) {
            $code = $departments[str_starts_with($slot, 'A') ? 0 : 1]['code'];
            $byDepartment[$code][] = [$module['code'], $module['name'], $module['description']];
        }

        return $byDepartment;
    }

    /**
     * Candidate students, drawn on the same way. Ten each, so a department
     * can be filled from nothing if this ever runs against an empty database.
     *
     * Keyed by position rather than by department code: the first list fills
     * whichever department the institution lists first. Names do not change
     * between clients -- only what they are studying does.
     *
     * @var array<string, array<int, string>>
     */
    private const STUDENTS = [
        'A' => [
            'Hakim Danial', 'Nurul Izzati', 'Faiz Rahman', 'Dayang Suriani',
            'Iskandar Zulkarnain', 'Khairul Anwar', 'Masayu Hartini',
            'Rosli Ibrahim', 'Nabilah Yusof', 'Hazwan Asyraf',
        ],
        'B' => [
            'Haziq Firdaus', 'Syafiqah Liyana', 'Zainal Abidin',
            'Norhayati Salleh', 'Mohd Taufik', 'Adibah Suhaila',
            'Razak Mahmud', 'Juliana Hamid', 'Hafizuddin Omar', 'Sarina Hamzah',
        ],
    ];

    /** @return array<int, string> the candidate names for one department. */
    private function studentsFor(string $department): array
    {
        $departments = config('tenant.departments');
        $position = $departments[0]['code'] === $department ? 'A' : 'B';

        return self::STUDENTS[$position];
    }

    public function run(): void
    {
        foreach (Department::cases() as $department) {
            $modules = $this->topUpModules($department->value);

            $this->topUpStudents($department->value);

            // Asked of the database rather than tracked through this method:
            // a student added through the admin screen weeks ago and never
            // enrolled is in exactly the same state as one created a line
            // above, and wants the same thing done about it.
            $enrolled = $this->enrolTheUnenrolled($department->value, $modules);

            $this->command?->info(sprintf(
                '%s: %d modules, %d students (%d given a roster).',
                $department->value,
                $modules->count(),
                User::where('role', 'student')->where('department', $department->value)->count(),
                $enrolled->count(),
            ));
        }
    }

    /**
     * @return Collection<int, Course> every module the department has after this
     */
    private function topUpModules(string $department): Collection
    {
        $target = $this->modulesPerDepartment($department);

        $short = $target - Course::where('department', $department)->count();

        if ($short > 0) {
            $lecturer = $this->lecturerFor($department);

            $candidates = collect($this->catalogue()[$department] ?? [])
                ->reject(fn (array $m) => Course::where('code', $m[0])->exists())
                ->take($short);

            foreach ($candidates as [$code, $name, $description]) {
                Course::create([
                    'code' => $code,
                    'name' => $name,
                    'description' => $description,
                    'department' => $department,
                    'lecturer_id' => $lecturer->id,
                    'start_date' => self::TERM_START,
                    'end_date' => self::TERM_END,
                ]);
            }

            if ($candidates->count() < $short) {
                $this->command?->warn(
                    "{$department}: ran out of candidate modules, ".
                    ($short - $candidates->count()).' short of '.$target.'.'
                );
            }
        }

        return Course::where('department', $department)->orderBy('code')->get();
    }

    private function topUpStudents(string $department): void
    {
        $short = self::STUDENTS_PER_DEPARTMENT
            - User::where('role', 'student')->where('department', $department)->count();

        if ($short <= 0) {
            return;
        }

        $names = collect($this->studentsFor($department) ?? [])
            ->reject(fn (string $name) => User::where('email', $this->emailFor($name))->exists())
            ->take($short);

        foreach ($names as $name) {
            User::create([
                'name' => $name,
                'email' => $this->emailFor($name),
                'password' => Hash::make('password'),
                'role' => 'student',
                'department' => $department,
            ]);
        }

        if ($names->count() < $short) {
            $this->command?->warn(
                "{$department}: ran out of candidate students, ".
                ($short - $names->count()).' short of '.self::STUDENTS_PER_DEPARTMENT.'.'
            );
        }
    }

    /**
     * Give a module to every student in the department who has none.
     *
     * @return Collection<int, User> the ones that got one
     */
    private function enrolTheUnenrolled(string $department, Collection $modules): Collection
    {
        $stragglers = User::where('role', 'student')
            ->where('department', $department)
            ->whereNotIn('email', self::UNENROLLED_ON_PURPOSE)
            ->doesntHave('enrollments')
            ->orderBy('id')
            ->get();

        $this->enrol($stragglers, $modules);

        return $stragglers;
    }

    /**
     * Put each of these students into a few of their department's modules.
     *
     * Only ever called with students who are in none, so it never disturbs a
     * roster somebody arranged on purpose.
     *
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Course>  $modules
     */
    private function enrol(Collection $students, Collection $modules): void
    {
        if ($modules->isEmpty()) {
            return;
        }

        $perStudent = min(self::MODULES_PER_STUDENT, $modules->count());

        // Each student starts at a different point in the list, so the
        // modules fill evenly instead of the first few taking everybody.
        foreach ($students->values() as $i => $student) {
            for ($offset = 0; $offset < $perStudent; $offset++) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $modules[($i + $offset) % $modules->count()]->id,
                ]);
            }
        }
    }

    /**
     * A module cannot exist without a lecturer, and the lecturer must be in
     * the same department or Course::visibleTo() would hide their own module
     * from them. Only creates one if the department has none at all, which
     * happens when this seeder runs on its own against an empty database.
     */
    private function lecturerFor(string $department): User
    {
        $existing = User::where('role', 'lecturer')
            ->where('department', $department)
            ->orderBy('id')
            ->first();

        return $existing ?? User::firstOrCreate(
            ['email' => 'lecturer.'.Str::lower($department).'@nova.edu'],
            [
                'name' => $department.' Lecturer',
                'password' => Hash::make('password'),
                'role' => 'lecturer',
                'department' => $department,
            ]
        );
    }

    /** "Hakim Danial" becomes hakim.danial@nova.edu. */
    private function emailFor(string $name): string
    {
        return Str::slug($name, '.').'@nova.edu';
    }
}
