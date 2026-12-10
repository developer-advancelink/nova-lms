<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\CaseFile;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Message;
use App\Models\PsychologicalProfile;
use App\Models\RehabilitationPlan;
use App\Models\Schedule;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Support\GradeScale;
use App\Support\Profiling\Needs;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * A term already in progress.
 *
 * The seeded database was enough to prove the app worked and too thin to
 * show it: six assignments, three announcements, two lecturers between ten
 * modules, and most screens empty. This fills it the way a real term fills
 * it, so every feature has something to show.
 *
 * Deterministic on purpose. No randomness anywhere, so the same walkthrough
 * works twice and nothing surprises anyone mid-sentence. Dates are relative
 * to the day it is run, so "due today" is genuinely today whenever you
 * demonstrate it.
 *
 * Re-runnable: it clears the teaching content it owns and rebuilds, while
 * people and modules are matched on email and code so logins stay put.
 *
 *     php artisan db:seed --class=ShowcaseSeeder
 */
class ShowcaseSeeder extends Seeder
{
    /** Everyone's password, including the admins. */
    private const PASSWORD = 'password';

    private const DOMAIN = 'nova.edu';

    /**
     * Where this deployment's accounts used to live.
     *
     * An account is matched on its local part across these as well as the
     * current domain, so moving the institution to a new one carries the
     * people already there across instead of creating a second Dr. Rashid
     * beside the first. Costs one query and saves a demo.
     *
     * @var list<string>
     */
    private const LEGACY_DOMAINS = [
        'university.edu',
        'mindef.gov.bn',
        'nova.mindef.gov.bn',
    ];

    /** @var array<string, User> keyed by email local part */
    private array $people = [];

    /** @var array<string, Course> keyed by slot (A1-A3, B1-B5) */
    private array $modules = [];

    /** The two department codes this institution runs, from its profile. */
    private string $deptA;

    private string $deptB;

    /**
     * How much coursework each slot carries, and what state it is in.
     *
     * The shape is the walkthrough and does not change between clients: the
     * module it opens carries the four states side by side, the rest carry
     * one apiece. Only the titles differ, and those come from the profile.
     *
     * @var array<string, list<array{0: string, 1: int, 2: int, 3: string}>>
     */
    private const COURSEWORK_SHAPE = [
        'A1' => [['Week 1', 50, 6, 'open'], ['Week 2', 30, 0, 'due-today'], ['Week 3', 40, -3, 'awaiting-marks'], ['Week 4', 100, -12, 'marked']],
        'A2' => [['Week 3', 80, -4, 'mixed']],
        'A3' => [['Week 4', 20, 3, 'open']],
        'B1' => [['Week 3', 100, -9, 'marked']],
        'B2' => [['Week 2', 60, -2, 'awaiting-marks']],
        'B3' => [['Week 3', 80, 5, 'open']],
        'B4' => [['Week 2', 40, -7, 'mixed']],
        'B5' => [['Week 3', 100, 12, 'open']],
    ];

    public function run(): void
    {
        $departments = config('tenant.departments');
        $this->deptA = $departments[0]['code'];
        $this->deptB = $departments[1]['code'];

        $this->clearTeachingContent();

        $this->people();
        $this->counsellor();
        $this->modules();
        $this->enrolments();
        $this->timetable();
        $this->materials();
        $this->coursework();
        $this->announcements();
        $this->chats();
        $this->caseFiles();
        $this->profiles();
        $this->plans();

        $this->summarise();
    }

    /** The department admin's handle, derived so it is never another client's. */
    private function adminA(): string
    {
        return strtolower($this->deptA).'.admin';
    }

    private function adminB(): string
    {
        return strtolower($this->deptB).'.admin';
    }

    /** Which department a slot belongs to: A1-A3 the first, B1-B5 the second. */
    private function departmentFor(string $slot): string
    {
        return str_starts_with($slot, 'A') ? $this->deptA : $this->deptB;
    }

