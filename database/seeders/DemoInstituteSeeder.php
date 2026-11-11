<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The unnamed institution NOVA is shown to prospects as.
 *
 * Deliberately not given a name: an invented college still asks the room to
 * picture somewhere that is not theirs, where a placeholder lets them put
 * their own institution in it. What it is called comes from the demo profile
 * in config/tenant.php, not from here.
 *
 * Everyone here is invented. Nothing from the Ministry of Defence build is
 * reachable from this data: different names, different addresses, different
 * departments, and its own database file, so a demo cannot accidentally put
 * one client's staff list in front of another's.
 *
 * Deliberately busy. An institution seeded to a tidy zero demos badly —
 * every dashboard reads "nothing is waiting on you", every list is short,
 * and the screens that do the most work have nothing to show. So the data
 * here is shaped to exercise them:
 *
 *   - assignments land across all four states a student can be in, which is
 *     the whole point of the status sort;
 *   - two things sit in the admin's attention queue, because an empty queue
 *     never demonstrates that the queue exists;
 *   - one module is deliberately left with no roster, which is what the
 *     admin dashboard flags;
 *   - rosters vary in size, so the numbers on screen look observed rather
 *     than generated.
 *
 * Run by DatabaseSeeder when APP_TENANT=demo.
 */
class DemoInstituteSeeder extends Seeder
{
    private const PASSWORD = 'password';

    private const TERM_START = '2026-09-07';

    private const TERM_END = '2027-06-19';

    /** @var array<string, array<int, array{0: string, 1: string}>> */
    private const STAFF = [
        'ENG' => [['Haslinda Karim', 'female'], ['Fauzi Mansor', 'male']],
        'BUS' => [['Zarina Othman', 'female']],
        'HSC' => [['Hafiz Jamaludin', 'male']],
        'COM' => [['Suraya Baharudin', 'female'], ['Rizal Hashim', 'male']],
    ];

    /** @var array<string, array<int, array{0: string, 1: string}>> */
    private const STUDENTS = [
        'ENG' => [
            ['Aqilah Mansur', 'female'], ['Aiman Zulhilmi', 'male'], ['Hidayah Roslan', 'female'],
            ['Irfan Shahrin', 'male'], ['Nabil Harith', 'male'], ['Qistina Azmi', 'female'],
            ['Syahmi Ridzuan', 'male'], ['Wan Nurliyana', 'female'],
        ],
        'BUS' => [
            ['Amirul Fahmi', 'male'], ['Farhana Mokhtar', 'female'], ['Hariz Nazmi', 'male'],
            ['Maisarah Johari', 'female'], ['Luqman Hadi', 'male'], ['Sabrina Kamarul', 'female'],
        ],
        'HSC' => [
            ['Aliya Syazwani', 'female'], ['Rayyan Sulaiman', 'male'], ['Natasha Adlina', 'female'],
            ['Zikri Hamdan', 'male'], ['Yasmin Nadhirah', 'female'],
        ],
        'COM' => [
            ['Adam Haikal', 'male'], ['Balqis Zahirah', 'female'], ['Hazim Daniyal', 'male'],
            ['Insyirah Nasuha', 'female'], ['Mikail Zharfan', 'male'], ['Sofea Alisya', 'female'],
            ['Zaquan Ikhwan', 'male'],
        ],
    ];

    /** @var array<string, array<int, array{0: string, 1: string, 2: string}>> */
    private const MODULES = [
        'ENG' => [
            ['ENG110', 'Engineering Mathematics', 'Calculus, linear algebra and their use in engineering problems.'],
            ['ENG140', 'Materials & Manufacturing', 'Properties of materials and the processes that shape them.'],
            ['ENG210', 'Thermodynamics', 'Energy, heat and work in real systems.'],
        ],
        'BUS' => [
            ['BUS101', 'Principles of Management', 'How organisations are structured, staffed and led.'],
            ['BUS150', 'Financial Accounting', 'Reading, preparing and interpreting financial statements.'],
        ],
        'HSC' => [
            ['HSC120', 'Human Anatomy', 'Structure of the human body, system by system.'],
            ['HSC180', 'Patient Care Practice', 'Clinical skills and the standards that govern them.'],
        ],
        'COM' => [
            ['COM101', 'Programming Fundamentals', 'Writing, reading and reasoning about code.'],
            ['COM160', 'Databases & SQL', 'Relational modelling and querying at a working level.'],
            ['COM240', 'Web Application Development', 'Building and deploying applications for the web.'],
            // Left with no roster on purpose: the admin dashboard flags
            // modules nobody can see, and a queue with nothing in it proves
            // nothing.
            ['COM280', 'Cloud Infrastructure', 'Provisioning and operating services in the cloud.'],
        ],
    ];

