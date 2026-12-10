<?php

/*
|--------------------------------------------------------------------------
| Teaching catalogue — penjara
|--------------------------------------------------------------------------
|
| Jabatan Penjara. Vocational Training is the trades wing —
| work a person can be paid for on release; Rehabilitation Programmes is the
| offending-behaviour and life-skills side.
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
            'code' => 'AGR101',
            'name' => 'Padi Cultivation',
            'lecturer' => 'rashid',
            'description' => 'Nursery, transplanting, water control and harvest of wet padi.',
            'sessions' => [
                ['Monday', '09:00', 'Lecture — Block C'],
                ['Thursday', '14:00', 'Field Practical — Plot A'],
            ],
            'materials' => [
                ['Week 1', 'Course Handbook', 'notes'],
                ['Week 1', 'Introduction to Padi Cultivation', 'slides'],
                ['Week 2', 'Soil Preparation and Land Levelling', 'slides'],
                ['Week 2', 'Tutorial Sheet 1', 'tutorial'],
                ['Week 3', 'Irrigation and Water Control', 'slides'],
                ['Week 3', 'Field Record — Worked Example', 'case study'],
                ['Week 4', 'Tutorial Sheet 2', 'tutorial'],
            ],
            'coursework' => [
                'Portfolio Review',
                'Field Plot Measurement Exercise',
                'Irrigation Schedule Report',
                'Problem Set 2 — Pests and Disease',
            ],
        ],

        'A2' => [
            'code' => 'WWK101',
            'name' => 'Woodwork Workshop',
            'lecturer' => 'rashid',
            'description' => 'Hand and machine work in timber, from stock preparation to joints.',
            'sessions' => [
                ['Tuesday', '11:00', 'Workshop — Bay 1'],
                ['Friday', '08:30', 'Workshop — Bay 1'],
            ],
            'materials' => [
                ['Week 1', 'Workshop Rules and Tool Control', 'notes'],
                ['Week 1', 'Hand Tools and Sharpening', 'slides'],
                ['Week 2', 'Timber Selection and Seasoning', 'notes'],
                ['Week 3', 'Joint Making Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Joint Making Practical',
            ],
        ],

        'A3' => [
            'code' => 'MWK101',
            'name' => 'Metalwork Workshop',
            'lecturer' => 'rashid',
            'description' => 'Marking out, cutting, forming and welding to workshop standards.',
            'sessions' => [
                ['Monday', '13:00', 'Workshop — Bay 2'],
                ['Wednesday', '08:30', 'Workshop — Bay 2'],
            ],
            'materials' => [
                ['Week 1', 'Arc Welding Safety', 'slides'],
                ['Week 1', 'PPE Checklist', 'workshop brief'],
                ['Week 2', 'Marking Out and Joint Preparation', 'notes'],
                ['Week 3', 'Fillet Weld Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Workshop Logbook',
            ],
        ],

        'B1' => [
            'code' => 'REH101',
            'name' => 'Substance Awareness',
            'lecturer' => 'hanafi',
            'description' => 'What dependence is, how relapse works, and what helps.',
            'sessions' => [
                ['Monday', '10:00', 'Group Room 1'],
            ],
            'materials' => [
                ['Week 1', 'Understanding Dependence', 'slides'],
                ['Week 2', 'Reading List — Term 1', 'reading list'],
                ['Week 3', 'Group Session Notes', 'notes'],
            ],
            'coursework' => [
                'Reflective Journal',
            ],
        ],

        'B2' => [
            'code' => 'REH102',
            'name' => 'Anger & Stress Management',
            'lecturer' => 'hanafi',
            'description' => 'Noticing the build-up, and what to do instead.',
            'sessions' => [
                ['Wednesday', '10:00', 'Group Room 2'],
            ],
            'materials' => [
                ['Week 1', 'Triggers and Early Warning Signs', 'slides'],
                ['Week 2', 'Worked Example — A Difficult Day', 'case study'],
            ],
            'coursework' => [
                'Trigger Diary Review',
            ],
        ],

        'B3' => [
            'code' => 'REH103',
            'name' => 'Literacy & Numeracy',
            'lecturer' => 'shahrin.latif',
            'description' => 'Reading, writing and everyday number work, at your own pace.',
            'sessions' => [
                ['Tuesday', '09:00', 'Learning Room'],
            ],
            'materials' => [
                ['Week 1', 'Where to Start', 'slides'],
                ['Week 2', 'Practice Sheets', 'notes'],
            ],
            'coursework' => [
                'Progress Check',
            ],
        ],

        'B4' => [
            'code' => 'REH104',
            'name' => 'Money Management',
            'lecturer' => 'shahrin.latif',
            'description' => 'Budgeting, debt and keeping a household running after release.',
            'sessions' => [
                ['Thursday', '11:00', 'Group Room 1'],
            ],
            'materials' => [
                ['Week 1', 'Income and Outgoings', 'slides'],
                ['Week 2', 'Case Study — First Month Out', 'case study'],
            ],
            'coursework' => [
                'Household Budget Exercise',
            ],
        ],

        'B5' => [
            'code' => 'REH105',
            'name' => 'Pre-Release Planning',
            'lecturer' => 'rohaya.tengah',
            'description' => 'Housing, work, family contact and who to call in the first week out.',
            'sessions' => [
                ['Friday', '10:00', 'Group Room 2'],
            ],
            'materials' => [
                ['Week 1', 'The First Week Out', 'slides'],
                ['Week 2', 'Building Your Plan', 'notes'],
            ],
            'coursework' => [
                'Release Plan Draft',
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
    /*
    | The records the psychological profile is read against. A
    | custodial population: acquisitive crime, a little violence, and the
    | reading levels that go with having left school early.
    |
    | Keyed by the roster handle. Anyone not named here simply has no file,
    | which is the normal state for most of a cohort.
    */
    'case_files' => [
        'amin' => [
            'offence' => 'Theft, with two co-accused',
            'plea' => 'Guilty, admitted at interview',
            'previous_convictions' => '1 conviction, theft (2024)',
            'sentence' => '24 months',
            'expected_release' => 'Mar 2028',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Below Year 6',
            'family' => 'Lives with mother and two siblings',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Medium',
            'release_district' => 'Tutong district',
        ],
        'zuhairah' => [
            'offence' => 'Shop theft',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '14 months',
            'expected_release' => 'Sep 2027',
            'education' => 'Completed Year 10',
            'reading_level' => 'Year 8',
            'family' => 'Lives with father',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Low',
            'release_district' => 'Brunei-Muara',
        ],
        'siti' => [
            'offence' => 'Burglary',
            'plea' => 'Not guilty, convicted',
            'previous_convictions' => '1 conviction, burglary (2022)',
            'sentence' => '36 months',
            'expected_release' => 'Nov 2028',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Year 7',
            'family' => 'Two children with grandmother',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Medium',
            'release_district' => 'Tutong district',
        ],
        'hakim.danial' => [
            'offence' => 'Vehicle theft',
            'plea' => 'Guilty',
            'previous_convictions' => '1 conviction, theft (2023)',
            'sentence' => '28 months',
            'expected_release' => 'Dec 2027',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Year 6',
            'family' => 'Lives alone',
            'mental_health' => 'Low mood noted by staff',
            'risk_level' => 'Medium',
            'release_district' => 'Belait district',
        ],
        'nurul.izzati' => [
            'offence' => 'Fraud',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '18 months',
            'expected_release' => 'Aug 2027',
            'education' => 'Diploma',
            'reading_level' => 'Above Year 11',
            'family' => 'Married, one child',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Low',
            'release_district' => 'Brunei-Muara',
        ],
        'faiz.rahman' => [
            'offence' => 'Assault',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '20 months',
            'expected_release' => 'Jan 2028',
            'education' => 'Left school after Year 8',
            'reading_level' => 'Below Year 6',
            'family' => 'Lives with mother',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Medium',
            'release_district' => 'Brunei-Muara',
        ],
        'dayang.suriani' => [
            'offence' => 'Handling stolen goods',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '12 months',
            'expected_release' => 'Jun 2027',
            'education' => 'Completed Year 11',
            'reading_level' => 'Year 9',
            'family' => 'Married, two children',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Low',
            'release_district' => 'Tutong district',
        ],
        'masayu.hartini' => [
            'offence' => 'Burglary, with one co-accused',
            'plea' => 'Guilty',
            'previous_convictions' => '2 convictions, theft (2021, 2023)',
            'sentence' => '30 months',
            'expected_release' => 'Feb 2028',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Year 7',
            'family' => 'Lives with sister',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'High',
            'release_district' => 'Belait district',
        ],
    ],

    'announcements' => [
        ['A', 'A', null, null, 'Workshop induction is mandatory',
            'No student may use the workshop before completing induction. Sessions run daily at 0900 this week in Bay 1.', 4],

        ['A', 'A', null, 'student', 'Toolkit collection',
            'Collect your issued toolkit from the stores between 0800 and 1200. Bring your student identification.', 6],

        ['B', 'B', null, null, 'Group sessions move to the new wing',
            'From Monday all rehabilitation group sessions run in the new wing. The room numbers are unchanged.', 2],

        ['rashid', null, 'A1', null, 'Field practical moved to Thursday',
            'This week only, the Monday session moves to Thursday at 1400 at Plot A. The lecture is unchanged.', 1],

        ['rashid', null, 'A3', null, 'PPE check before every session',
            'From this week I will check personal protective equipment at the door. Anyone without it will sit the session out.', 5],

        ['hanafi', null, 'B1', null, 'Reading for next session',
            'Read the two short handouts before Monday. Nobody will be asked to read aloud.', 3],

    ],

];
