<?php

/*
|--------------------------------------------------------------------------
| Teaching catalogue — demo
|--------------------------------------------------------------------------
|
| The invented polytechnic. Generic on purpose: a room should
| be able to put its own institution in this one.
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
            'code' => 'ENG101',
            'name' => 'Engineering Mathematics',
            'lecturer' => 'rashid',
            'description' => 'Algebra, calculus and statistics as engineering actually uses them.',
            'sessions' => [
                ['Monday', '09:00', 'Lecture — Block C'],
                ['Thursday', '14:00', 'Tutorial Room 2'],
            ],
            'materials' => [
                ['Week 1', 'Course Handbook', 'notes'],
                ['Week 1', 'Functions and Graphs', 'slides'],
                ['Week 2', 'Differentiation', 'slides'],
                ['Week 2', 'Tutorial Sheet 1', 'tutorial'],
                ['Week 3', 'Integration', 'slides'],
                ['Week 3', 'Worked Example Set', 'case study'],
                ['Week 4', 'Tutorial Sheet 2', 'tutorial'],
            ],
            'coursework' => [
                'Portfolio Review',
                'Class Test 1',
                'Problem Set — Integration',
                'Problem Set 2 — Statistics',
            ],
        ],

        'A2' => [
            'code' => 'ENG102',
            'name' => 'Materials & Manufacturing',
            'lecturer' => 'rashid',
            'description' => 'Material properties, selection and the processes that shape them.',
            'sessions' => [
                ['Tuesday', '11:00', 'Workshop — Bay 1'],
                ['Friday', '08:30', 'Workshop — Bay 1'],
            ],
            'materials' => [
                ['Week 1', 'Workshop Rules and Safety', 'notes'],
                ['Week 1', 'Metals and Polymers', 'slides'],
                ['Week 2', 'Selection Criteria', 'notes'],
                ['Week 3', 'Forming Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Materials Practical',
            ],
        ],

        'A3' => [
            'code' => 'ENG103',
            'name' => 'CAD & Technical Drawing',
            'lecturer' => 'rashid',
            'description' => 'Orthographic projection, dimensioning and parametric modelling.',
            'sessions' => [
                ['Monday', '13:00', 'CAD Lab'],
                ['Wednesday', '08:30', 'CAD Lab'],
            ],
            'materials' => [
                ['Week 1', 'Drawing Standards', 'slides'],
                ['Week 1', 'Software Setup Checklist', 'workshop brief'],
                ['Week 2', 'Projection and Sections', 'notes'],
                ['Week 3', 'Modelling Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Drawing Portfolio',
            ],
        ],

        'B1' => [
            'code' => 'BUS101',
            'name' => 'Principles of Management',
            'lecturer' => 'hanafi',
            'description' => 'Organising, planning and leading, and the arguments between them.',
            'sessions' => [
                ['Monday', '10:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'Management: An Introduction', 'slides'],
                ['Week 2', 'Reading List — Term 1', 'reading list'],
                ['Week 3', 'Seminar Notes', 'notes'],
            ],
            'coursework' => [
                'Management Essay',
            ],
        ],

        'B2' => [
            'code' => 'BUS102',
            'name' => 'Financial Accounting',
            'lecturer' => 'hanafi',
            'description' => 'From the ledger to a set of statements somebody can rely on.',
            'sessions' => [
                ['Wednesday', '10:00', 'Seminar — Hall 2'],
            ],
            'materials' => [
                ['Week 1', 'The Accounting Equation', 'slides'],
                ['Week 2', 'Worked Accounts', 'case study'],
            ],
            'coursework' => [
                'Accounts Preparation Brief',
            ],
        ],

        'B3' => [
            'code' => 'BUS103',
            'name' => 'Marketing Fundamentals',
            'lecturer' => 'shahrin.latif',
            'description' => 'Segments, positioning and what a marketing plan has to answer.',
            'sessions' => [
                ['Tuesday', '09:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'Segments and Positioning', 'slides'],
                ['Week 2', 'Building a Plan', 'notes'],
            ],
            'coursework' => [
                'Marketing Plan Submission',
            ],
        ],

        'B4' => [
            'code' => 'BUS104',
            'name' => 'Business Law',
            'lecturer' => 'shahrin.latif',
            'description' => 'Contract, liability and the law a manager meets in practice.',
            'sessions' => [
                ['Thursday', '11:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'Contract Basics', 'slides'],
                ['Week 2', 'Case Studies in Liability', 'case study'],
            ],
            'coursework' => [
                'Case Reflection',
            ],
        ],

        'B5' => [
            'code' => 'BUS105',
            'name' => 'Operations Management',
            'lecturer' => 'rohaya.tengah',
            'description' => 'Capacity, flow and quality in a working operation.',
            'sessions' => [
                ['Friday', '10:00', 'Seminar — Hall 2'],
            ],
            'materials' => [
                ['Week 1', 'Process and Flow', 'slides'],
                ['Week 2', 'Measuring Quality', 'notes'],
            ],
            'coursework' => [
                'Operations Critique',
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
        ['A', 'A', null, null, 'Laboratory induction is mandatory',
            'No student may use the workshops before completing induction. Sessions run daily at 0900 this week in Bay 1.', 4],

        ['A', 'A', null, 'student', 'Equipment collection',
            'Collect your issued equipment from the stores between 0800 and 1200. Bring your student identification.', 6],

        ['B', 'B', null, null, 'Guest lecture: industry panel',
            'The School of Business will host an industry panel on Thursday at 1400 in Hall 1. Attendance is expected for all students.', 2],

        ['rashid', null, 'A1', null, 'Tutorial moved to Thursday',
            'This week only, the Monday session moves to Thursday at 1400 in Tutorial Room 2. The lecture is unchanged.', 1],

        ['rashid', null, 'A3', null, 'Workstation check before every session',
            'From this week I will check that your workstation licence is active before the session starts.', 5],

        ['hanafi', null, 'B1', null, 'Reading for next seminar',
            'Read the two chapters on the reading list before Monday. The seminar assumes you have.', 3],

    ],

];
