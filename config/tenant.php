<?php

/*
|--------------------------------------------------------------------------
| Institution
|--------------------------------------------------------------------------
|
| Everything in NOVA that names the institution it was built for. These were
| written into the views, so showing the product to anyone else meant editing
| Blade in seven files and hoping none were missed.
|
| APP_TENANT picks a profile. 'mod' reproduces the Ministry of Defence build
| exactly; 'demo' is an invented polytechnic for pitching to institutions who
| should not be looking at another client's branding or people.
|
| A profile is read at config-load, so the rest of the app just asks for
| config('tenant.name') and never learns that profiles exist.
|
| Each profile also keeps its own database file. Switching tenants is
| therefore a change of two env values and nothing else — the Ministry's data
| is not migrated, reseeded or touched when you demo.
|
*/

$profiles = [

    'mod' => [
        'name' => 'Ministry of Defence, Brunei Darussalam',
        'tagline' => 'A digital learning platform developed for the Ministry of Defence, Brunei Darussalam.',

        'support' => [
            'email' => 'nova@mindef.gov.bn',
            'admin_email' => 'admin@nova.mindef.gov.bn',
            'phone' => '+673 238 2323',
            'phone_href' => '+6732382323',
            'office' => 'Ministry of Defence, Berakas, Brunei',
            'office_short' => 'MINDEF, Bandar Seri Begawan',
        ],

        // Only ever a placeholder in the sign-in field.
        'email_domain' => 'mindef.gov.bn',

        'departments' => [
            ['code' => 'SPT', 'name' => 'Sekolah Pertukangan Tentera (SPT)', 'accent' => 'sky'],
            ['code' => 'PE',  'name' => 'Pusat Evolusi (PE)',                'accent' => 'emerald'],
        ],
    ],

    'demo' => [
        // Invented, and meant to read as invented. The phone number is in the
        // 555 range that is reserved for fiction, so nobody demonstrating
        // this can dial a real switchboard by accident.
        'name' => 'Meridian Polytechnic',
        'tagline' => 'A digital learning platform for Meridian Polytechnic.',

        'support' => [
            'email' => 'support@institution.edu',
            'admin_email' => 'registry@institution.edu',
            'phone' => '+1 555 0142',
            'phone_href' => '+15550142',
            'office' => 'Meridian Polytechnic, Central Campus',
            'office_short' => 'Central Campus, Meridian',
        ],

        'email_domain' => 'institution.edu',

        // Four, deliberately. Two could be mistaken for a limit; four shows
        // an institution that the set of departments is its own to define.
        'departments' => [
            ['code' => 'ENG', 'name' => 'School of Engineering',     'accent' => 'sky'],
            ['code' => 'BUS', 'name' => 'School of Business',        'accent' => 'emerald'],
            ['code' => 'HSC', 'name' => 'School of Health Sciences', 'accent' => 'violet'],
            ['code' => 'COM', 'name' => 'School of Computing',       'accent' => 'amber'],
        ],
    ],

];

$key = env('APP_TENANT', 'mod');

return array_merge(
    $profiles[$key] ?? $profiles['mod'],
    ['key' => isset($profiles[$key]) ? $key : 'mod'],
);