    public function run(): void
    {
        $this->call(DepartmentSeeder::class);

        $admins = $this->admins();
        $lecturers = $this->lecturers();
        $students = $this->students();
        $modules = $this->modules($lecturers);

        $this->enrol($students, $modules);
        $this->coursework($modules, $students);
        $this->announcements($admins);

        $this->command?->info(sprintf(
            '%s: %d departments, %d staff, %d students, %d modules.',
            config('tenant.name'),
            count(config('tenant.departments')),
            count($admins) + $lecturers->count(),
            $students->count(),
            $modules->count(),
        ));
    }

    /**
     * @return array<string, User>
     */
    private function admins(): array
    {
        $domain = config('tenant.email_domain');

        return [
            'system' => $this->account('Shahrul Nizam', "it@{$domain}", 'admin', null, 'male', ['admin_scope' => 'system']),
            'central' => $this->account('Noraini Jaafar', "registry@{$domain}", 'admin', null, 'female', ['admin_scope' => 'all']),
            // One department admin, so the demo can show both the wide view
            // and the single-department view without inventing four people
            // who all do the same job.
            'eng' => $this->account('Azman Mustafa', "eng.admin@{$domain}", 'admin', 'ENG', 'male', ['admin_scope' => 'department']),
            'com' => $this->account('Marlina Kadir', "com.admin@{$domain}", 'admin', 'COM', 'female', ['admin_scope' => 'department']),
        ];
    }

    private function lecturers(): \Illuminate\Support\Collection
    {
        $out = collect();

        foreach (self::STAFF as $code => $people) {
            foreach ($people as [$name, $gender]) {
                $out->push($this->account($name, $this->email($name), 'lecturer', $code, $gender));
            }
        }

        return $out;
    }

