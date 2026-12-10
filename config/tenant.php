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
| exactly; 'penjara' and 'narkotik' are the Prisons Department and the
| Narcotics Control Bureau, the same product in each client's own colours;
| 'demo' is an invented polytechnic for pitching to institutions who should
| not be looking at another client's branding or people.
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
        // Features this institution has bought. Absent means off: a profile
        // that says nothing about profiling does not get it, which is what
        // keeps a half-finished feature out of a client's build by default.
        'features' => [
            'profiling' => false,
        ],

        'name' => 'Ministry of Defence, Brunei Darussalam',
        // Says what NOVA is without naming the institution it was built
        // for: this deployment would rather not announce itself on its own
        // sign-in screen. A profile that leaves this empty gets no line at
        // all, rather than an empty paragraph holding a gap open.
        'tagline' => 'A digital learning platform.',

        'support' => [
            'email' => 'support@nova.edu',
            'admin_email' => 'admin@nova.edu',
            'phone' => '+673 238 2323',
            'phone_href' => '+6732382323',
            // Empty, so no address is shown at all. The rows that would
            // carry it drop out rather than standing there holding a gap,
            // the same way an empty tagline does. This deployment would
            // rather not put the Ministry's street address on a sign-in
            // screen that anybody can reach.
            'office' => '',
            'office_short' => '',
        ],

        // Only ever a placeholder in the sign-in field.
        'email_domain' => 'nova.edu',

        // The languages this institution offers, keyed by locale. One entry
        // means no switcher is drawn at all -- the control only earns its
        // place in the chrome when there is a choice to make.
        //
        // Bahasa Melayu is the national language of Brunei, so this
        // deployment offers it alongside English. English stays the default:
        // a session with no choice recorded renders in it, which is what
        // every existing account has.
        'locales' => [
            'en' => 'English',
            'ms' => 'Bahasa Melayu',
        ],


        // Navy and gold, which is this deployment's own identity. Emitted as
        // CSS custom properties by partials/theme.blade.php, so a palette is
        // a property of the institution rather than something compiled into
        // the stylesheet.
        'theme' => [
            'brand' => '#1B3A5C',
            'brand_hover' => '#24507A',
            'accent' => '#C9A227',
            'accent_hover' => '#D9B437',
            'ink' => '#0F1B2D',
            'canvas' => '#1E2F66',
            'canvas_from' => '#213471',
            'canvas_to' => '#1A2A5C',

            // The sidebar and footer. Neutral graphite, which is what this
            // deployment chose: it sits apart from the navy canvas rather
            // than blending into it.
            'shell' => '#111827',
            'shell_hover' => '#1F2937',
            'shell_active' => '#374151',
            'shell_line' => '#1F2937',
            'shell_fg' => '#9CA3AF',
            'shell_dim' => '#6B7280',

            // The cards and their dividers. These were hex literals in the
            // views, described there as neutral greys that would read
            // correctly under any brand. They are not neutral: both are this
            // navy mixed into white, which is invisible while the navy is
            // the only brand and wrong the moment it is not. Unchanged here,
            // so the Ministry build looks exactly as it did.
            'surface' => '#E8EEF4',
            'line' => '#C8D3E0',
        ],
        'departments' => [
            ['code' => 'SPT', 'name' => 'Sekolah Pertukangan Tentera (SPT)', 'accent' => 'sky'],
            ['code' => 'PE',  'name' => 'Pusat Evolusi (PE)',                'accent' => 'emerald'],
        ],
    ],

    'demo' => [
        // Features this institution has bought. Absent means off: a profile
        // that says nothing about profiling does not get it, which is what
        // keeps a half-finished feature out of a client's build by default.
        'features' => [
            'profiling' => false,
        ],

        // Names nobody. An invented institution still asks the room to
        // imagine a different college than their own; a placeholder lets
        // them put themselves in it. The phone number is in the 555 range
        // reserved for fiction, so nobody demonstrating this can dial a
        // real switchboard by accident.
        //
        // 'name' is only read in one visible place — the Client row on the
        // help page — so it has to be a phrase that reads as a value, not
        // an empty string that leaves the row looking broken.
        'name' => 'Your Institution',
        'tagline' => 'A digital learning platform for colleges and training institutions.',

        'support' => [
            'email' => 'support@institution.edu',
            'admin_email' => 'registry@institution.edu',
            'phone' => '+1 555 0142',
            'phone_href' => '+15550142',
            'office' => 'Main Campus',
            'office_short' => 'Main Campus',
        ],

        'email_domain' => 'institution.edu',

        // Two, so the switcher appears. Bahasa Melayu is the national
        // language of Brunei, where this is being shown -- a room can watch
        // the whole interface turn over mid-demonstration, which says more
        // about the product than a slide claiming it is translatable.
        'locales' => [
            'en' => 'English',
            'ms' => 'Bahasa Melayu',
        ],


        // Teal and amber. Calm and institutional without reading as
        // governmental, and distinct from the indigo most education
        // platforms land on.
        'theme' => [
            'brand' => '#0F766E',
            'brand_hover' => '#115E59',
            // Coral rather than amber. Amber sits beside teal on the warm
            // side without ever contrasting with it, so it read as a second
            // brand colour competing for the same job. Coral is close to
            // teal's complement, which is what makes a marker look like a
            // marker.
            'accent' => '#F4795B',
            'accent_hover' => '#FF8F74',
            'ink' => '#0B2E2B',
            'canvas' => '#10403B',
            'canvas_from' => '#13514A',
            'canvas_to' => '#0D332F',

            // Rails in the same family as the canvas, a few steps darker, so
            // they frame it instead of standing apart from it.
            'shell' => '#0B3B36',
            'shell_hover' => '#11504A',
            'shell_active' => '#17655D',
            'shell_line' => '#11504A',
            'shell_fg' => '#9DC4BF',
            'shell_dim' => '#6E9A95',

            // Teal mixed into white, so the cards sit in the same family as
            // the rails instead of carrying a trace of navy.
            'surface' => '#E4EEEC',
            'line' => '#C2D6D2',
        ],

        // Four, deliberately. Two could be mistaken for a limit; four shows
        // an institution that the set of departments is its own to define.
        'departments' => [
            ['code' => 'ENG', 'name' => 'School of Engineering',     'accent' => 'sky'],
            ['code' => 'BUS', 'name' => 'School of Business',        'accent' => 'emerald'],
            ['code' => 'HSC', 'name' => 'School of Health Sciences', 'accent' => 'violet'],
            ['code' => 'COM', 'name' => 'School of Computing',       'accent' => 'amber'],
        ],
    ],


    // Jabatan Penjara. Pine green and brass: green is the colour
    // rehabilitation is spoken about in, and it stays institutional without
    // reaching for the navy every uniformed service defaults to. Brass
    // rather than the Ministry's gold, a half-step warmer and duller, so the
    // two builds are not mistaken for each other across a table.
    'penjara' => [
        // Features this institution has bought. Absent means off: a profile
        // that says nothing about profiling does not get it, which is what
        // keeps a half-finished feature out of a client's build by default.
        'features' => [
            'profiling' => true,
        ],

        'name' => 'Jabatan Penjara, Brunei Darussalam',
        'tagline' => 'A digital learning platform.',

        'support' => [
            'email' => 'support@nova.edu',
            'admin_email' => 'admin@nova.edu',
            'phone' => '+673 238 2323',
            'phone_href' => '+6732382323',
            // Empty for the same reason as the Ministry's: a custodial
            // service would rather not publish an address on a sign-in
            // screen that anybody can reach.
            'office' => '',
            'office_short' => '',
        ],

        'email_domain' => 'nova.edu',

        'locales' => [
            'en' => 'English',
            'ms' => 'Bahasa Melayu',
        ],

        'theme' => [
            'brand' => '#1E4D3C',
            'brand_hover' => '#2A6A52',
            'accent' => '#C08A2E',
            'accent_hover' => '#D49C3C',
            'ink' => '#0C241C',
            'canvas' => '#17402F',
            'canvas_from' => '#1B4A37',
            'canvas_to' => '#123326',

            'shell' => '#14241E',
            'shell_hover' => '#1E3A30',
            'shell_active' => '#2B5244',
            'shell_line' => '#1E3A30',
            'shell_fg' => '#9FB8AE',
            'shell_dim' => '#6E8A80',

            'surface' => '#E7EFE9',
            'line' => '#C6D7CB',
        ],

        'departments' => [
            ['code' => 'VOC', 'name' => 'Vocational Training',       'accent' => 'emerald'],
            ['code' => 'REH', 'name' => 'Rehabilitation Programmes', 'accent' => 'sky'],
        ],
    ],

    // Biro Kawalan Narkotik. Oxblood and ochre. Enforcement agencies that
    // are not the military tend to this end of the spectrum, and it is the
    // one hue that cannot be confused with either the Ministry's navy or the
    // prison's green at a glance -- which matters when three builds of the
    // same product are being shown in the same week.
    'narkotik' => [
        // Features this institution has bought. Absent means off: a profile
        // that says nothing about profiling does not get it, which is what
        // keeps a half-finished feature out of a client's build by default.
        //
        // The bureau runs rehabilitation as well as enforcement, so its
        // participants are people with drug convictions rather than only
        // officers in training -- which is what the profiling screens are
        // for. Its case files are drug offences throughout.
        'features' => [
            'profiling' => true,
        ],

        'name' => 'Biro Kawalan Narkotik, Brunei Darussalam',
        'tagline' => 'A digital learning platform.',

        'support' => [
            'email' => 'support@nova.edu',
            'admin_email' => 'admin@nova.edu',
            'phone' => '+673 238 2323',
            'phone_href' => '+6732382323',
            'office' => '',
            'office_short' => '',
        ],

        'email_domain' => 'nova.edu',

        'locales' => [
            'en' => 'English',
            'ms' => 'Bahasa Melayu',
        ],

        'theme' => [
            'brand' => '#7A2430',
            'brand_hover' => '#96303E',
            'accent' => '#C8963E',
            'accent_hover' => '#DBA94F',
            'ink' => '#2A0D12',
            'canvas' => '#5E1C26',
            'canvas_from' => '#6B2029',
            'canvas_to' => '#4A151E',

            'shell' => '#241317',
            'shell_hover' => '#3A1D23',
            'shell_active' => '#552A33',
            'shell_line' => '#3A1D23',
            'shell_fg' => '#C0A3A7',
            'shell_dim' => '#8E7275',

            'surface' => '#F3EAEB',
            'line' => '#DEC8CB',
        ],

        'departments' => [
            ['code' => 'ENF', 'name' => 'Enforcement Training',    'accent' => 'violet'],
            ['code' => 'PRV', 'name' => 'Prevention & Education',  'accent' => 'amber'],
        ],
    ],

];

$key = isset($profiles[env('APP_TENANT', 'mod')]) ? env('APP_TENANT', 'mod') : 'mod';

$content = require __DIR__.'/modules/'.$key.'.php';

return array_merge(
    $profiles[$key],
    [
        'key' => $key,

        // What this institution teaches, in its own file because it is the
        // longest thing a profile owns. Slots A1-A3 belong to the first
        // department above and B1-B5 to the second, so the seeders never
        // name a department: that is what lets one walkthrough be shown to
        // three clients, each in their own trade.
        'modules' => $content['modules'],
        'announcements' => $content['announcements'],
        'case_files' => $content['case_files'],
    ],
);
