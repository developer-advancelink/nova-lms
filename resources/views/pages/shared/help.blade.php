@extends('layouts.app')

@section('title', __('Help & Support'))
@section('page-title', __('Help & Support'))

@section('content')

@php $isLecturer = Auth::user()->role === 'lecturer'; @endphp

<div class="space-y-6">

    {{-- HERO SEARCH --}}
    <div class="rounded-2xl bg-[var(--brand)] p-8 text-white">
        <h2 class="text-2xl font-semibold mb-1">{{ __('How can we help you?') }}</h2>
        <p class="text-sm text-[#7C9EC0] mb-6">{{ __('Search our help articles or browse by topic below.') }}</p>
        <div class="relative max-w-lg">
            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#7C9EC0]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
            </svg>
            <input type="text"
                   placeholder="{{ __('Search help articles...') }}"
                   class="w-full rounded-lg bg-[#0F2744] border border-[#26527A] pl-12 pr-4 py-3 text-sm text-white
                          placeholder:text-[#7C9EC0] outline-none focus:border-[var(--accent)] transition-all">
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- LEFT: MAIN HELP CONTENT --}}
        <div class="xl:col-span-2 space-y-6">

            {{-- GETTING STARTED --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Getting Started') }}</h3>
                </div>
                <div x-data="{ open: null }" class="divide-y divide-[var(--surface)]">
                    {{-- The language question only appears where there is a
                         choice to make, the same rule the switcher itself
                         follows. --}}
                    @foreach(array_merge([
                        ['How do I sign in to NOVA?', 'Go to the sign-in page and enter your institutional email address and password. Accounts are created by an administrator and NOVA does not send email, so if you have no password yet, or have lost it, ask your administrator rather than waiting for a reset link.'],
                        ['How do I update my profile?', 'Click Profile in the sidebar. You can change your name, email address and bio there. Your Staff or Student ID, department and role are set by an administrator and are shown read-only.'],
                        ['How do I change my password?', 'The password form is on the same Profile page, below your details. Enter your current password, then the new one. It must be at least 12 characters and include uppercase, lowercase, a number and a symbol, and must not contain your own name.'],
                    ], count(config('tenant.locales', [])) > 1 ? [
                        ['Can I use NOVA in another language?', 'Yes. The globe button in the top bar lists the languages this institution offers, and the whole interface changes as soon as you pick one. Your choice is remembered on this browser and survives signing out. Names, course titles and anything people have typed stay as they were written.'],
                    ] : []) as $i => [$q, $a])
                    <div>
                        <button @click="open = open === {{ $i }} ? null : {{ $i }}"
                                class="w-full flex items-center justify-between px-6 py-4 text-sm font-medium text-slate-800 hover:bg-[var(--surface)] transition-colors text-left">
                            <span>{{ __($q) }}</span>
                            <svg class="w-4 h-4 text-slate-400 flex-shrink-0 ml-4 transition-transform"
                                 :class="open === {{ $i }} ? 'rotate-180' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open === {{ $i }}" x-cloak class="px-6 pb-4 text-sm text-slate-500 leading-relaxed">
                            {{ __($a) }}
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- ROLE-SPECIFIC FAQ --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900">
                        {{ $isLecturer ? __('Managing Courses & Students') : __('Courses & Assignments') }}
                    </h3>
                </div>
                <div x-data="{ open: null }" class="divide-y divide-[var(--surface)]">
                    @if($isLecturer)
                        @foreach([
                            ['How do I upload course materials?', 'Open a course from Courses, then the Modules tab. Give it a week and a title, choose a type, and pick a file — PDF, DOCX or PPTX, up to 10 MB. If none of Notes, Tutorial or Slides fits, choose Other… and name the type yourself; it becomes its own heading in the module outline.'],
                            ['How do I create an assignment?', 'Open the course and go to Assignments. Fill in the title, an optional description, the week, the total marks and the due date, then click Create Assignment. Students can see it straight away.'],
                            ['How do I grade student submissions?', 'Go to the Grades tab inside a course. Each assignment lists every enrolled student with a score box and a feedback box, saved one student at a time. Whatever they handed in is linked under their name, so you can open it without leaving the row. The cohort average appears beside the assignment once there are marks to average.'],
                            ['How do I post an announcement?', 'Open a course and go to Announcements. Enter a title and the message, then post it. Everyone enrolled sees it on the course home page.'],
                        ] as $i => [$q, $a])
                        <div>
                            <button @click="open = open === {{ $i }} ? null : {{ $i }}"
                                    class="w-full flex items-center justify-between px-6 py-4 text-sm font-medium text-slate-800 hover:bg-[var(--surface)] transition-colors text-left">
                                <span>{{ __($q) }}</span>
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0 ml-4 transition-transform"
                                     :class="open === {{ $i }} ? 'rotate-180' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="open === {{ $i }}" x-cloak class="px-6 pb-4 text-sm text-slate-500 leading-relaxed">
                                {{ __($a) }}
                            </div>
                        </div>
                        @endforeach
                    @else
                        @foreach([
                            ['How do I find my courses?', 'Click Courses in the sidebar to see everything you are enrolled in. Star a course to keep it at the top of the list, and use the drawer beside the sidebar to jump straight into one from any screen.'],
                            ['How do I see what an assignment asks for?', 'Open a course, go to Assignments and click the one you want. The page carries the full brief, the due date, what it is marked out of and who set it, with your own submission and any feedback beside it.'],
                            ['How do I hand work in?', 'Open the assignment and upload your file at the bottom of the page: a document, spreadsheet, slide deck, zip or image, up to 10 MB. You can replace it as often as you like until it has been marked, after which it is fixed. Handing in after the deadline still works, and your lecturer will see that it arrived late.'],
                            ['How do I check my grades?', 'Open a course and go to Grades. Every assignment is listed with your score and whatever feedback your lecturer left. Pending means it has not been marked yet.'],
                            ['How do I download course materials?', 'Open a course and go to Modules. Materials are grouped by week and by type, and each one has a Download button.'],
                        ] as $i => [$q, $a])
                        <div>
                            <button @click="open = open === {{ $i }} ? null : {{ $i }}"
                                    class="w-full flex items-center justify-between px-6 py-4 text-sm font-medium text-slate-800 hover:bg-[var(--surface)] transition-colors text-left">
                                <span>{{ __($q) }}</span>
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0 ml-4 transition-transform"
                                     :class="open === {{ $i }} ? 'rotate-180' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="open === {{ $i }}" x-cloak class="px-6 pb-4 text-sm text-slate-500 leading-relaxed">
                                {{ __($a) }}
                            </div>
                        </div>
                        @endforeach
                    @endif
                </div>
            </div>

            {{-- INBOX & CALENDAR --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Chats & Calendar') }}</h3>
                </div>
                <div x-data="{ open: null }" class="divide-y divide-[var(--surface)]">
                    @foreach([
                        ['How do I start a chat?', 'Open Chats in the sidebar and click + New. Choose a direct message or a group, then search for people by name or email address. There is no subject line — type your message and send it.'],
                        ['Can I send a file in a chat?', 'Yes. Use the paperclip beside the message box, or drop a file anywhere on the conversation. Documents and images up to 10 MB.'],
                        ['How do I tidy up my chat list?', 'Archive a conversation to move it out of the main list; it comes back if someone sends a new message. Deleting one clears it from your list only, and the other person keeps their copy. Leaving a group is permanent — nobody can add you back.'],
                        ['How do I use the Calendar?', 'The Calendar shows every assignment due date and class for your courses. Move between months with the arrows, or jump back with Today. You can filter by module or by type, and the panel on the right lists what is coming up.'],
                    ] as $i => [$q, $a])
                    <div>
                        <button @click="open = open === {{ $i }} ? null : {{ $i }}"
                                class="w-full flex items-center justify-between px-6 py-4 text-sm font-medium text-slate-800 hover:bg-[var(--surface)] transition-colors text-left">
                            <span>{{ __($q) }}</span>
                            <svg class="w-4 h-4 text-slate-400 flex-shrink-0 ml-4 transition-transform"
                                 :class="open === {{ $i }} ? 'rotate-180' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open === {{ $i }}" x-cloak class="px-6 pb-4 text-sm text-slate-500 leading-relaxed">
                            {{ __($a) }}
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

        </div>

        {{-- RIGHT: CONTACT & QUICK LINKS --}}
        <div class="space-y-6">

            {{-- CONTACT SUPPORT --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Contact Support') }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">{{ __("Can't find what you're looking for?") }}</p>
                </div>
                <div class="p-5 space-y-4">
                    <a href="mailto:{{ config('tenant.support.email') }}"
                       class="flex items-center gap-3 rounded-lg bg-[var(--surface)] border border-[var(--line)] px-4 py-3 hover:bg-[#D8E3EF] transition-colors group">
                        <div class="w-8 h-8 rounded-md bg-[var(--brand)] flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-700">{{ __('Email Support') }}</p>
                            <p class="text-xs text-slate-400">{{ config('tenant.support.email') }}</p>
                        </div>
                    </a>

                    <a href="tel:{{ config('tenant.support.phone_href') }}"
                       class="flex items-center gap-3 rounded-lg bg-[var(--surface)] border border-[var(--line)] px-4 py-3 hover:bg-[#D8E3EF] transition-colors group">
                        <div class="w-8 h-8 rounded-md bg-[var(--brand)] flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-700">{{ __('Phone Support') }}</p>
                            <p class="text-xs text-slate-400">{{ config('tenant.support.phone') }}</p>
                        </div>
                    </a>

                    @if(filled(config('tenant.support.office')))
                        <div class="flex items-center gap-3 rounded-lg bg-[var(--surface)] border border-[var(--line)] px-4 py-3">
                            <div class="w-8 h-8 rounded-md bg-[var(--brand)] flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-slate-700">{{ __('Location') }}</p>
                                <p class="text-xs text-slate-400">{{ config('tenant.support.office') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- QUICK LINKS --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Quick Links') }}</h3>
                </div>
                <div class="p-3 space-y-1">
                    @php
                        $base = $isLecturer ? '/lecturer' : '';
                        $links = [
                            ['Dashboard',       $base . '/dashboard'],
                            ['My Courses',      $base . '/courses'],
                            ['Chats',           $base . '/inbox'],
                            ['Calendar',        $base . '/calendar'],
                            ['My Profile',      $base . '/account'],
                            ['Change Password', $base . '/account/password'],
                        ];
                    @endphp
                    @foreach($links as [$label, $href])
                        <a href="{{ $href }}"
                           class="flex items-center justify-between px-4 py-2.5 rounded-lg text-sm text-slate-600 hover:bg-[var(--surface)] hover:text-[var(--brand)] transition-colors group">
                            <span>{{ __($label) }}</span>
                            <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-[var(--brand)] transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- SYSTEM INFO --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] p-5">
                <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-400 mb-3">{{ __('System Info') }}</p>
                <div class="space-y-2 text-xs text-slate-500">
                    <div class="flex justify-between">
                        <span class="text-slate-400">{{ __('Platform') }}</span>
                        <span class="font-medium text-slate-700">NOVA E-LMS</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">{{ __('Operated by') }}</span>
                        {{-- Two words. The run-together spelling was a typo
                             that survived because only the footer was ever
                             checked for it. --}}
                        <span class="font-medium text-slate-700">Advancelink Company</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">{{ __('Client') }}</span>
                        <span class="font-medium text-slate-700">{{ config('tenant.name') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">{{ __('Logged in as') }}</span>
                        <span class="font-medium text-slate-700">{{ Auth::user()->roleLabel() }}</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

@endsection