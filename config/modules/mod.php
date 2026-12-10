<?php

/*
|--------------------------------------------------------------------------
| Teaching catalogue — mod
|--------------------------------------------------------------------------
|
| Ministry of Defence. Sekolah Pertukangan Tentera teaches the
| trades the Armed Forces run on; Pusat Evolusi is the staff-college side.
|
| Slots A1-A3 belong to the first department in this profile and B1-B5 to
| the second, so the seeders never name a department themselves. The shape
| is fixed in ShowcaseSeeder — which slot carries four assignments, which
| one is already marked — and only the subject matter lives here. That is
| what lets three clients share one walkthrough and still each be shown
| their own trade.
|
*/

return [

    'modules' => [


        'A1' => [
            'code' => 'VEH101',
            'name' => 'Vehicle Maintenance',
            'lecturer' => 'rashid',
            'description' => 'Servicing, fault diagnosis and field repair of military wheeled vehicles.',
            'sessions' => [
                ['Monday', '09:00', 'Lecture — Block C'],
                ['Thursday', '14:00', 'Vehicle Bay 1'],
            ],
            'materials' => [
                ['Week 1', 'Course Handbook', 'notes'],
                ['Week 1', 'Introduction to Vehicle Systems', 'slides'],
                ['Week 2', 'Engine Servicing Schedules', 'slides'],
                ['Week 2', 'Tutorial Sheet 1', 'tutorial'],
                ['Week 3', 'Fault Diagnosis Procedure', 'slides'],
                ['Week 3', 'Field Repair — Worked Example', 'case study'],
                ['Week 4', 'Tutorial Sheet 2', 'tutorial'],
            ],
            'coursework' => [
                'Maintenance Portfolio Review',
                'Vehicle Inspection Exercise',
                'Fault Diagnosis Report',
                'Problem Set 2 — Drivetrain',
            ],
        ],

        'A2' => [
            'code' => 'ARM101',
            'name' => 'Armoury & Weapons Handling',
            'lecturer' => 'rashid',
            'description' => 'Safe handling, stripping, inspection and storage of service weapons.',
            'sessions' => [
                ['Tuesday', '11:00', 'Armoury — Bay 1'],
                ['Friday', '08:30', 'Armoury — Bay 1'],
            ],
            'materials' => [
                ['Week 1', 'Armoury Rules and Weapon Control', 'notes'],
                ['Week 1', 'Stripping and Assembly', 'slides'],
                ['Week 2', 'Inspection and Serviceability', 'notes'],
                ['Week 3', 'Range Safety Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Weapon Handling Practical',
            ],
        ],

        'A3' => [
            'code' => 'SIG101',
            'name' => 'Field Communications',
            'lecturer' => 'rashid',
            'description' => 'Radio procedure, antenna setting and voice discipline in the field.',
            'sessions' => [
                ['Monday', '13:00', 'Signals Hut'],
                ['Wednesday', '08:30', 'Signals Hut'],
            ],
            'materials' => [
                ['Week 1', 'Radio Safety and Frequency Discipline', 'slides'],
                ['Week 1', 'Equipment Checklist', 'workshop brief'],
                ['Week 2', 'Antenna Siting and Range', 'notes'],
                ['Week 3', 'Voice Procedure Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Signals Logbook',
            ],
        ],

        'B1' => [
            'code' => 'PE101',
            'name' => 'Doctrine & Evolution Studies',
            'lecturer' => 'hanafi',
            'description' => 'Foundations of doctrinal development and institutional evolution.',
            'sessions' => [
                ['Monday', '10:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'Doctrine: An Introduction', 'slides'],
                ['Week 2', 'Reading List — Term 1', 'reading list'],
                ['Week 3', 'Seminar Notes', 'notes'],
            ],
            'coursework' => [
                'Doctrine Essay',
            ],
        ],

        'B2' => [
            'code' => 'PE102',
            'name' => 'Strategic Assessment',
            'lecturer' => 'hanafi',
            'description' => 'Reading the strategic picture and writing an assessment that holds up.',
            'sessions' => [
                ['Wednesday', '10:00', 'Seminar — Hall 2'],
            ],
            'materials' => [
                ['Week 1', 'Assessment Frameworks', 'slides'],
                ['Week 2', 'Regional Posture Review', 'case study'],
            ],
            'coursework' => [
                'Regional Assessment Brief',
            ],
        ],

        'B3' => [
            'code' => 'PE103',
            'name' => 'Operational Planning',
            'lecturer' => 'shahrin.latif',
            'description' => 'The planning cycle from mission analysis through to orders.',
            'sessions' => [
                ['Tuesday', '09:00', 'Planning Exercise — Map Room'],
            ],
            'materials' => [
                ['Week 1', 'The Planning Cycle', 'slides'],
                ['Week 2', 'Mission Analysis', 'notes'],
            ],
            'coursework' => [
                'Planning Exercise Submission',
            ],
        ],

        'B4' => [
            'code' => 'PE104',
            'name' => 'Leadership & Command',
            'lecturer' => 'shahrin.latif',
            'description' => 'Command responsibility, decision-making and unit cohesion.',
            'sessions' => [
                ['Thursday', '11:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'Command and Responsibility', 'slides'],
                ['Week 2', 'Case Studies in Command', 'case study'],
            ],
            'coursework' => [
                'Leadership Reflection',
            ],
        ],

        'B5' => [
            'code' => 'PE105',
            'name' => 'Defence Policy Analysis',
            'lecturer' => 'rohaya.tengah',
            'description' => 'Reading policy and translating it into institutional change.',
            'sessions' => [
                ['Friday', '10:00', 'Seminar — Hall 2'],
            ],
            'materials' => [
                ['Week 1', 'Policy and Institutions', 'slides'],
                ['Week 2', 'Reading Policy Critically', 'notes'],
            ],
            'coursework' => [
                'Policy Critique',
            ],
        ],
    ],

    /*
    | Six notices: two from the first department, one from the second, and
    | three from a lecturer against a module of theirs. A department notice
    | names 'A' or 'B' and the seeder resolves it to that department and its
    | admin; a module notice names the slot.
    |
    | by, department, slot, audience role, title, body, days ago
    */
    // No profiling in this build, so no files to read against one.
    'case_files' => [],

    'announcements' => [
        ['A', 'A', null, null, 'Workshop induction is mandatory',
            'No trainee may use the vehicle bays before completing induction. Sessions run daily at 0900 this week in Bay 1.', 4],

        ['A', 'A', null, 'student', 'Toolkit collection',
            'Collect your issued toolkit from the stores between 0800 and 1200. Bring your identity card.', 6],

        ['B', 'B', null, null, 'Guest lecture: regional security',
            'Pusat Evolusi will host a guest lecture on regional security on Thursday at 1400 in Hall 1. Attendance is expected for all students.', 2],

        ['rashid', null, 'A1', null, 'Vehicle bay practical moved to Thursday',
            'This week only, the Monday session moves to Thursday at 1400 in Vehicle Bay 1. The lecture is unchanged.', 1],

        ['rashid', null, 'A3', null, 'Radio check before every session',
            'From this week I will check sets and batteries at the door. Anyone without a working set will sit the session out.', 5],

        ['hanafi', null, 'B1', null, 'Reading for next seminar',
            'Read the two chapters on the reading list before Monday. The seminar assumes you have.', 3],

    ],

];
