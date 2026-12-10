<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Schedule;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\CourseMaterial;
use App\Models\Announcement;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $departments = config('tenant.departments');
        $deptA = $departments[0]['code'];
        $deptB = $departments[1]['code'];
        $catalogue = config('tenant.modules');

        // A different institution entirely, with its own people, modules and
        // coursework. Returns early: none of the Ministry of Defence
        // fixtures below should exist in a database used for demonstrations.
        if (config('tenant.key') === 'demo') {
            $this->call(DemoInstituteSeeder::class);

            return;
        }

        // First: accounts and modules below store a department code, and the
        // admin forms take their allow-list from this table.
        $this->call(DepartmentSeeder::class);

        // -------------------------------------------------------
        // USERS
        // -------------------------------------------------------
        // Four admins, and the difference between them is `admin_scope`.
        //
        // The system admin belongs to no department: they appoint the other
        // admins and read the totals, and the module and roster screens are
        // closed to them. The all-departments admin runs both departments in
        // full. Each department admin runs their own and cannot see the other.
        $admin = User::firstOrCreate(
            ['email' => 'admin@nova.edu'],
            [
                'name'        => 'NOVA Administrator',
                'password'    => Hash::make('password'),
                'role'        => 'admin',
                'admin_scope' => 'system',
                'department'  => null,
            ]
        );

        $groupAdmin = User::firstOrCreate(
            ['email' => 'oversight@nova.edu'],
            [
                'name'        => 'Pengiran Haji Osman',
                'password'    => Hash::make('password'),
                'role'        => 'admin',
                'admin_scope' => 'all',
                'department'  => null,
            ]
        );

        $sptAdmin = User::firstOrCreate(
            ['email' => 'spt.admin@nova.edu'],
            [
                'name'        => 'Hajah Mariam',
                'password'    => Hash::make('password'),
                'role'        => 'admin',
                'admin_scope' => 'department',
                'department'  => $deptA,
            ]
        );

        $peAdmin = User::firstOrCreate(
            ['email' => 'pe.admin@nova.edu'],
            [
                'name'        => 'Awang Zulkifli',
                'password'    => Hash::make('password'),
                'role'        => 'admin',
                'admin_scope' => 'department',
                'department'  => $deptB,
            ]
        );

        // --- SPT (Sekolah Pertukangan Tentera) ---

        $lecturer = User::firstOrCreate(
            ['email' => 'rashid@nova.edu'],
            [
                'name'       => 'Dr. Rashid',
                'password'   => Hash::make('password'),
                'role'       => 'lecturer',
                'department' => $deptA,
            ]
        );

        $student = User::firstOrCreate(
            ['email' => 'zuhairah@nova.edu'],
            [
                'name'       => 'Ampuan Zuhairah',
                'password'   => Hash::make('password'),
                'role'       => 'student',
                'department' => $deptA,
            ]
        );

        // Same department as Zuhairah but enrolled in NOTHING. Exists so tests
        // can tell "department isolation works" apart from "enrollment
        // isolation works" — without this row, passing one looks like passing
        // both.
        $sptOutsider = User::firstOrCreate(
            ['email' => 'amin@nova.edu'],
            [
                'name'       => 'Amin Haziq',
                'password'   => Hash::make('password'),
                'role'       => 'student',
                'department' => $deptA,
            ]
        );

        // Enrolled alongside Zuhairah. Amin above covers "same department,
        // no enrollment"; this one covers "same module", which is what makes a
        // student's chat recipient list and group chats non-empty.
        $classmate = User::firstOrCreate(
            ['email' => 'siti@nova.edu'],
            [
                'name'       => 'Siti Khadijah',
                'password'   => Hash::make('password'),
                'role'       => 'student',
                'department' => $deptA,
            ]
        );

        // --- PE (Pusat Evolusi) ---

        $peLecturer = User::firstOrCreate(
            ['email' => 'hanafi@nova.edu'],
            [
                'name'       => 'Dr. Hanafi',
                'password'   => Hash::make('password'),
                'role'       => 'lecturer',
                'department' => $deptB,
            ]
        );

        $peStudent = User::firstOrCreate(
            ['email' => 'nadia@nova.edu'],
            [
                'name'       => 'Nadia Syafiqah',
                'password'   => Hash::make('password'),
                'role'       => 'student',
                'department' => $deptB,
            ]
        );

        // -------------------------------------------------------
        // COURSES
        // -------------------------------------------------------
        // Code and name come from the institution's own catalogue, so this
        // seeder builds the Ministry's vehicle bays, the prison's workshops
        // or the bureau's field-testing lab without knowing which.
        $agr101 = Course::firstOrCreate(
            ['code' => $catalogue['A1']['code']],
            [
                'name'        => $catalogue['A1']['name'],
                'department'  => $deptA,
                'lecturer_id' => $lecturer->id,
                'start_date'  => '2026-05-20',
                'end_date'    => '2026-12-20',
            ]
        );

        $wwk101 = Course::firstOrCreate(
            ['code' => $catalogue['A2']['code']],
            [
                'name'        => $catalogue['A2']['name'],
                'department'  => $deptA,
                'lecturer_id' => $lecturer->id,
                'start_date'  => '2026-05-20',
                'end_date'    => '2026-12-20',
            ]
        );

        // --- PE modules. These are the isolation test targets: nothing in SPT
        // should ever be able to see or touch them. ---

        $pe101 = Course::firstOrCreate(
            ['code' => $catalogue['B1']['code']],
            [
                'name'        => $catalogue['B1']['name'],
                'description' => $catalogue['B1']['description'],
                'department'  => $deptB,
                'lecturer_id' => $peLecturer->id,
                'start_date'  => '2026-05-20',
                'end_date'    => '2026-12-20',
            ]
        );

        $pe102 = Course::firstOrCreate(
            ['code' => $catalogue['B2']['code']],
            [
                'name'        => $catalogue['B2']['name'],
                'department'  => $deptB,
                'lecturer_id' => $peLecturer->id,
                'start_date'  => '2026-05-20',
                'end_date'    => '2026-12-20',
            ]
        );

        // -------------------------------------------------------
        // ENROLLMENTS
        // -------------------------------------------------------
        Enrollment::firstOrCreate(['user_id' => $student->id, 'course_id' => $agr101->id]);
        Enrollment::firstOrCreate(['user_id' => $student->id, 'course_id' => $wwk101->id]);

        // Nadia is enrolled in PE101 only, so PE102 also covers the
        // "same department, not enrolled" case on the PE side.
        Enrollment::firstOrCreate(['user_id' => $peStudent->id, 'course_id' => $pe101->id]);

        Enrollment::firstOrCreate(['user_id' => $classmate->id, 'course_id' => $agr101->id]);
        Enrollment::firstOrCreate(['user_id' => $classmate->id, 'course_id' => $wwk101->id]);

        // Note: $sptOutsider (Amin) is deliberately enrolled in nothing.

        // -------------------------------------------------------
        // ASSIGNMENTS
        // -------------------------------------------------------
        $assignment1 = Assignment::firstOrCreate(
            ['title' => 'Assignment 1 — Field Plot Layout', 'course_id' => $agr101->id],
            [
                'description' => 'Plan a padi plot: bunds, inlets and drainage, drawn to scale.',
                'week'        => '2',
                'total_marks' => 50,
                'due_date'    => now()->subDays(14),
            ]
        );

        $assignment2 = Assignment::firstOrCreate(
            ['title' => 'Assignment 2 — Nursery Report', 'course_id' => $agr101->id],
            [
                'description' => 'Record seed selection, soaking and nursery preparation for one plot.',
                'week'        => '4',
                'total_marks' => 40,
                'due_date'    => now()->endOfDay(),
            ]
        );

        $assignment3 = Assignment::firstOrCreate(
            ['title' => 'Read Chapter 5', 'course_id' => $wwk101->id],
            [
                'description' => 'Read Chapter 5 of the course textbook — timber seasoning.',
                'week'        => '3',
                'total_marks' => 20,
                'due_date'    => now()->addDays(3),
            ]
        );

        $quiz1 = Assignment::firstOrCreate(
            ['title' => 'Quiz 1', 'course_id' => $agr101->id],
            [
                'description' => 'Quiz covering weeks 1-3.',
                'week'        => '3',
                'total_marks' => 25,
                'due_date'    => now()->subDays(7),
            ]
        );

        // -------------------------------------------------------
        // SUBMISSIONS
        // -------------------------------------------------------
        Submission::firstOrCreate(
            ['assignment_id' => $assignment1->id, 'user_id' => $student->id],
            [
                'score'        => 39,
                'max_score'    => 50,
                'grade'        => 'A-',
                'feedback'     => 'Good layout. Watch your bund spacing on the lower plot.',
                'submitted_at' => now()->subDays(13),
            ]
        );

        Submission::firstOrCreate(
            ['assignment_id' => $quiz1->id, 'user_id' => $student->id],
            [
                'score'        => 18,
                'max_score'    => 25,
                'grade'        => 'B+',
                'feedback'     => 'Strong understanding.',
                'submitted_at' => now()->subDays(6),
            ]
        );

        // -------------------------------------------------------
        // SCHEDULES
        // -------------------------------------------------------
        Schedule::firstOrCreate(
            ['course_id' => $agr101->id, 'day' => 'Monday'],
            [
                'title' => 'Padi Cultivation Lecture',
                'time'  => '10:00:00',
            ]
        );

        Schedule::firstOrCreate(
            ['course_id' => $wwk101->id, 'day' => 'Wednesday'],
            [
                'title' => 'Woodwork Workshop Session',
                'time'  => '14:00:00',
            ]
        );

        // -------------------------------------------------------
        // BACKFILL — week, marks and scores
        // -------------------------------------------------------
        // firstOrCreate only applies attributes when it CREATES, so rows that
        // predate the week/total_marks/score columns keep nulls. Fill them in,
        // but only where they are still null — never clobber real marking.

        $assignmentBackfill = [
            'Assignment 1 — Field Plot Layout' => ['week' => '2', 'total_marks' => 50],
            'Assignment 2 — Nursery Report'    => ['week' => '4', 'total_marks' => 40],
            'Read Chapter 5'                 => ['week' => '3', 'total_marks' => 20],
            'Quiz 1'                         => ['week' => '3', 'total_marks' => 25],
            'Doctrine Review Paper'          => ['week' => '2', 'total_marks' => 100],
        ];

        foreach ($assignmentBackfill as $title => $values) {
            $a = Assignment::where('title', $title)->first();
            if (! $a) {
                continue;
            }
            $a->week ??= $values['week'];
            $a->total_marks ??= $values['total_marks'];
            $a->save();
        }

        // Scores the existing letter grades were meant to represent.
        $scoreBackfill = [
            'Assignment 1 — Field Plot Layout' => 39,
            'Quiz 1'                         => 18,
            'Doctrine Review Paper'          => 86,
        ];

        foreach ($scoreBackfill as $title => $score) {
            $a = Assignment::where('title', $title)->first();
            if (! $a) {
                continue;
            }
            foreach ($a->submissions as $submission) {
                if ($submission->score !== null) {
                    continue;
                }
                $submission->score = $score;
                $submission->max_score = $a->total_marks;
                // Re-derive so the letter and the marks agree.
                $submission->grade = \App\Support\GradeScale::letterFor(
                    round(($score / max(1, (int) $a->total_marks)) * 100, 1)
                );
                $submission->save();
            }
        }

        // -------------------------------------------------------
        // MATERIALS for the first module of the first department
        // -------------------------------------------------------
        // Spread across weeks and types so the module outline has something
        // to group: each week shows slides, tutorials and notes separately,
        // with that week's assignments closing it out.

        $agr101Materials = [
            ['Week 1 — Course Introduction',         'slides',   '1'],
            ['Week 1 — Padi Growth Cycle Worksheet', 'tutorial', '1'],
            ['Week 2 — Soil Preparation',            'slides',   '2'],
            ['Week 2 — Land Levelling Exercises',    'tutorial', '2'],
            ['Week 2 — Reading: Water Management',   'notes',    '2'],
            ['Week 3 — Irrigation Scheduling',       'slides',   '3'],
            ['Week 4 — Pest and Disease Control',    'slides',   '4'],
        ];

        foreach ($agr101Materials as [$title, $type, $week]) {
            CourseMaterial::firstOrCreate(
                ['course_id' => $agr101->id, 'title' => $title],
                ['type' => $type, 'week' => $week, 'file_url' => null]
            );
        }

        // -------------------------------------------------------
        // CHATS
        // -------------------------------------------------------
        // One direct chat and one group, because the two shapes exercise
        // different code: a group has no name derived from its members, and
        // its unread state has to be per participant.

        $direct = $this->chat(
            participants: [$lecturer, $student],
            course: $agr101,
            messages: [
                [$lecturer, 'Hi Ampuan Zuhairah, just a reminder that for Assignment 2, please make sure you include your nursery photographs alongside your written report. The submission portal closes at 11:59 PM tonight.', now()->subHours(3)],
                [$student, 'Thank you for the reminder, Dr. Rashid! I have already prepared the nursery photographs and will be attaching them with my submission later today.', now()->subHours(2)],
                [$lecturer, 'Your Quiz 1 results are now available in the gradebook. Reach out if you have any concerns.', now()->subHours(1)],
            ],
        );

        // Zuhairah has read up to her own reply, so the lecturer's last message
        // shows as unread — the badge needs something to count.
        $direct->participants()->updateExistingPivot($student->id, ['last_read_at' => now()->subHours(2)]);
        $direct->participants()->updateExistingPivot($lecturer->id, ['last_read_at' => now()]);

        $this->chat(
            participants: [$lecturer, $student, $classmate],
            course: $agr101,
            name: $catalogue['A1']['code'].' Study Group',
            messages: [
                [$lecturer, 'Welcome to the '.$catalogue['A1']['code'].' study group. Post your questions here and I will answer them in one place.', now()->subDays(2)],
                [$classmate, 'Thanks Dr. Rashid. Is the plot layout meant to be drawn to scale?', now()->subDays(2)->addMinutes(12)],
                [$lecturer, 'To scale for Assignment 2. The irrigation detail comes in week 5.', now()->subDays(2)->addMinutes(20)],
                [$student, 'Noted, thank you!', now()->subDay()],
            ],
        );

        // -------------------------------------------------------
        // PE DEPARTMENT CONTENT
        // -------------------------------------------------------
        // PE101 carries a full set of children on purpose. The cross-department
        // IDOR checks need a real target for every child type — without these
        // rows an SPT user "failing to reach PE data" proves nothing, because
        // there would be nothing there to reach.

        $peAssignment = Assignment::firstOrCreate(
            ['title' => 'Doctrine Review Paper', 'course_id' => $pe101->id],
            [
                'description' => 'Critically review one doctrinal shift of the past decade.',
                'week'        => '2',
                'total_marks' => 100,
                'due_date'    => now()->addDays(10),
            ]
        );

        Submission::firstOrCreate(
            ['assignment_id' => $peAssignment->id, 'user_id' => $peStudent->id],
            [
                'score'        => 86,
                'max_score'    => 100,
                'grade'        => 'A',
                'feedback'     => 'Excellent synthesis of sources.',
                'submitted_at' => now()->subDays(2),
            ]
        );

        CourseMaterial::firstOrCreate(
            ['course_id' => $pe101->id, 'title' => 'PE101 Course Handbook'],
            [
                'type'     => 'notes',
                'week'     => '1',
                'file_url' => null,
            ]
        );

        Announcement::firstOrCreate(
            ['course_id' => $pe101->id, 'title' => 'Welcome to PE101'],
            [
                'posted_by' => $peLecturer->id,
                'body'      => 'Welcome aboard. Please read the handbook before our first session.',
            ]
        );

        Schedule::firstOrCreate(
            ['course_id' => $pe101->id, 'day' => 'Tuesday'],
            [
                'title' => 'Doctrine Seminar',
                'time'  => '09:00:00',
            ]
        );

        // A PE-only chat. An SPT user requesting ?c=<this id> must not be
        // able to read it.
        $this->chat(
            participants: [$peLecturer, $peStudent],
            course: $pe101,
            messages: [
                [$peLecturer, 'Nadia, the extended reading list for the doctrine seminar is now in the handbook section.', now()->subHours(5)],
            ],
        );

        // -------------------------------------------------------
        // COHORT
        // -------------------------------------------------------
        // Everything above is picked case by case, for the situations the
        // tests need to tell apart. This fills both departments out to a
        // believable size — five modules and ten students each — without
        // touching any of it.
        $this->call(DemoCohortSeeder::class);

        // Last, because it keys off email and so needs every account above to
        // exist first — the fixtures here and the cohort the line above adds.
        $this->call(UserGenderSeeder::class);
    }

    /**
     * Seed one conversation and its messages.
     *
     * Idempotent on the group name, or on the exact set of participants for a
     * direct chat, so re-running the seeder tops up an existing database rather
     * than stacking duplicate chats.
     *
     * @param  array<int, User>  $participants
     * @param  array<int, array{0: User, 1: string, 2: \Illuminate\Support\Carbon}>  $messages
     */
    private function chat(array $participants, ?Course $course = null, ?string $name = null, array $messages = []): Conversation
    {
        $ids = collect($participants)->pluck('id')->sort()->values();

        $existing = Conversation::query()
            ->when($name, fn ($q) => $q->where('name', $name))
            ->when(! $name, fn ($q) => $q->whereNull('name')->where('is_group', false))
            ->get()
            ->first(fn ($c) => $c->participants->pluck('id')->sort()->values()->all() === $ids->all());

        if ($existing) {
            return $existing;
        }

        $conversation = Conversation::create([
            'name'       => $name,
            'is_group'   => $name !== null,
            'course_id'  => $course?->id,
            'created_by' => $participants[0]->id,
        ]);

        $conversation->participants()->attach(
            $ids->mapWithKeys(fn ($id) => [$id => ['last_read_at' => null]])->all()
        );

        foreach ($messages as [$sender, $body, $sentAt]) {
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => $sender->id,
                'body'            => $body,
                'created_at'      => $sentAt,
                'updated_at'      => $sentAt,
            ]);
        }

        if ($messages !== []) {
            $conversation->forceFill(['last_message_at' => end($messages)[2]])->save();
        }

        return $conversation->load('participants');
    }
}