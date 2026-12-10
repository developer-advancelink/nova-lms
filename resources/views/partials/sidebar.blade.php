{{--
    SHARED SIDEBAR — NOVA (navy theme)
    Used by the student, lecturer and admin layouts.

    Expects (pass from the parent layout/controller):
      $role              'lecturer' | 'student' | 'admin'
      $basePath          '/lecturer', '/admin', or '' for student (no trailing slash)
      $courses           Collection of courses for the drawer
                            - lecturer: courses they teach
                            - student:  courses they're enrolled in
                            - admin:    empty (admin manages modules on its own screen)
      $coursesLabel      optional; defaults per role
      $navGroups         optional; ['Group label' => [ item, ... ]] where an item is
                            ['label' => 'Dashboard', 'icon' => 'dashboard', 'href' => '/x', 'active' => bool]
                            or ['label' => 'Courses', 'icon' => 'modules', 'drawer' => 'openCourses', 'active' => bool]
                         A link item may also carry 'badge' => int; anything
                         above zero draws a count on the right of the row.
      $unreadChats       supplied by a view composer, not by the caller
                         Defaults below reproduce the original student/lecturer nav exactly.
                         'icon' names a glyph in partials/icon.blade.php; an item
                         without one still renders, just without a glyph.
      $showCoursesDrawer optional; false hides the slide-out course drawer (admin)
--}}
@php
    $route = request()->path();
    $basePath = $basePath ?? '';
    $coursesLabel = $coursesLabel ?? ($role === 'lecturer' ? 'My Courses' : 'Enrolled');
    $showCoursesDrawer = $showCoursesDrawer ?? true;

    $isActive = fn ($path) => $route === ltrim("{$basePath}/{$path}", '/');
    $isSection = fn ($needle) => str_contains($route, $needle);

    // Three states, not two: the row itself, and the glyph, which goes gold
    // on the current page so the eye has something to land on besides a
    // slightly lighter rectangle.
    $navItem = fn ($active) => $active
        ? 'bg-shell-active text-white font-medium'
        : 'text-shell-fg hover:text-white hover:bg-shell-hover';

    $navGlyph = fn ($active) => $active
        ? 'text-[var(--accent)]'
        : 'text-shell-dim group-hover:text-shell-fg';

    $navGroups = $navGroups ?? [
        'General' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'href' => "{$basePath}/dashboard", 'active' => $isActive('dashboard')],
            ['label' => 'Courses',   'icon' => 'modules',   'drawer' => 'openCourses',         'active' => $isSection('courses')],
            ['label' => 'Calendar',  'icon' => 'calendar',  'href' => "{$basePath}/calendar",  'active' => $isActive('calendar')],
            // The count comes from a composer on this partial, so every
            // screen carries it and no controller has to know about it.
            ['label' => 'Chats',     'icon' => 'chats',     'href' => "{$basePath}/inbox",     'active' => $isActive('inbox'), 'badge' => $unreadChats ?? 0],

            // A counsellor's caseload. Only for the one or two accounts that
            // have it -- for every other lecturer these would be three dead
            // rows in a rail they share.
            ...(Auth::user()->isCounsellor() && config('tenant.features.profiling', false)
                ? [['label' => 'Caseload', 'icon' => 'profile', 'href' => route('profiling.caseload'), 'active' => $isSection('caseload')]]
                : []),
        ],
        'System' => [
            // Links straight to the profile page, which now carries the
            // password form too — so there is nothing left for a drawer to
            // disambiguate.
            ['label' => 'Profile', 'icon' => 'profile', 'href' => "{$basePath}/account", 'active' => $isSection('account')],

            // Only where the institution runs profiling, and only for the
            // person whose profile it is. A lecturer reaches a student's
            // through the module roster, which is where they know who they
            // are looking for; a standing link in their own rail would be a
            // list of people to go and read.
            ...($role === 'student' && config('tenant.features.profiling', false)
                ? [['label' => 'My results', 'icon' => 'profile', 'href' => route('profiling.results'), 'active' => $isSection('profiling')]]
                : []),

            ['label' => 'Help',    'icon' => 'help',    'href' => "{$basePath}/help",    'active' => $isActive('help')],
        ],
    ];