    private function students(): \Illuminate\Support\Collection
    {
        $out = collect();

        foreach (self::STUDENTS as $code => $people) {
            foreach ($people as [$name, $gender]) {
                $out->push($this->account($name, $this->email($name), 'student', $code, $gender));
            }
        }

        return $out;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, User>  $lecturers
     * @return \Illuminate\Support\Collection<int, Course>
     */
    private function modules(\Illuminate\Support\Collection $lecturers): \Illuminate\Support\Collection
    {
        $out = collect();

        foreach (self::MODULES as $code => $list) {
            $owners = $lecturers->where('department', $code)->values();

            foreach ($list as $i => [$moduleCode, $name, $description]) {
                $out->push(Course::firstOrCreate(
                    ['code' => $moduleCode],
                    [
                        'name' => $name,
                        'description' => $description,
                        'department' => $code,
                        // Spread across the department's staff, so a lecturer
                        // dashboard is not either empty or the whole school.
                        'lecturer_id' => $owners[$i % max($owners->count(), 1)]->id,
                        'start_date' => self::TERM_START,
                        'end_date' => self::TERM_END,
                    ]
                ));
            }
        }

        return $out;
    }

    /**
     * Rosters of uneven size, and one student left out entirely.
     *
     * @param  \Illuminate\Support\Collection<int, User>  $students
     * @param  \Illuminate\Support\Collection<int, Course>  $modules
     */
    private function enrol(\Illuminate\Support\Collection $students, \Illuminate\Support\Collection $modules): void
    {
        foreach ($students as $i => $student) {
            $available = $modules->where('department', $student->department)->values();

            if ($available->isEmpty()) {
                continue;
            }

            // Every fifth student is left unenrolled, which is what the
            // admin dashboard's second panel reports.
            if ($i % 11 === 5) {
                continue;
            }

            // COM280 is the module nobody is on; skip it for everyone.
            $joinable = $available->reject(fn (Course $c) => $c->code === 'COM280')->values();
            $take = min($joinable->count(), 2 + ($i % 2));

            for ($n = 0; $n < $take; $n++) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $joinable[($i + $n) % $joinable->count()]->id,
                ]);
            }
        }
    }

    /**
     * Assignments that land across all four states a student can be in.
     *
     * Ongoing and Not submitted come from the due date; Submitted and Graded
     * come from whether a submission exists and whether it carries a score.
     * Seeding only future assignments would leave three of the four states
     * unreachable and the status sort with nothing to sort.
     *
     * @param  \Illuminate\Support\Collection<int, Course>  $modules
     * @param  \Illuminate\Support\Collection<int, User>  $students
     */
    private function coursework(\Illuminate\Support\Collection $modules, \Illuminate\Support\Collection $students): void
    {
        foreach ($modules as $m => $module) {
            $roster = $module->students()->get();

            if ($roster->isEmpty()) {
                continue;
            }

            $specs = [
                ['Portfolio Review', now()->addDays(12 + $m), 'open'],
                ['Written Report', now()->addDays(3), 'open'],
                ['Problem Set 2', now()->subDays(6), 'handed-in'],
                ['Problem Set 1', now()->subDays(24), 'marked'],
            ];

            foreach ($specs as $s => [$title, $due, $state]) {
                $assignment = Assignment::firstOrCreate(
                    ['course_id' => $module->id, 'title' => $title],
                    [
                        'description' => 'Set for '.$module->code.'. See the module materials for the brief.',
                        'due_date' => $due,
                        'week' => $s + 1,
                        'total_marks' => 100,
                    ]
                );

                if ($state === 'open') {
                    continue;
                }

                foreach ($roster as $r => $student) {
                    // Not everyone hands in. The ones who did not, on a past
                    // assignment, are what "Not submitted" looks like.
                    if (($r + $s) % 4 === 0) {
                        continue;
                    }

                    Submission::firstOrCreate(
                        ['assignment_id' => $assignment->id, 'user_id' => $student->id],
                        [
                            'submitted_at' => $due->copy()->subDay(),
                            // max_score alongside score: Submission::letterGrade()
                            // is what tells a graded piece from a handed-in one,
                            // and it needs both to work out a percentage.
                            'score' => $state === 'marked' ? 58 + (($r * 7 + $s * 3) % 38) : null,
                            'max_score' => $state === 'marked' ? 100 : null,
                            'feedback' => $state === 'marked'
                                ? 'Solid work overall. Watch the structure of your argument in section two.'
                                : null,
                        ]
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, User>  $admins
     */
    private function announcements(array $admins): void
    {
        $notices = [
            [$admins['central'], null, null, 'Semester dates confirmed', 'Teaching runs to 19 June. Assessment weeks follow immediately after; module leads will confirm exact dates.'],
            [$admins['system'], null, 'staff', 'Reporting downtime on Sunday', 'The reporting service is unavailable 02:00–05:00 for maintenance. Teaching and submissions are unaffected.'],
            [$admins['eng'], 'ENG', null, 'Workshop induction is mandatory', 'No student may use the workshop before completing induction. Sessions run daily at 09:00 this week.'],
            [$admins['com'], 'COM', 'student', 'Lab accounts are ready', 'Your lab account uses the same sign-in as NOVA. Speak to your module lead if yours does not work.'],
        ];

        foreach ($notices as [$author, $department, $role, $title, $body]) {
            Announcement::firstOrCreate(
                ['title' => $title],
                [
                    'course_id' => null,
                    'department' => $department,
                    'audience_role' => $role,
                    'posted_by' => $author->id,
                    'body' => $body,
                ]
            );
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function account(string $name, string $email, string $role, ?string $department, string $gender, array $extra = []): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            array_merge([
                'name' => $name,
                'password' => Hash::make(self::PASSWORD),
                'role' => $role,
                'department' => $department,
                'gender' => $gender,
                'email_verified_at' => now(),
            ], $extra)
        );
    }

    /** "Aqilah Mansur" becomes aqilah.mansur@institution.edu. */
    private function email(string $name): string
    {
        return Str::slug($name, '.').'@'.config('tenant.email_domain');
    }
}
