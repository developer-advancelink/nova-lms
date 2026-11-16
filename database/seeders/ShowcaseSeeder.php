<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Message;
use App\Models\Schedule;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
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

    private const DOMAIN = 'mindef.gov.bn';

    /** @var array<string, User> keyed by email local part */
    private array $people = [];

    /** @var array<string, Course> keyed by code */
    private array $modules = [];

    public function run(): void
    {
        $this->clearTeachingContent();

        $this->people();
        $this->modules();
        $this->enrolments();
        $this->timetable();
        $this->materials();
        $this->coursework();
        $this->announcements();
        $this->chats();

        $this->summarise();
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
    | a second Dr. Rashid. Everyone is moved onto the institution's own
    | domain: the sign-in screen says you@mindef.gov.bn, and accounts reading
    | @university.edu made the whole thing look like a template.
    */
    private function people(): void
    {
        $roster = [
            // handle, name, role, department, gender, admin scope
            ['admin',            'NOVA Administrator',   'admin',    null,  'male',   'system'],
            ['oversight',        'Pengiran Haji Osman',  'admin',    null,  'male',   'all'],
            ['spt.admin',        'Hajah Mariam',         'admin',    'SPT', 'female', 'department'],
            ['pe.admin',         'Awang Zulkifli',       'admin',    'PE',  'male',   'department'],

            ['rashid',           'Dr. Rashid',           'lecturer', 'SPT', 'male',   null],
            ['mohd.sufian',      'Awang Mohd Sufian',    'lecturer', 'SPT', 'male',   null],
            ['noorain.abdullah', 'Dayang Noorain Abdullah', 'lecturer', 'SPT', 'female', null],
            ['hanafi',           'Dr. Hanafi',           'lecturer', 'PE',  'male',   null],
            ['shahrin.latif',    'Shahrin Latif',        'lecturer', 'PE',  'male',   null],
            ['rohaya.tengah',    'Dayang Rohaya Tengah', 'lecturer', 'PE',  'female', null],

            ['amin',             'Amin Haziq',           'student',  'SPT', 'male',   null],
            ['zuhairah',         'Ampuan Zuhairah',      'student',  'SPT', 'female', null],
            ['siti',             'Siti Khadijah',        'student',  'SPT', 'female', null],
            ['hakim.danial',     'Hakim Danial',         'student',  'SPT', 'male',   null],
            ['nurul.izzati',     'Nurul Izzati',         'student',  'SPT', 'female', null],
            ['faiz.rahman',      'Faiz Rahman',          'student',  'SPT', 'male',   null],
            ['dayang.suriani',   'Dayang Suriani',       'student',  'SPT', 'female', null],
            ['iskandar.zulkarnain', 'Iskandar Zulkarnain', 'student', 'SPT', 'male',  null],
            ['khairul.anwar',    'Khairul Anwar',        'student',  'SPT', 'male',   null],
            ['masayu.hartini',   'Masayu Hartini',       'student',  'SPT', 'female', null],

            ['nadia',            'Nadia Syafiqah',       'student',  'PE',  'female', null],
            ['ali',              'Ali Ahmad',            'student',  'PE',  'male',   null],
            ['shafiq',           'Shafiq Amzar',         'student',  'PE',  'male',   null],
            ['shah',             'Shah Alam',            'student',  'PE',  'male',   null],
            ['aisyah',           'Aisyah Yahya',         'student',  'PE',  'female', null],
            ['haziq.firdaus',    'Haziq Firdaus',        'student',  'PE',  'male',   null],
            ['syafiqah.liyana',  'Syafiqah Liyana',      'student',  'PE',  'female', null],
            ['zainal.abidin',    'Zainal Abidin',        'student',  'PE',  'male',   null],
            ['norhayati.salleh', 'Norhayati Salleh',     'student',  'PE',  'female', null],
            ['mohd.taufik',      'Mohd Taufik',          'student',  'PE',  'male',   null],
        ];

        foreach ($roster as [$handle, $name, $role, $department, $gender, $scope]) {
            // Admins keep the nova. subdomain they already had; everyone else
            // sits on the plain institutional domain.
            $email = $role === 'admin'
                ? $handle.'@nova.'.self::DOMAIN
                : $handle.'@'.self::DOMAIN;

            $existing = User::where('email', $email)
                ->orWhere('email', $handle.'@university.edu')
                ->orWhere('email', $handle.'@nova.'.self::DOMAIN)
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
    | Spread across six lecturers rather than two. One person teaching every
    | module in a department is the first thing an audience notices.
    */
    private function modules(): void
    {
        $catalogue = [
            ['CS101',   'Information Systems Support',  'SPT', 'rashid'],
            ['MGMT101', 'Management for Logistics',     'SPT', 'rashid'],
            ['WLD101',  'Welding & Fabrication',        'SPT', 'mohd.sufian'],
            ['WSH101',  'Workshop Safety & Practice',   'SPT', 'mohd.sufian'],
            ['ELE101',  'Electrical Systems',           'SPT', 'noorain.abdullah'],
            ['PE101',   'Doctrine & Evolution Studies', 'PE',  'hanafi'],
            ['PE102',   'Strategic Assessment',         'PE',  'hanafi'],
            ['PE103',   'Operational Planning',         'PE',  'shahrin.latif'],
            ['PE104',   'Leadership & Command',         'PE',  'shahrin.latif'],
            ['PE105',   'Defence Policy Analysis',      'PE',  'rohaya.tengah'],
        ];

        foreach ($catalogue as [$code, $name, $department, $lecturer]) {
            $this->modules[$code] = Course::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'department' => $department,
                    'lecturer_id' => $this->people[$lecturer]->id,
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
            'SPT' => ['CS101', 'MGMT101', 'WLD101', 'WSH101', 'ELE101'],
            'PE' => ['PE101', 'PE102', 'PE103', 'PE104', 'PE105'],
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
        foreach (['CS101' => true, 'WLD101' => true, 'MGMT101' => false, 'ELE101' => false] as $code => $starred) {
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
        $pattern = [
            'CS101' => [['Monday', '09:00', 'Lecture — Block C'], ['Thursday', '14:00', 'Lab — IT Suite']],
            'MGMT101' => [['Tuesday', '11:00', 'Lecture — Block A']],
            'WLD101' => [['Monday', '13:00', 'Workshop — Bay 2'], ['Friday', '08:30', 'Workshop — Bay 2']],
            'WSH101' => [['Wednesday', '08:30', 'Safety Briefing — Bay 1']],
            'ELE101' => [['Tuesday', '14:00', 'Lab — Electrical Shop'], ['Thursday', '09:00', 'Lecture — Block C']],
            'PE101' => [['Monday', '10:00', 'Seminar — Hall 1']],
            'PE102' => [['Wednesday', '10:00', 'Seminar — Hall 2']],
            'PE103' => [['Tuesday', '09:00', 'Planning Exercise — Map Room']],
            'PE104' => [['Thursday', '11:00', 'Seminar — Hall 1']],
            'PE105' => [['Friday', '10:00', 'Seminar — Hall 2']],
        ];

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
        $plan = [
            'CS101' => [
                ['Week 1', 'Course Handbook', 'notes'],
                ['Week 1', 'Introduction to Support Systems', 'slides'],
                ['Week 2', 'Hardware Fault Finding', 'slides'],
                ['Week 2', 'Tutorial Sheet 1', 'tutorial'],
                ['Week 3', 'Network Basics', 'slides'],
                ['Week 3', 'Field Repair Log — Worked Example', 'case study'],
                ['Week 4', 'Tutorial Sheet 2', 'tutorial'],
            ],
            'MGMT101' => [
                ['Week 1', 'Supply Chain Fundamentals', 'slides'],
                ['Week 2', 'Stock Control Exercise', 'tutorial'],
                ['Week 3', 'Depot Study — Tutong', 'case study'],
            ],
            'WLD101' => [
                ['Week 1', 'Arc Welding Safety', 'slides'],
                ['Week 1', 'PPE Checklist', 'workshop brief'],
                ['Week 2', 'Joint Preparation', 'notes'],
                ['Week 3', 'Fillet Weld Practice', 'workshop brief'],
            ],
            'WSH101' => [
                ['Week 1', 'Workshop Rules', 'notes'],
                ['Week 2', 'Machine Guarding', 'slides'],
            ],
            'ELE101' => [
                ['Week 1', 'Circuit Theory Refresher', 'slides'],
                ['Week 2', 'Tutorial — Ohm\'s Law', 'tutorial'],
                ['Week 3', 'Generator Maintenance', 'notes'],
            ],
            'PE101' => [
                ['Week 1', 'Doctrine: An Introduction', 'slides'],
                ['Week 2', 'Reading List — Term 1', 'reading list'],
                ['Week 3', 'Seminar Notes', 'notes'],
            ],
            'PE102' => [
                ['Week 1', 'Assessment Frameworks', 'slides'],
                ['Week 2', 'Regional Posture Review', 'case study'],
            ],
            'PE103' => [
                ['Week 1', 'The Planning Cycle', 'slides'],
                ['Week 2', 'Map Exercise Brief', 'notes'],
            ],
            'PE104' => [
                ['Week 1', 'Command Styles', 'slides'],
                ['Week 2', 'Reading List — Leadership', 'reading list'],
            ],
            'PE105' => [
                ['Week 1', 'Policy Analysis Method', 'slides'],
                ['Week 2', 'White Paper Extracts', 'notes'],
            ],
        ];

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
                            'Ministry of Defence, Brunei Darussalam',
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
    */
    private function coursework(): void
    {
        $plan = [
            // code, title, week, marks, due (days from today), pattern
            ['CS101', 'Portfolio Review', 'Week 1', 50, +6, 'open'],
            ['CS101', 'Responsive Layout Exercise', 'Week 2', 30, 0, 'due-today'],
            ['CS101', 'Database Design Report', 'Week 3', 40, -3, 'awaiting-marks'],
            ['CS101', 'Problem Set 2', 'Week 4', 100, -12, 'marked'],
            ['MGMT101', 'Stock Control Case Study', 'Week 2', 60, -8, 'marked'],
            ['MGMT101', 'Depot Visit Report', 'Week 4', 40, +10, 'open'],
            ['WLD101', 'Fillet Weld Assessment', 'Week 3', 100, -5, 'mixed'],
            ['WLD101', 'Workshop Logbook', 'Week 4', 20, +3, 'open'],
            ['WSH101', 'Risk Assessment Exercise', 'Week 2', 40, -6, 'marked'],
            ['ELE101', 'Circuit Build Practical', 'Week 3', 80, -4, 'mixed'],
            ['ELE101', 'Generator Fault Report', 'Week 5', 50, +8, 'open'],
            ['PE101', 'Doctrine Essay', 'Week 3', 100, -9, 'marked'],
            ['PE102', 'Regional Assessment Brief', 'Week 2', 60, -2, 'awaiting-marks'],
            ['PE103', 'Planning Exercise Submission', 'Week 3', 80, +5, 'open'],
            ['PE104', 'Leadership Reflection', 'Week 2', 40, -7, 'mixed'],
            ['PE105', 'Policy Critique', 'Week 3', 100, +12, 'open'],
        ];

        foreach ($plan as [$code, $title, $week, $marks, $dueOffset, $pattern]) {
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

            $this->handIn($assignment, $module, $pattern);
        }
    }

    /**
     * Work against one assignment, following a fixed pattern so the same
     * students are ahead and behind every time this runs.
     */
    private function handIn(Assignment $assignment, Course $module, string $pattern): void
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
                'feedback' => $this->feedback($share, $late),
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

    private function feedback(float $share, bool $late): string
    {
        $body = match (true) {
            $share >= 0.85 => 'Thorough and well presented. Your reasoning is easy to follow and the evidence supports it.',
            $share >= 0.70 => 'Solid work. Watch the structure of your argument in the middle section, and label your diagrams.',
            $share >= 0.55 => 'Passable, but thin in places. Go back over the week 2 material and resubmit the calculations if you want them reviewed.',
            default => 'This falls short of the standard. Come and see me — I would rather work through it with you than mark it again as it is.',
        };

        return $late
            ? $body."\n\nNote: this arrived after the deadline."
            : $body;
    }

    /*
    |--------------------------------------------------------------------------
    | Announcements
    |--------------------------------------------------------------------------
    | One of each kind the app supports: system-wide, system-wide narrowed to
    | a role, department-wide, and a lecturer's note on a module.
    */
    private function announcements(): void
    {
        $notices = [
            // posted_by, department, course code, audience role, title, body, days ago
            ['admin', null, null, null, 'Scheduled maintenance this Sunday',
                'NOVA will be unavailable between 0200 and 0500 on Sunday for planned maintenance. Nothing you have submitted will be affected.', 1],

            ['admin', null, null, 'student', 'Semester 2 timetable is published',
                'Your timetable for the coming semester is on the Calendar screen. Check it against your own notes and raise anything that looks wrong with your department office this week.', 3],

            ['admin', null, null, 'staff', 'Mark entry closes on Friday',
                'All outstanding marks for this term are to be entered in NOVA by 1700 on Friday. The Grades tab inside each module shows what is still waiting on you.', 2],

            ['spt.admin', 'SPT', null, null, 'Workshop induction is mandatory',
                'No student may use the workshop before completing induction. Sessions run daily at 0900 this week in Bay 1.', 4],

            ['spt.admin', 'SPT', null, 'student', 'Toolkit collection',
                'Collect your issued toolkit from the stores between 0800 and 1200. Bring your student identification.', 6],

            ['pe.admin', 'PE', null, null, 'Guest lecture: regional security',
                'Pusat Evolusi will host a guest lecture on regional security on Thursday at 1400 in Hall 1. Attendance is expected for all PE students.', 2],

            ['rashid', null, 'CS101', null, 'Lab session moved to Thursday',
                'This week only, the Monday lab moves to Thursday at 1400 in the IT Suite. The lecture is unchanged.', 1],

            ['mohd.sufian', null, 'WLD101', null, 'PPE check before every session',
                'From this week I will check personal protective equipment at the door. Anyone without it will sit the session out.', 5],

            ['hanafi', null, 'PE101', null, 'Reading for next seminar',
                'Read the two chapters on the reading list before Monday. The seminar assumes you have.', 3],
        ];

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
                ['amin', 'Sir, is the portfolio review a single document or can I attach the photographs separately?', 28],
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
                ['siti', 'Did you get the network tutorial finished?', 50],
                ['amin', 'Most of it. Question 4 is still beating me.', 48],
                ['siti', 'Same. Shall we go through it before Thursday?', 47],
            ],
        );

        $this->conversation(
            name: 'CS101 Project Team',
            members: ['amin', 'siti', 'hakim.danial', 'nurul.izzati', 'rashid'],
            createdBy: 'rashid',
            course: 'CS101',
            messages: [
                ['rashid', 'Group thread for the database report. Post your draft sections here as you finish them.', 72],
                ['nurul.izzati', 'I have the entity diagram done. Attaching it now.', 30, 'Entity Diagram Draft'],
                ['hakim.danial', 'That looks right to me. I will take the normalisation section.', 28],
                ['siti', 'I can write the introduction tonight.', 20],
            ],
        );

        $this->conversation(
            name: 'SPT Teaching Staff',
            members: ['rashid', 'mohd.sufian', 'noorain.abdullah', 'spt.admin'],
            createdBy: 'spt.admin',
            messages: [
                ['spt.admin', 'Reminder that marks are due Friday. Shout if a module is going to be late.', 40],
                ['noorain.abdullah', 'Electrical practicals are marked. Uploading feedback this afternoon.', 36],
                ['mohd.sufian', 'Welding assessment will be in by Thursday.', 30],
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
