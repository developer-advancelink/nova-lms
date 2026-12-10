<?php

/*
|--------------------------------------------------------------------------
| Teaching catalogue — narkotik
|--------------------------------------------------------------------------
|
| Biro Kawalan Narkotik. Enforcement Training is the
| operational side; Prevention & Education is the community and schools side.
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
            'code' => 'ENF101',
            'name' => 'Drug Identification & Field Testing',
            'lecturer' => 'rashid',
            'description' => 'Recognising controlled substances and running presumptive field tests.',
            'sessions' => [
                ['Monday', '09:00', 'Lecture — Block C'],
                ['Thursday', '14:00', 'Field Testing Lab'],
            ],
            'materials' => [
                ['Week 1', 'Course Handbook', 'notes'],
                ['Week 1', 'Controlled Substances: An Introduction', 'slides'],
                ['Week 2', 'Presumptive Testing Kits', 'slides'],
                ['Week 2', 'Tutorial Sheet 1', 'tutorial'],
                ['Week 3', 'Packaging and Concealment Methods', 'slides'],
                ['Week 3', 'Field Test Record — Worked Example', 'case study'],
                ['Week 4', 'Tutorial Sheet 2', 'tutorial'],
            ],
            'coursework' => [
                'Casework Portfolio Review',
                'Field Test Practical',
                'Substance Identification Report',
                'Problem Set 2 — Precursors',
            ],
        ],

        'A2' => [
            'code' => 'ENF102',
            'name' => 'Search & Seizure Procedure',
            'lecturer' => 'rashid',
            'description' => 'Lawful search, powers of entry and seizure that survives a hearing.',
            'sessions' => [
                ['Tuesday', '11:00', 'Scenario Room 1'],
                ['Friday', '08:30', 'Scenario Room 1'],
            ],
            'materials' => [
                ['Week 1', 'Powers and Their Limits', 'notes'],
                ['Week 1', 'Search Planning', 'slides'],
                ['Week 2', 'Premises and Vehicle Search', 'notes'],
                ['Week 3', 'Scenario Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Search Scenario Practical',
            ],
        ],

        'A3' => [
            'code' => 'ENF103',
            'name' => 'Evidence Handling & Chain of Custody',
            'lecturer' => 'rashid',
            'description' => 'Sealing, labelling, storage and the paperwork that keeps evidence admissible.',
            'sessions' => [
                ['Monday', '13:00', 'Exhibits Room'],
                ['Wednesday', '08:30', 'Exhibits Room'],
            ],
            'materials' => [
                ['Week 1', 'Contamination and Cross-Transfer', 'slides'],
                ['Week 1', 'Exhibit Packaging Checklist', 'workshop brief'],
                ['Week 2', 'Labelling and Continuity Records', 'notes'],
                ['Week 3', 'Custody Handover Practice', 'workshop brief'],
            ],
            'coursework' => [
                'Exhibits Logbook',
            ],
        ],

        'B1' => [
            'code' => 'PRV101',
            'name' => 'Community Outreach',
            'lecturer' => 'hanafi',
            'description' => 'Working with mukim and village committees on local drug problems.',
            'sessions' => [
                ['Monday', '10:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'Outreach: An Introduction', 'slides'],
                ['Week 2', 'Reading List — Term 1', 'reading list'],
                ['Week 3', 'Seminar Notes', 'notes'],
            ],
            'coursework' => [
                'Outreach Essay',
            ],
        ],

        'B2' => [
            'code' => 'PRV102',
            'name' => 'School Prevention Programmes',
            'lecturer' => 'hanafi',
            'description' => 'Designing and delivering prevention sessions for school-age audiences.',
            'sessions' => [
                ['Wednesday', '10:00', 'Seminar — Hall 2'],
            ],
            'materials' => [
                ['Week 1', 'What Works in Prevention', 'slides'],
                ['Week 2', 'District Programme Review', 'case study'],
            ],
            'coursework' => [
                'School Programme Brief',
            ],
        ],

        'B3' => [
            'code' => 'PRV103',
            'name' => 'Counselling Fundamentals',
            'lecturer' => 'shahrin.latif',
            'description' => 'First-contact conversations with users and their families.',
            'sessions' => [
                ['Tuesday', '09:00', 'Practice Room'],
            ],
            'materials' => [
                ['Week 1', 'The First Conversation', 'slides'],
                ['Week 2', 'Listening and Questioning', 'notes'],
            ],
            'coursework' => [
                'Counselling Practice Submission',
            ],
        ],

        'B4' => [
            'code' => 'PRV104',
            'name' => 'Referral & Aftercare Pathways',
            'lecturer' => 'shahrin.latif',
            'description' => 'Who to refer to, when, and what happens after treatment ends.',
            'sessions' => [
                ['Thursday', '11:00', 'Seminar — Hall 1'],
            ],
            'materials' => [
                ['Week 1', 'The Referral Map', 'slides'],
                ['Week 2', 'Case Studies in Aftercare', 'case study'],
            ],
            'coursework' => [
                'Referral Reflection',
            ],
        ],

        'B5' => [
            'code' => 'PRV105',
            'name' => 'Campaign Design & Evaluation',
            'lecturer' => 'rohaya.tengah',
            'description' => 'Planning a public campaign and showing afterwards whether it worked.',
            'sessions' => [
                ['Friday', '10:00', 'Seminar — Hall 2'],
            ],
            'materials' => [
                ['Week 1', 'Campaigns and Audiences', 'slides'],
                ['Week 2', 'Measuring Effect', 'notes'],
            ],
            'coursework' => [
                'Campaign Critique',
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
    | The records the psychological profile is read against. Drug
    | offences throughout, because this institution sees nothing else:
    | trafficking, supply, cultivation, precursor importation and simple
    | consumption, with the sentence lengths each of those actually
    | attracts.
    |
    | Keyed by the roster handle. Anyone not named here simply has no file,
    | which is the normal state for most of a cohort.
    */
    'case_files' => [
        'amin' => [
            'offence' => 'Trafficking, 120g methamphetamine',
            'plea' => 'Guilty, admitted at interview',
            'previous_convictions' => 'None',
            'sentence' => '60 months',
            'expected_release' => 'Mar 2031',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Below Year 6',
            'family' => 'Lives with mother and two siblings',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'High',
            'release_district' => 'Tutong district',
        ],
        'zuhairah' => [
            'offence' => 'Possession for own use, cannabis',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '12 months',
            'expected_release' => 'Sep 2027',
            'education' => 'Completed Year 10',
            'reading_level' => 'Year 8',
            'family' => 'Lives with father',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Low',
            'release_district' => 'Brunei-Muara',
        ],
        'siti' => [
            'offence' => 'Possession with intent to supply, ecstasy',
            'plea' => 'Not guilty, convicted',
            'previous_convictions' => '1 conviction, possession (2023)',
            'sentence' => '36 months',
            'expected_release' => 'Nov 2029',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Year 7',
            'family' => 'Two children with grandmother',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Medium',
            'release_district' => 'Tutong district',
        ],
        'hakim.danial' => [
            'offence' => 'Cultivation of cannabis',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '30 months',
            'expected_release' => 'Dec 2028',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Year 6',
            'family' => 'Lives alone',
            'mental_health' => 'Low mood noted by staff',
            'risk_level' => 'Medium',
            'release_district' => 'Belait district',
        ],
        'nurul.izzati' => [
            'offence' => 'Importation of precursor chemicals',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '48 months',
            'expected_release' => 'Aug 2030',
            'education' => 'Diploma',
            'reading_level' => 'Above Year 11',
            'family' => 'Married, one child',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Medium',
            'release_district' => 'Brunei-Muara',
        ],
        'faiz.rahman' => [
            'offence' => 'Consumption of a controlled drug',
            'plea' => 'Guilty',
            'previous_convictions' => '2 convictions, consumption (2022, 2024)',
            'sentence' => '18 months',
            'expected_release' => 'Jan 2028',
            'education' => 'Left school after Year 8',
            'reading_level' => 'Below Year 6',
            'family' => 'Lives with mother',
            'mental_health' => 'Withdrawal care at reception',
            'risk_level' => 'Medium',
            'release_district' => 'Brunei-Muara',
        ],
        'dayang.suriani' => [
            'offence' => 'Permitting premises to be used for drug use',
            'plea' => 'Guilty',
            'previous_convictions' => 'None',
            'sentence' => '14 months',
            'expected_release' => 'Jun 2027',
            'education' => 'Completed Year 11',
            'reading_level' => 'Year 9',
            'family' => 'Married, two children',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'Low',
            'release_district' => 'Tutong district',
        ],
        'masayu.hartini' => [
            'offence' => 'Trafficking, 40g heroin',
            'plea' => 'Guilty',
            'previous_convictions' => '1 conviction, supply (2021)',
            'sentence' => '72 months',
            'expected_release' => 'Feb 2032',
            'education' => 'Left school after Year 9',
            'reading_level' => 'Year 7',
            'family' => 'Lives with sister',
            'mental_health' => 'Nothing on file',
            'risk_level' => 'High',
            'release_district' => 'Belait district',
        ],
    ],

    'announcements' => [
        ['A', 'A', null, null, 'Scenario induction is mandatory',
            'No officer may take part in scenario training before completing induction. Sessions run daily at 0900 this week in Scenario Room 1.', 4],

        ['A', 'A', null, 'student', 'Field kit collection',
            'Collect your issued field testing kit from the stores between 0800 and 1200. Bring your service identification.', 6],

        ['B', 'B', null, null, 'Guest lecture: regional trafficking routes',
            'Prevention & Education will host a guest lecture on regional trafficking routes on Thursday at 1400 in Hall 1. Attendance is expected for all students.', 2],

        ['rashid', null, 'A1', null, 'Field testing practical moved to Thursday',
            'This week only, the Monday session moves to Thursday at 1400 in the Field Testing Lab. The lecture is unchanged.', 1],

        ['rashid', null, 'A3', null, 'Exhibit seals checked before every session',
            'From this week I will check seals and continuity forms at the door. Anyone without them will sit the session out.', 5],

        ['hanafi', null, 'B1', null, 'Reading for next seminar',
            'Read the two chapters on the reading list before Monday. The seminar assumes you have.', 3],

    ],

];