@endphp

{{-- Off-canvas below lg, pinned open from lg up. navOpen comes from the shell
     scope in layouts/app.blade.php. --}}
<aside
    x-data="{ openCourses: false }"
    :class="navOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed top-0 left-0 h-screen w-56 bg-shell flex flex-col z-50
           transition-transform duration-200 ease-out -translate-x-full lg:translate-x-0"
>

    {{-- LOGO --}}
    {{-- h-16 matches the topbar beside it, so the rule under each lines up. --}}
    <div class="h-16 flex items-center gap-3 px-5 border-b border-shell-line">
        <a href="{{ $basePath ?: '' }}/dashboard" class="flex items-center gap-3 min-w-0 flex-1">
            {{-- A sliver of the brand gold. The wordmark alone gave the one
                 permanent fixture on screen nothing but grey. --}}
            <span class="w-1 h-8 rounded-full bg-[var(--accent)] flex-shrink-0"></span>
            <span class="min-w-0">
                <span class="block text-lg font-semibold tracking-[0.15em] text-white leading-none">NOVA</span>
                <span class="block text-[8px] tracking-[0.18em] uppercase text-shell-fg mt-1 leading-tight">
                    Networked Online Virtual Academy
                </span>
            </span>
        </a>

        {{-- Below lg the sidebar covers the page, and the only ways out were
             the backdrop and the Escape key — neither of which announces
             itself. --}}
        <button type="button"
                @click="navOpen = false"
                aria-label="{{ __('Close navigation') }}"
                class="lg:hidden -mr-1 rounded-lg p-1.5 text-shell-fg hover:text-white hover:bg-shell-hover transition-colors flex-shrink-0">
            @include('partials.icon', ['name' => 'close', 'class' => 'w-4 h-4'])
        </button>
    </div>

    {{-- NAVIGATION --}}
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">

        @foreach($navGroups as $groupLabel => $items)
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] px-3 mb-2 text-shell-dim">
                    {{ __($groupLabel) }}
                </p>
                <div class="space-y-1">

                    @foreach($items as $item)
                        @php $isOn = $item['active'] ?? false; @endphp

                        @if(isset($item['drawer']))
                            <button
                                @click="{{ $item['drawer'] }} = true"
                                class="group relative w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left text-sm transition-colors {{ $navItem($isOn) }}">
                                @include('partials.sidebar-marker', ['on' => $isOn])
                                @isset($item['icon'])
                                    <span class="flex-shrink-0 transition-colors {{ $navGlyph($isOn) }}">
                                        @include('partials.icon', ['name' => $item['icon'], 'class' => 'w-[18px] h-[18px]'])
                                    </span>
                                @endisset
                                <span class="flex-1">{{ __($item['label']) }}</span>
                                {{-- This one opens a panel rather than going
                                     somewhere, which nothing used to say. --}}
                                <span class="flex-shrink-0 text-shell-dim group-hover:text-shell-fg transition-colors">
                                    @include('partials.icon', ['name' => 'chevron', 'class' => 'w-3.5 h-3.5'])
                                </span>
                            </button>
                        @else
                            {{-- Closing navOpen matters on phones: without it the
                                 sidebar stays over the page it just navigated to. --}}
                            <a href="{{ $item['href'] }}"
                               @click="navOpen = false"
                               @if($isOn) aria-current="page" @endif
                               class="group relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ $navItem($isOn) }}">
                                @include('partials.sidebar-marker', ['on' => $isOn])
                                @isset($item['icon'])
                                    <span class="flex-shrink-0 transition-colors {{ $navGlyph($isOn) }}">
                                        @include('partials.icon', ['name' => $item['icon'], 'class' => 'w-[18px] h-[18px]'])
                                    </span>
                                @endisset
                                <span>{{ __($item['label']) }}</span>

                                {{-- Unread, in the accent this theme already
                                     uses for the row you are on — so it reads
                                     as something waiting rather than as one
                                     more piece of decoration on the rail. It
                                     is rendered with the page, so it is right
                                     as of the last load rather than live. --}}
                                @if(($item['badge'] ?? 0) > 0)
                                    <span class="ml-auto flex-shrink-0 rounded-full bg-[var(--accent)] text-[var(--ink)]
                                                 text-[11px] font-semibold leading-none min-w-[1.25rem] text-center px-1.5 py-1"
                                          aria-label="{{ trans_choice(':count unread message|:count unread messages', $item['badge'], ['count' => $item['badge']]) }}">
                                        {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endif
                    @endforeach

                </div>
            </div>
        @endforeach

    </nav>

    {{-- USER SECTION --}}
    <div class="border-t border-shell-line p-3 space-y-1">

        {{-- The name card links to the profile. It was the one thing on the
             sidebar that looked like a control and was not. --}}
        <a href="{{ $basePath ?: '' }}/account"
           @click="navOpen = false"
           class="group rounded-lg p-3 flex items-center gap-3 bg-shell-hover hover:bg-shell-active transition-colors">
            @include('partials.avatar', ['user' => Auth::user(), 'class' => 'w-9 h-9 rounded-lg'])
            <span class="min-w-0">
                <span class="block text-sm font-medium text-white truncate">{{ Auth::user()->name }}</span>
                <span class="block text-xs text-shell-fg truncate">{{ Auth::user()->roleLabel() }}</span>
            </span>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="group w-full flex items-center gap-3 text-xs font-medium rounded-lg px-3 py-2.5 transition-colors text-shell-fg hover:text-white hover:bg-shell-hover">
                <span class="flex-shrink-0 text-shell-dim group-hover:text-shell-fg transition-colors">
                    @include('partials.icon', ['name' => 'logout', 'class' => 'w-[18px] h-[18px]'])
                </span>
                <span>{{ __('Log out') }}</span>
            </button>
        </form>

    </div>

    {{-- COURSES DRAWER --}}
    @if($showCoursesDrawer)
    {{-- Sits beside the sidebar from lg up; on a phone there is no room for
         that, so it covers the screen instead. --}}
    <div
        x-cloak
        x-show="openCourses"
        x-transition
        class="fixed inset-y-0 left-0 w-full sm:w-80 lg:left-56 h-screen bg-[var(--surface)] shadow-xl z-[9999]"
    >

        <div class="flex items-center justify-between px-5 h-16 border-b border-[var(--line)]">
            <h2 class="font-semibold text-slate-900">{{ __('Courses') }}</h2>
            <button @click="openCourses = false"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-[var(--line)] hover:text-slate-700 transition-colors">
                @include('partials.icon', ['name' => 'close', 'class' => 'w-4 h-4'])
            </button>
        </div>

        <div class="p-5 space-y-5 text-sm">

            <a href="{{ $basePath }}/courses"
               class="block rounded-lg bg-white border border-[var(--line)] px-4 py-3 font-medium text-[var(--brand)] hover:bg-[#F0F4F8] transition-colors">
                {{ __('All courses') }}
            </a>

            <div>
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-widest mb-2">{{ __($coursesLabel) }}</p>

                @forelse(($courses ?? collect()) as $course)
                    <a href="{{ $basePath }}/courses/{{ $course->id }}"
                       @click="navOpen = false"
                       class="block rounded-lg bg-white border border-[var(--line)] px-4 py-3 mb-2 last:mb-0 hover:bg-[#F0F4F8] transition-colors">
                        <p class="font-medium text-slate-800">{{ $course->code }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $course->name }}</p>
                    </a>
                @empty
                    <p class="text-xs text-slate-400">
                        {{ $role === 'lecturer' ? __('No courses assigned yet.') : __('No enrolled courses yet.') }}
                    </p>
                @endforelse
            </div>

        </div>

    </div>
    @endif

</aside>