    /** @return list<string> the slots taught by one department, in order. */
    private function slotsFor(string $department): array
    {
        return array_values(array_filter(
            array_keys(config('tenant.modules')),
            fn (string $slot) => $this->departmentFor($slot) === $department,
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | A clean slate for everything this seeder owns
    |--------------------------------------------------------------------------
    | Accounts and modules survive, so the logins written on a card the night
    | before still work. Everything taught, handed in, said or scheduled is
    | rebuilt, because half-replaced content is how a demo ends up showing two
    | terms at once.
    */
    private function clearTeachingContent(): void
    {
        foreach (SubmissionFile::all() as $file) {
            $file->deleteWithFile();
        }

        foreach (CourseMaterial::all() as $material) {
            if ($material->file_url) {
                Storage::disk('public')->delete($material->file_url);
            }
        }

        foreach (Message::whereNotNull('attachment_path')->get() as $message) {
            Storage::disk('public')->delete($message->attachment_path);
        }

        Submission::query()->delete();
        Assignment::query()->delete();
        CourseMaterial::query()->delete();
        Announcement::query()->delete();
        Schedule::query()->delete();
        Message::query()->delete();
        DB::table('conversation_user')->delete();
        Conversation::query()->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | People
    |--------------------------------------------------------------------------
    | Matched on the email local part, so running this twice does not create
    | a second Dr. Rashid. Everyone sits on the institution's own domain, the
    | one the sign-in screen offers: accounts reading @university.edu made the
    | whole thing look like a template.
    */
    private function people(): void
    {
        $roster = [
            // handle, name, role, department, gender, admin scope
            ['admin',            'NOVA Administrator',   'admin',    null,  'male',   'system'],
            ['oversight',        'Pengiran Haji Osman',  'admin',    null,  'male',   'all'],
            [$this->adminA(),        'Hajah Mariam',         'admin',    $this->deptA, 'female', 'department'],
            [$this->adminB(),         'Awang Zulkifli',       'admin',    $this->deptB,  'male',   'department'],

            // The counsellor. A lecturer by role, so every `=== 'lecturer'`
            // in the layouts and middleware still holds, with the caseload
            // reach switched on afterwards.
            ['counsellor',       'Puan Hajah Noraini',   'lecturer', $this->deptB, 'female', null],

            ['rashid',           'Dr. Rashid',           'lecturer', $this->deptA, 'male',   null],
            ['mohd.sufian',      'Awang Mohd Sufian',    'lecturer', $this->deptA, 'male',   null],
            ['noorain.abdullah', 'Dayang Noorain Abdullah', 'lecturer', $this->deptA, 'female', null],
            ['hanafi',           'Dr. Hanafi',           'lecturer', $this->deptB,  'male',   null],
            ['shahrin.latif',    'Shahrin Latif',        'lecturer', $this->deptB,  'male',   null],
            ['rohaya.tengah',    'Dayang Rohaya Tengah', 'lecturer', $this->deptB,  'female', null],

            ['amin',             'Amin Haziq',           'student',  $this->deptA, 'male',   null],
            ['zuhairah',         'Ampuan Zuhairah',      'student',  $this->deptA, 'female', null],
            ['siti',             'Siti Khadijah',        'student',  $this->deptA, 'female', null],
            ['hakim.danial',     'Hakim Danial',         'student',  $this->deptA, 'male',   null],
            ['nurul.izzati',     'Nurul Izzati',         'student',  $this->deptA, 'female', null],
            ['faiz.rahman',      'Faiz Rahman',          'student',  $this->deptA, 'male',   null],
            ['dayang.suriani',   'Dayang Suriani',       'student',  $this->deptA, 'female', null],
            ['iskandar.zulkarnain', 'Iskandar Zulkarnain', 'student', $this->deptA, 'male',  null],
            ['khairul.anwar',    'Khairul Anwar',        'student',  $this->deptA, 'male',   null],
            ['masayu.hartini',   'Masayu Hartini',       'student',  $this->deptA, 'female', null],

            ['nadia',            'Nadia Syafiqah',       'student',  $this->deptB,  'female', null],
            ['ali',              'Ali Ahmad',            'student',  $this->deptB,  'male',   null],
            ['shafiq',           'Shafiq Amzar',         'student',  $this->deptB,  'male',   null],
            ['shah',             'Shah Alam',            'student',  $this->deptB,  'male',   null],
            ['aisyah',           'Aisyah Yahya',         'student',  $this->deptB,  'female', null],
            ['haziq.firdaus',    'Haziq Firdaus',        'student',  $this->deptB,  'male',   null],
            ['syafiqah.liyana',  'Syafiqah Liyana',      'student',  $this->deptB,  'female', null],
            ['zainal.abidin',    'Zainal Abidin',        'student',  $this->deptB,  'male',   null],
            ['norhayati.salleh', 'Norhayati Salleh',     'student',  $this->deptB,  'female', null],
            ['mohd.taufik',      'Mohd Taufik',          'student',  $this->deptB,  'male',   null],
        ];

        // An account in a department this institution does not run cannot
        // see anything: department isolation hides every module, every
        // notice and every roster from them. Such a row is broken rather
        // than merely stale, and it only exists because the departments
        // changed under it -- the Ministry's SPT admin left behind in the
        // prison's database when the trades moved. Removed, so the admin
        // list is this institution's own staff and nobody else's.
        //
        // Narrow on purpose: accounts with no department at all are system
        // administrators and are never touched.
        User::whereNotNull('department')
            ->whereNotIn('department', array_column(config('tenant.departments'), 'code'))
            ->delete();

        foreach ($roster as [$handle, $name, $role, $department, $gender, $scope]) {
            // One domain for everybody. Admins used to sit on a nova.
            // subdomain of it, which only ever told a room that the product
            // and the institution were two different things.
            $email = $handle.'@'.self::DOMAIN;

            $existing = User::where('email', $email)
                ->orWhere(function ($query) use ($handle) {
                    foreach (self::LEGACY_DOMAINS as $domain) {
                        $query->orWhere('email', $handle.'@'.$domain);
                    }
                })
                ->first();

            $attributes = [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'department' => $department,
                'gender' => $gender,
            ];

            if ($this->hasColumn('users', 'admin_scope')) {
                $attributes['admin_scope'] = $scope;
            }

            if ($existing) {
                $existing->forceFill($attributes)->save();
                $this->people[$handle] = $existing;

                continue;
            }

            $this->people[$handle] = User::create($attributes + [
                'password' => Hash::make(self::PASSWORD),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Modules
    |--------------------------------------------------------------------------
    | SPT's three are all Dr. Rashid's, so the lecturer half of the
    | walkthrough can be done from one login: three modules, three rosters and
    | three gradebooks, without signing out between them. PE is spread across
    | its three lecturers, which is what keeps the admin screens looking like
    | an institution rather than a department of one.
    */
    private function modules(): void
    {
        // A module that has left this institution's catalogue has to go with
        // it. Without this, switching a tenant's catalogue leaves the old
        // subjects sitting in the course list beside the new ones -- the
        // bureau's enforcement modules next to a padi field -- because
        // updateOrCreate matches on code and never notices an absence.
        Course::whereNotIn('code', collect(config('tenant.modules'))->pluck('code'))->delete();

        foreach (config('tenant.modules') as $slot => $module) {
            $this->modules[$slot] = Course::updateOrCreate(
                ['code' => $module['code']],
                [
                    'name' => $module['name'],
                    'description' => $module['description'],
                    'department' => $this->departmentFor($slot),
                    'lecturer_id' => $this->people[$module['lecturer']]->id,
                    'start_date' => now()->startOfMonth()->subMonths(2),
                    'end_date' => now()->startOfMonth()->addMonths(4),
                ],
            );
        }
    }

    /**
     * Every student on three or four modules, with a couple of favourites
     * starred so the Courses screen has something at the top of it.
     */
    private function enrolments(): void
    {
        Enrollment::query()->delete();

        $byDepartment = [
            $this->deptA => $this->slotsFor($this->deptA),
            $this->deptB => $this->slotsFor($this->deptB),
        ];

        $students = collect($this->people)->filter(fn ($u) => $u->role === 'student')->values();

        foreach ($students as $i => $student) {
            $codes = $byDepartment[$student->department];

            // A rolling window, so cohorts overlap without every module
            // holding the identical list of names.
            $take = [
                $codes[0],
                $codes[($i + 1) % count($codes)],
                $codes[($i + 3) % count($codes)],
            ];

            foreach (array_unique($take) as $position => $code) {
                Enrollment::create([
                    'user_id' => $student->id,
                    'course_id' => $this->modules[$code]->id,
                    'starred' => $position === 0 && $i % 3 === 0,
                ]);
            }
        }

        // The account most likely to be demonstrated, with a tidy set.
        $amin = $this->people['amin'];
        Enrollment::where('user_id', $amin->id)->delete();
        foreach (['A1' => true, 'A3' => true, 'A2' => false] as $code => $starred) {
            Enrollment::create([
                'user_id' => $amin->id,
                'course_id' => $this->modules[$code]->id,
                'starred' => $starred,
            ]);
        }
    }

    /**
     * A weekly timetable, so the calendar is not an empty grid.
     */
    private function timetable(): void
    {
        $pattern = [];
        foreach (config('tenant.modules') as $slot => $module) {
            $pattern[$slot] = $module['sessions'];
        }

        foreach ($pattern as $code => $slots) {
            foreach ($slots as [$day, $time, $title]) {
                Schedule::create([
                    'course_id' => $this->modules[$code]->id,
                    'title' => $title,
                    'day' => $day,
                    'time' => $time,
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Materials
    |--------------------------------------------------------------------------
    | Weeks 1 to 4, and a type NOVA does not ship on two of them, so the
    | module outline shows that a lecturer can name their own.
    */
    private function materials(): void
    {
        $plan = [];
        foreach (config('tenant.modules') as $slot => $module) {
            $plan[$slot] = $module['materials'];
        }

        foreach ($plan as $code => $items) {
            foreach ($items as [$week, $title, $type]) {
                $module = $this->modules[$code];

                CourseMaterial::create([
                    'course_id' => $module->id,
                    'title' => $title,
                    'type' => $type,
                    'week' => $week,
                    'file_url' => $this->storePdf(
                        'materials',
                        $title,
                        [
                            $module->code.' — '.$module->name,
                            $week,
                            '',
                            config('tenant.name'),
                            'NOVA — Networked Online Virtual Academy',
                        ],
                    ),
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Assignments, and the work handed in against them
    |--------------------------------------------------------------------------
    | Between them these cover every state the app can draw: still open, due
    | today, closed with nothing handed in, handed in and waiting, marked
    | with feedback, handed in late, and a submission of more than one file.
    |
    | Every state once, and once is enough. A second module repeating a state
    | the walkthrough has already shown adds a row to the student's calendar
    | and their to-do queue without adding anything to say about the product,
    | and a demonstration is judged on what it makes clear, not on how full it
    | looks. So the module the walkthrough opens carries the four states it
    | walks through, and the other two carry one apiece.
    */
    private function coursework(): void
    {
        $plan = [];
        foreach (config('tenant.modules') as $slot => $module) {
            foreach ($module['coursework'] as $i => $title) {
                [$week, $marks, $dueOffset, $pattern] = self::COURSEWORK_SHAPE[$slot][$i];
                $plan[] = [$slot, $title, $week, $marks, $dueOffset, $pattern];
            }
        }

        foreach ($plan as $position => [$code, $title, $week, $marks, $dueOffset, $pattern]) {
            $module = $this->modules[$code];

            $due = $dueOffset === 0
                ? now()->setTime(23, 59)
                : now()->addDays($dueOffset)->setTime(23, 59);

            $assignment = Assignment::create([
                'course_id' => $module->id,
                'title' => $title,
                'description' => $this->brief($module, $title),
                'week' => $week,
                'total_marks' => $marks,
                'due_date' => $due,
            ]);

            if ($pattern === 'open' || $pattern === 'due-today') {
                continue;
            }

            $this->handIn($assignment, $module, $pattern, $position);
        }
    }

    /**
     * Work against one assignment, following a fixed pattern so the same
     * students are ahead and behind every time this runs.
     */
    private function handIn(Assignment $assignment, Course $module, string $pattern, int $position = 0): void
    {
        $students = $module->students()->orderBy('users.id')->get();

        foreach ($students as $index => $student) {
            // 'mixed' leaves every fourth student with nothing handed in, so
            // the lecturer's queue and the "not submitted" badge both have
            // something to show.
            $missing = $pattern === 'mixed' && $index % 4 === 2;

            if ($missing) {
                continue;
            }

            $late = $index % 5 === 3 && $assignment->due_date->isPast();

            $submittedAt = $late
                ? $assignment->due_date->copy()->addDays(2)->addHours(5)
                : $assignment->due_date->copy()->subDays(1)->subHours($index + 1);

            // Nothing is handed in after the moment this runs.
            if ($submittedAt->isFuture()) {
                $submittedAt = now()->subHours($index + 1);
            }

            $submission = Submission::create([
                'assignment_id' => $assignment->id,
                'user_id' => $student->id,
                'submitted_at' => $submittedAt,
            ]);

            $submission->files()->create($this->submissionFile(
                $assignment->title.' — '.$student->name,
                [
                    $module->code.' — '.$module->name,
                    $assignment->title,
                    'Submitted by '.$student->name,
                    'Handed in '.$submittedAt->format('d M Y, g:i A'),
                ],
            ));

            // One student hands in two files, so the list and its Remove
            // control have something to sit against.
            if ($index === 0 && $pattern !== 'marked') {
                $submission->files()->create($this->submissionFile(
                    'Appendix — Test Results — '.$student->name,
                    [
                        $module->code.' — '.$module->name,
                        'Appendix to '.$assignment->title,
                        'Submitted by '.$student->name,
                    ],
                ));
            }

            if ($pattern === 'awaiting-marks') {
                continue;
            }

            // A spread of marks, so the letter grades and the cohort average
            // are worth looking at.
            $share = [0.92, 0.78, 0.65, 0.84, 0.55, 0.71, 0.88, 0.46][$index % 8];
            $score = round($assignment->total_marks * $share, 1);

            $submission->update([
                'score' => $score,
                'max_score' => $assignment->total_marks,
                // The letter as well as the number, which is what
                // GradeController writes when a lecturer marks for real. The
                // lecturer dashboard asks for work still to grade with
                // whereNull('grade'), so a seeded submission carrying a score
                // and no letter is finished work that keeps presenting itself
                // as a job to do.
                'grade' => GradeScale::letterFor(
                    round(($score / max(1, (int) $assignment->total_marks)) * 100, 1)
                ),
                'feedback' => $this->feedback($share, $late, $position + $index),
            ]);
        }
    }

    private function brief(Course $module, string $title): string
    {
        return implode("\n\n", [
            'Submit your work through NOVA as a single PDF unless told otherwise. '
                .'Attach any supporting photographs or test results as a second file.',
            'This assessment covers the material delivered in '.$module->code.' up to this point. '
                .'Read the marking criteria in the module handbook before you begin.',
            'Late submissions are accepted and will be recorded as late. '
                .'Speak to your lecturer before the deadline if you cannot meet it.',
        ]);
    }

    /**
     * Two ways of saying each thing, picked by where the submission sits.
     *
     * One sentence per band meant a student with two marked pieces read the
     * same paragraph twice, side by side, in the panel on their dashboard —
     * which is how a demonstration tells a room that nobody wrote any of it.
     */
    private function feedback(float $share, bool $late, int $variant = 0): string
    {
        $band = match (true) {
            $share >= 0.85 => [
                'Thorough and well presented. Your reasoning is easy to follow and the evidence supports it.',
                'Very good. You answered the question that was asked, and you left the working there to be checked.',
            ],
            $share >= 0.70 => [
                'Solid work. Watch the structure of your argument in the middle section, and label your diagrams.',
                'A good attempt. Tighten the conclusion, and give the measurements you worked from rather than the result alone.',
            ],
            $share >= 0.55 => [
                'Passable, but thin in places. Go back over the week 2 material and resubmit the calculations if you want them reviewed.',
                'This gets there, but only just. The method is right and the detail is missing — come and talk it through with me.',
            ],
            default => [
                'This falls short of the standard. Come and see me — I would rather work through it with you than mark it again as it is.',
                'Not yet at the standard. Start again from the brief, and work alongside the example on the module page.',
            ],
        };

        $body = $band[$variant % count($band)];

        return $late
            ? $body."\n\nNote: this arrived after the deadline."
            : $body;
    }

    /*
    |--------------------------------------------------------------------------
    | Announcements
    |--------------------------------------------------------------------------
    | Department-wide, department narrowed to a role, and a lecturer's note on
    | a module.
    |
    | The app also posts system-wide, and nothing here does. The walkthrough
    | stays on the student and the lecturer, and a notice signed "NOVA
    | Administrator" on the first screen of the demonstration announces a tier
    | of the product that nobody is going to open — which invites the question
    | before there is an answer prepared for it. The department notices stay:
    | a card carries a name and a time, not a role, so Hajah Mariam reads as
    | the department office.
    */
    private function announcements(): void
    {
        $resolve = [
            'A' => [$this->adminA(), $this->deptA],
            'B' => [$this->adminB(), $this->deptB],
        ];

        $notices = [];
        foreach (config('tenant.announcements') as [$by, $department, $slot, $role, $title, $body, $daysAgo]) {
            if (isset($resolve[$by])) {
                [$by, $department] = $resolve[$by];
            }

            $notices[] = [$by, $department, $slot, $role, $title, $body, $daysAgo];
        }

        foreach ($notices as [$by, $department, $code, $role, $title, $body, $daysAgo]) {
            Announcement::create([
                'posted_by' => $this->people[$by]->id,
                'department' => $department,
                'course_id' => $code ? $this->modules[$code]->id : null,
                'audience_role' => $role,
                'title' => $title,
                'body' => $body,
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Chats
    |--------------------------------------------------------------------------
    | Direct and group, one with a file on it, one archived and one pinned,
    | and the last word left with somebody else so the demonstrated account
    | has something waiting.
    */
    private function chats(): void
    {
        $this->conversation(
            name: null,
            members: ['amin', 'rashid'],
            createdBy: 'amin',
            messages: [
                ['amin', 'Sir, is the portfolio review a single document or can I attach the field photographs separately?', 28],
                ['rashid', 'A single PDF for the write-up, and attach the photographs as a second file. NOVA takes both.', 26],
                ['amin', 'Understood, thank you.', 25],
                ['rashid', 'One more thing — label each photograph with the week it was taken. It makes marking much faster.', 2],
            ],
        );

        $this->conversation(
            name: null,
            members: ['amin', 'siti'],
            createdBy: 'siti',
            messages: [
                ['siti', 'Did you get the irrigation tutorial finished?', 50],
                ['amin', 'Most of it. Question 4 is still beating me.', 48],
                ['siti', 'Same. Shall we go through it before Thursday?', 47],
            ],
        );

        $this->conversation(
            name: 'AGR101 Field Study Group',
            members: ['amin', 'siti', 'hakim.danial', 'nurul.izzati', 'rashid'],
            createdBy: 'rashid',
            course: 'A1',
            messages: [
                ['rashid', 'Group thread for the field study report. Post your draft sections here as you finish them.', 72],
                ['nurul.izzati', 'I have the plot layout drawing done. Attaching it now.', 30, 'Plot Layout Drawing'],
                ['hakim.danial', 'That looks right to me. I will take the yield calculation section.', 28],
                ['siti', 'I can write the introduction tonight.', 20],
            ],
        );

        $this->conversation(
            name: 'SPT Teaching Staff',
            members: ['rashid', 'mohd.sufian', 'noorain.abdullah', $this->adminA()],
            createdBy: $this->adminA(),
            messages: [
                [$this->adminA(), 'Reminder that marks are due Friday. Shout if a module is going to be late.', 40],
                ['rashid', 'Padi and woodwork are marked. Metalwork will be in by Thursday.', 36],
                ['noorain.abdullah', 'Bay 2 is back in service — the extraction was repaired over the weekend.', 30],
            ],
            pinnedFor: 'rashid',
        );

        $this->conversation(
            name: null,
            members: ['amin', 'mohd.sufian'],
            createdBy: 'mohd.sufian',
            messages: [
                ['mohd.sufian', 'Your logbook from last term has been signed off. Nothing further needed.', 400],
                ['amin', 'Thank you sir.', 398],
            ],
            archivedFor: 'amin',
        );
    }

    /**
     * @param  list<string>                  $members     handles
     * @param  list<array{0:string,1:string,2:int,3?:string}>  $messages  handle, body, hours ago, optional attachment title
     */
    private function conversation(
        ?string $name,
        array $members,
        string $createdBy,
        array $messages,
        ?string $course = null,
        ?string $pinnedFor = null,
        ?string $archivedFor = null,
    ): void {
        $conversation = Conversation::create([
            'name' => $name,
            'is_group' => $name !== null,
            'course_id' => $course ? $this->modules[$course]->id : null,
            'created_by' => $this->people[$createdBy]->id,
        ]);

        $last = null;

        foreach ($messages as $message) {
            [$handle, $body, $hoursAgo] = $message;
            $attachmentTitle = $message[3] ?? null;

            $at = now()->subHours($hoursAgo);
            $last = $at;

            $row = [
                'conversation_id' => $conversation->id,
                'sender_id' => $this->people[$handle]->id,
                'body' => $body,
                'created_at' => $at,
                'updated_at' => $at,
            ];

            if ($attachmentTitle) {
                $row['attachment_path'] = $this->storePdf('chat', $attachmentTitle, [
                    'Shared in NOVA chat',
                    $attachmentTitle,
                ]);
                $row['attachment_name'] = $attachmentTitle.'.pdf';
            }

            Message::create($row);
        }

        $conversation->update(['last_message_at' => $last]);

        foreach ($members as $handle) {
            DB::table('conversation_user')->insert([
                'conversation_id' => $conversation->id,
                'user_id' => $this->people[$handle]->id,
                // Everyone has read it except the account most likely to be
                // demonstrated, so the chat list shows an unread marker.
                'last_read_at' => $handle === 'amin' ? now()->subHours(24) : now(),
                'pinned_at' => $handle === $pinnedFor ? now()->subDay() : null,
                'archived_at' => $handle === $archivedFor ? now()->subMonth() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Files
    |--------------------------------------------------------------------------
    | Real PDFs, not placeholder bytes. Somebody will click Download during
    | the pitch, and a file that will not open is worse than no file at all.
    */

    /** @return array{file_url: string, original_name: string, size: int} */
    private function submissionFile(string $title, array $lines): array
    {
        $path = $this->storePdf('submissions', $title, $lines);

        return [
            'file_url' => $path,
            'original_name' => $title.'.pdf',
            'size' => Storage::disk('public')->size($path),
        ];
    }

    private function storePdf(string $folder, string $title, array $lines): string
    {
        $path = $folder.'/'.bin2hex(random_bytes(20)).'.pdf';

        Storage::disk('public')->put($path, $this->pdf($title, $lines));

        return $path;
    }

    /**
     * A one-page PDF, built by hand because the project carries no PDF
     * library and does not need one for this.
     */
    private function pdf(string $title, array $lines): string
    {
        $content = "BT\n/F1 16 Tf\n72 780 Td\n(".$this->escape($title).") Tj\nET\n";

        $y = 744;
        foreach ($lines as $line) {
            if ($line !== '') {
                $content .= "BT\n/F1 11 Tf\n72 {$y} Td\n(".$this->escape($line).") Tj\nET\n";
            }
            $y -= 18;
        }

        $objects = [
            '<</Type/Catalog/Pages 2 0 R>>',
            '<</Type/Pages/Kids[3 0 R]/Count 1>>',
            '<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]'
                .'/Resources<</Font<</F1 5 0 R>>>>/Contents 4 0 R>>',
            '<</Length '.strlen($content).">>\nstream\n".$content.'endstream',
            '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $startxref = strlen($pdf);
        $size = count($objects) + 1;

        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<</Size {$size}/Root 1 0 R>>\nstartxref\n{$startxref}\n%%EOF\n";

        return $pdf;
    }

    private function escape(string $text): string
    {
        // The page font is declared WinAnsi, so the bytes have to be
        // too. An em dash is three bytes in UTF-8 and would otherwise
        // draw as three wrong glyphs rather than one dash.
        $text = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function hasColumn(string $table, string $column): bool
    {
        return \Illuminate\Support\Facades\Schema::hasColumn($table, $column);
    }

    /**
     * Who on this roster works the whole caseload.
     *
     * Switched on here rather than written into the roster array, because
     * the column does not exist in a build that never ran the profiling
     * migration, and the roster is shared by all of them.
     */
    private function counsellor(): void
    {
        if (! config('tenant.features.profiling', false) || ! $this->hasColumn('users', 'is_counsellor')) {
            return;
        }

        User::query()->update(['is_counsellor' => false]);

        if (! isset($this->people['counsellor'])) {
            return;
        }

        // Updated by key rather than through the model in hand. That model
        // was loaded before the mass update above, so it still believes
        // whatever the column said then -- and where that was already true,
        // setting it to true leaves nothing dirty and save() writes no row
        // at all. The flag then silently stays false on every reseed after
        // the first, which is a long way to go to find a missing button.
        User::whereKey($this->people['counsellor']->id)->update(['is_counsellor' => true]);

        $this->people['counsellor']->refresh();
    }

    /**
     * The records the profiles are read against.
     *
     * Per institution, because the offences are the one thing that cannot
     * be shared between them: the prison sees acquisitive crime and the
     * bureau sees drug offences, and a screen showing one client the
     * other's caseload is the single most obvious way to lose a pitch.
     */
    private function caseFiles(): void
    {
        if (! config('tenant.features.profiling', false)) {
            return;
        }

        CaseFile::query()->delete();

        foreach (config('tenant.case_files', []) as $handle => $file) {
            if (! isset($this->people[$handle])) {
                continue;
            }

            CaseFile::create(['user_id' => $this->people[$handle]->id] + $file);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Psychological profiles
    |--------------------------------------------------------------------------
    | Only where the institution runs profiling. Four states, because the
    | screens that read them have four things to say: a full profile with
    | good confidence, one whose answering checks say to rely on the
    | interview instead, one that was started and left, and one that was
    | offered and declined. Everybody else has none, which is its own state
    | and the most common one.
    */
    private function profiles(): void
    {
        if (! config('tenant.features.profiling', false)) {
            return;
        }

        PsychologicalProfile::query()->delete();

        // statement => answer. 1 is 'strongly disagree', 5 'strongly agree'.
        $steady = [1 => 4, 2 => 4, 3 => 2, 4 => 2, 5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2,
            10 => 4, 11 => 2, 12 => 4, 13 => 4, 14 => 5, 15 => 1, 16 => 5];

        // Peer pull and mood both in 'Work on', which is what puts the
        // wellbeing callout on the counsellor's screen.
        $struggling = [1 => 2, 2 => 2, 3 => 4, 4 => 4, 5 => 3, 6 => 2, 7 => 2, 8 => 4, 9 => 5,
            10 => 2, 11 => 5, 12 => 2, 13 => 5, 14 => 4, 15 => 2, 16 => 4];

        // Q1 and Q3 agree when they should disagree, and Q7 is endorsed:
        // two separate reasons for low confidence on one profile.
        $guarded = [1 => 5, 2 => 5, 3 => 5, 4 => 1, 5 => 5, 6 => 5, 7 => 5, 8 => 1, 9 => 1,
            10 => 5, 11 => 1, 12 => 5, 13 => 3, 14 => 5, 15 => 1, 16 => 3];

        // Ampuan Zuhairah is deliberately absent from this list. She is the
        // account a walkthrough signs in as, and a demonstration that opens
        // on somebody who has already answered can only ever show the
        // result -- never the invitation, the five parts, or the fact that
        // "Not now" is a real button. She starts with nothing, so the whole
        // flow can be walked in front of a room.
        $complete = [
            'amin' => [$struggling, 410],
            'siti' => [$guarded, 95],
            'hakim.danial' => [$steady, 520],
            'nurul.izzati' => [$steady, 300],
            'masayu.hartini' => [$struggling, 365],
        ];

        foreach ($complete as $handle => [$answers, $seconds]) {
            if (! isset($this->people[$handle])) {
                continue;
            }

            PsychologicalProfile::create([
                'user_id' => $this->people[$handle]->id,
                'answers' => $answers,
                'round' => 1,
                'started_at' => now()->subMonths(6),
                'completed_at' => now()->subMonths(6),
                'seconds_taken' => $seconds,
            ]);
        }

        // Two of them have been round twice, so the comparison screens have
        // something to compare. Amin's second sitting is the story the
        // instrument exists to tell: the mood screen has cleared and the
        // peer pull has eased, six months on.
        $improved = [1 => 4, 2 => 4, 3 => 2, 4 => 2, 5 => 5, 6 => 4, 7 => 2, 8 => 2, 9 => 2,
            10 => 5, 11 => 1, 12 => 4, 13 => 4, 14 => 5, 15 => 1, 16 => 5];

        foreach (['amin' => $improved, 'siti' => $steady] as $handle => $answers) {
            if (! isset($this->people[$handle])) {
                continue;
            }

            PsychologicalProfile::create([
                'user_id' => $this->people[$handle]->id,
                'round' => 2,
                'answers' => $answers,
                'started_at' => now()->subDays(2),
                'completed_at' => now()->subDays(2),
                'seconds_taken' => 395,
            ]);
        }

        // Started and left after the first two parts.
        if (isset($this->people['faiz.rahman'])) {
            PsychologicalProfile::create([
                'user_id' => $this->people['faiz.rahman']->id,
                'answers' => array_slice($steady, 0, 9, true),
                'started_at' => now()->subDays(2),
                'seconds_taken' => 180,
            ]);
        }

        // Asked, and said no. Recorded, because the alternative is a record
        // in which the only way to look willing is to answer.
        if (isset($this->people['dayang.suriani'])) {
            PsychologicalProfile::create([
                'user_id' => $this->people['dayang.suriani']->id,
                'deferred_at' => now()->subDays(5),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Rehabilitation plans
    |--------------------------------------------------------------------------
    | Three states, because the caseload screens have three things to show:
    | a plan approved and running, one drafted and waiting for a signature,
    | and a finished profile with no plan against it yet. The counsellor's
    | dashboard is a queue, so the queue needs something in it.
    */
    private function plans(): void
    {
        if (! config('tenant.features.profiling', false)) {
            return;
        }

        RehabilitationPlan::query()->delete();

        $counsellor = $this->people['counsellor'] ?? null;

        if ($counsellor === null) {
            return;
        }

        $draw = function (string $handle, bool $approved) use ($counsellor) {
            $student = $this->people[$handle] ?? null;

            if ($student === null) {
                return;
            }

            $profile = $student->psychologicalProfile;
            $needs = Needs::defaults($profile);

            $plan = RehabilitationPlan::create(['user_id' => $student->id]);
            $plan->revise($needs, Needs::programmesFor($needs, $profile), $counsellor);

            if ($approved) {
                $plan->approve($counsellor);
            }
        };

        $draw('hakim.danial', true);
        $draw('nurul.izzati', true);
        $draw('amin', false);
        $draw('masayu.hartini', false);

        // Siti is left without one on purpose: her profile came back low
        // confidence, and the right next step there is an interview rather
        // than a form.
    }

    private function summarise(): void
    {
        $this->command?->info('Showcase data rebuilt:');

        foreach ([
            'accounts' => User::count(),
            'modules' => Course::count(),
            'enrolments' => Enrollment::count(),
            'materials' => CourseMaterial::count(),
            'assignments' => Assignment::count(),
            'submissions' => Submission::count(),
            'submitted files' => SubmissionFile::count(),
            'announcements' => Announcement::count(),
            'conversations' => Conversation::count(),
            'messages' => Message::count(),
            'timetable slots' => Schedule::count(),
        ] as $label => $count) {
            $this->command?->line(sprintf('  %-16s %d', $label, $count));
        }
    }
}
