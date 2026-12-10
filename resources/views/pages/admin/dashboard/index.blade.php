@extends('layouts.app')

@section('title', __('Admin Dashboard'))
@section('page-title', __('Dashboard'))

@section('content')

{{-- Three dashboards behind one URL. A system admin runs the system and reads
     totals; the other two run departments and work in them. The split is made
     in DashboardController, which passes a different set of bindings for each.

     The two that run departments are built the same way on purpose — greeting
     and the things you create, then the counts as ways in, then a queue of
     what is waiting on you — because they are the same job at two widths. --}}
<div class="space-y-6">

    @include('pages.admin._flash')

    @if($overseesEverything)

        {{-- ============== CENTRAL ADMIN ============== --}}

        @php
            // Three kinds of gap, one queue. An account with no department is
            // listed only there and not again below, so the total counts
            // problems rather than rows.
            $waiting = $unassigned->count() + $emptyModules->count() + $idleAccounts->count();
        @endphp

        {{-- One grid for the whole screen, rather than three full-width
             bands stacked up. Uncapped, four stat cards across the page
             came out 430px each to hold one number and one word; in a
             two-thirds column they are the size they were drawn for, and
             the shortcuts become a rail beside the work instead of a
             fourth band under it. --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 2xl:grid-cols-4 gap-4 xl:gap-6 items-start">

            <div class="xl:col-span-2 2xl:col-span-3 space-y-6">
        {{-- WHO YOU ARE, AND THE TWO THINGS YOU MAKE MOST --}}
        <div class="rounded-2xl bg-white border border-[var(--line)] p-6 flex flex-wrap items-start justify-between gap-4">
            <div class="flex-1 min-w-[18rem]">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-semibold text-slate-900">{{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}</h2>
                    @php $scope = \App\Enums\AdminScope::AllDepartments; @endphp
                    <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $scope->pillClasses() }}">
                        {{ $scope->shortLabel() }}
                    </span>
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    {{-- One sentence with placeholders rather than six
                         fragments around five expressions: a translator
                         needs the whole clause to put it in Malay order,
                         and Str::plural only knows English. --}}
                    {{ __('You run every department — :accounts accounts and :modules across :count of them.', [
                        'accounts' => $totals['users'],
                        'modules' => trans_choice(':count module|:count modules', $totals['modules'], ['count' => $totals['modules']]),
                        'count' => count($departments),
                    ]) }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('admin.users.create') }}"
                   class="rounded-lg bg-[var(--accent)] text-[var(--ink)] text-sm font-semibold px-4 py-2 hover:bg-[var(--accent-hover)] transition-colors">
                    {{ __('New account') }}
                </a>
                <a href="{{ route('admin.courses.create') }}"
                   class="rounded-lg border border-[var(--line)] text-[var(--brand)] text-sm font-medium px-4 py-2 hover:bg-[var(--surface)] transition-colors">
                    {{ __('New module') }}
                </a>
            </div>
        </div>

        {{-- THE DEPARTMENTS, EACH FIGURE A WAY IN --}}
        <div>
            <p class="text-xs font-semibold text-slate-200 uppercase tracking-widest mb-3">{{ __('Departments') }}</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($departments as $row)
                    @php $dept = $row['department']; @endphp
                    <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                        <div class="h-2 {{ $dept->stripeClasses() }}"></div>
                        <div class="p-5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $dept->pillClasses() }}">
                                    {{ $dept->value }}
                                </span>
                                <p class="font-semibold text-slate-900 mt-3">{{ $dept->label() }}</p>
                            </div>
                            <p class="text-xs text-slate-400 flex-shrink-0">
                                {{ $row['admins'] }} {{ Str::plural('admin', $row['admins']) }}
                            </p>
                        </div>

                        {{-- Each figure opens the list it counts, narrowed to
                             this department. The pair of buttons that used to
                             sit under the card could only reach the whole
                             list, which is a wider answer than the question
                             the number asks. --}}
                        <div class="flex items-stretch border-t border-[var(--surface)] divide-x divide-[var(--surface)]">
                            @foreach([
                                ['label' => 'Lecturers', 'value' => $row['lecturers'], 'href' => route('admin.users.index', ['department' => $dept->value, 'role' => 'lecturer'])],
                                ['label' => 'Students',  'value' => $row['students'],  'href' => route('admin.users.index', ['department' => $dept->value, 'role' => 'student'])],
                                ['label' => 'Modules',   'value' => $row['modules'],   'href' => route('admin.courses.index', ['department' => $dept->value])],
                            ] as $cell)
                                <a href="{{ $cell['href'] }}"
                                   aria-label="{{ __(':count :label in :department', ['count' => $cell['value'], 'label' => Str::lower(__($cell['label'])), 'department' => $dept->value]) }}"
                                   class="flex-1 px-5 py-3 text-center hover:bg-[var(--surface)] transition-colors">
                                    <p class="text-lg font-semibold text-slate-900">{{ $cell['value'] }}</p>
                                    <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-0.5">{{ __($cell['label']) }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>


            {{-- ANYTHING WAITING ON YOU, IN EITHER DEPARTMENT --}}
            <div class="space-y-4">

                <div class="flex items-center gap-2">
                    <p class="text-xs font-semibold text-slate-200 uppercase tracking-widest">{{ __('Needs your attention') }}</p>
                    @if($waiting > 0)
                        <span class="text-[11px] font-semibold rounded-full px-2 py-0.5 bg-[var(--accent)] text-[var(--ink)]">
                            {{ $waiting }}
                        </span>
                    @endif
                </div>

                @if($waiting === 0)
                    <div class="rounded-2xl bg-white border border-[var(--line)] p-6 flex items-start gap-4">
                        <span class="rounded-lg bg-emerald-50 p-2 text-emerald-600 flex-shrink-0">
                            @include('partials.icon', ['name' => 'check'])
                        </span>
                        <div>
                            <h3 class="font-semibold text-slate-900">{{ __('Nothing is waiting on you') }}</h3>
                            <p class="text-sm text-slate-500 mt-1">
                                {{ __('Every account has a department, every module has students on it, and every student is on a module. Anything that needs doing will appear here.') }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- ACCOUNTS THAT BELONG NOWHERE — first, because an account
                     with no department can see nothing at all, and only this
                     admin and the system admin can give it one. --}}
                @if($unassigned->isNotEmpty())
                    <div class="rounded-2xl bg-white border border-amber-200 overflow-hidden">
                        @include('partials.attention-panel-header', [
                            'title' => 'Accounts without a department',
                            'hint'  => 'These users cannot see anything until a department is assigned.',
                            'count' => $unassigned->count(),
                        ])
                        <div class="divide-y divide-[var(--surface)]">
                            @foreach($unassigned as $person)
                                <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $person->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $person->email }}</p>
                                    </div>
                                    <div class="flex items-center gap-3 flex-shrink-0">
                                        <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $person->rolePillClasses() }}">
                                            {{ ucfirst($person->role) }}
                                        </span>
                                        <a href="{{ route('admin.users.edit', $person) }}"
                                           class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
                                            {{ __('Assign') }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- MODULES WITH NOBODY ON THEM --}}
                @if($emptyModules->isNotEmpty())
                    <div class="rounded-2xl bg-white border border-amber-200 overflow-hidden">
                        @include('partials.attention-panel-header', [
                            'title' => 'Modules with no students',
                            'hint'  => 'Nobody is enrolled yet, so nobody can see them.',
                            'count' => $emptyModules->count(),
                        ])
                        <div class="divide-y divide-[var(--surface)]">
                            @foreach($emptyModules as $course)
                                <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $course->code }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $course->name }}</p>
                                    </div>
                                    <div class="flex items-center gap-3 flex-shrink-0">
                                        {{-- The pill earns its place here and
                                             not on a department admin's copy
                                             of this panel: this list spans
                                             both, so the row has to say which
                                             one it is talking about. --}}
                                        @if($courseDept = $course->departmentEnum())
                                            <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $courseDept->pillClasses() }}">
                                                {{ $courseDept->value }}
                                            </span>
                                        @endif
                                        <a href="{{ route('admin.courses.show', $course) }}"
                                           class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
                                            {{ __('Enrol students') }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- STUDENTS ON NO MODULE --}}
                @if($idleAccounts->isNotEmpty())
                    <div class="rounded-2xl bg-white border border-amber-200 overflow-hidden">
                        @include('partials.attention-panel-header', [
                            'title' => 'Students not enrolled in anything',
                            'hint'  => 'They can sign in, but there is nothing for them to see yet.',
                            'count' => $idleAccounts->count(),
                        ])
                        <div class="divide-y divide-[var(--surface)]">
                            @foreach($idleAccounts as $person)
                                <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $person->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $person->email }}</p>
                                    </div>
                                    <div class="flex items-center gap-3 flex-shrink-0">
                                        @if($personDept = $person->departmentEnum())
                                            <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $personDept->pillClasses() }}">
                                                {{ $personDept->value }}
                                            </span>
                                        @endif
                                        {{-- Narrowed to their department: the
                                             whole module list would offer this
                                             admin modules the student cannot
                                             be put on. --}}
                                        <a href="{{ route('admin.courses.index', ['department' => $person->department]) }}"
                                           class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-white transition-colors">
                                            {{ __('Find a module') }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>

            </div>

            @include('partials.admin-shortcuts')

        </div>

    @elseif($isSuperAdmin)

        {{-- ================= SYSTEM ADMIN ================= --}}

        <div class="rounded-2xl bg-white border border-[var(--line)] p-6">
            <h2 class="text-xl font-semibold text-slate-900">{{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}</h2>
            <p class="text-sm text-slate-500 mt-1">
                {{ __('You administer NOVA itself — :admins across :departments departments, :accounts accounts and :modules modules in total.', [
                    'admins' => trans_choice(':count admin account|:count admin accounts', $totals['admins'], ['count' => $totals['admins']]),
                    'departments' => count($departments),
                    'accounts' => $totals['users'],
                    'modules' => $totals['modules'],
                ]) }}
            </p>
            <p class="text-xs text-slate-400 mt-2">
                {{ __('Departments are run by their own admins. You appoint them; their people and modules are theirs.') }}
            </p>
        </div>

        {{-- DEPARTMENT HEALTH — counts only, no way in --}}
        <div>
            <p class="text-xs font-semibold text-slate-200 uppercase tracking-widest mb-3">{{ __('Departments') }}</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($departments as $row)
                    @php $dept = $row['department']; @endphp
                    <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                        <div class="h-2 {{ $dept->stripeClasses() }}"></div>
                        <div class="p-5">
                            <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $dept->pillClasses() }}">
                                {{ $dept->value }}
                            </span>
                            <p class="font-semibold text-slate-900 mt-3">{{ $dept->label() }}</p>

                            {{-- The one thing only this screen can reveal. --}}
                            @if($row['admins'] === 0)
                                <p class="mt-2 text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                                    {{ __('No admin is running this department. Appoint one below.') }}
                                </p>
                            @else
                                <p class="mt-2 text-xs text-slate-400">
                                    {{ $row['admins'] }} {{ Str::plural('admin', $row['admins']) }}
                                </p>
                            @endif
                        </div>
                        <div class="flex items-center border-t border-[var(--surface)] divide-x divide-[var(--surface)]">
                            <div class="flex-1 px-5 py-3 text-center">
                                <p class="text-lg font-semibold text-slate-900">{{ $row['lecturers'] }}</p>
                                <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-0.5">{{ __('Lecturers') }}</p>
                            </div>
                            <div class="flex-1 px-5 py-3 text-center">
                                <p class="text-lg font-semibold text-slate-900">{{ $row['students'] }}</p>
                                <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-0.5">{{ __('Students') }}</p>
                            </div>
                            <div class="flex-1 px-5 py-3 text-center">
                                <p class="text-lg font-semibold text-slate-900">{{ $row['modules'] }}</p>
                                <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-0.5">{{ __('Modules') }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- THE ADMIN ROSTER — this is the super admin's actual work --}}
        <div class="rounded-2xl bg-white border border-[var(--line)] overflow-x-auto">
            <div class="px-6 py-4 border-b border-[var(--surface)] flex flex-wrap gap-3 justify-between items-center">
                <div>
                    <h3 class="font-semibold text-slate-900">{{ __('Administrators') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('Who runs what. The only accounts you manage.') }}</p>
                </div>
                <a href="{{ route('admin.users.create') }}"
                   class="rounded-lg bg-[var(--brand)] text-white text-xs font-medium px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors flex-shrink-0">
                    + Appoint an admin
                </a>
            </div>
            <div class="divide-y divide-[var(--surface)]">
                @foreach($admins as $person)
                    <div class="grid grid-cols-12 min-w-[620px] px-6 py-4 items-center text-sm hover:bg-[var(--surface)] transition-colors">
                        <div class="col-span-4 font-medium text-slate-800">
                            {{ $person->name }}
                            @if($person->is(Auth::user()))
                                <span class="text-xs text-slate-400">(you)</span>
                            @endif
                        </div>
                        <div class="col-span-4 text-slate-500 truncate">{{ $person->email }}</div>
                        <div class="col-span-2">
                            @if($person->departmentEnum())
                                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $person->departmentEnum()->pillClasses() }}">
                                    {{ $person->department }}
                                </span>
                            @else
                                {{-- Two kinds of admin belong to no department:
                                     the system admin and the one who runs them
                                     all. The scope says which. --}}
                                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $person->adminScope()?->pillClasses() ?? 'bg-[var(--surface)] text-slate-600' }}">
                                    {{ $person->adminScope()?->shortLabel() ?? 'System' }}
                                </span>
                            @endif
                        </div>
                        <div class="col-span-2 flex justify-end">
                            <a href="{{ route('admin.users.edit', $person) }}"
                               class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-white transition-colors">
                                {{ __('Edit') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    @else

        {{-- ================= DEPARTMENT ADMIN =================
             The same shape as the central admin's above, one department wide.

             Written for a department admin as such, not for SPT: SPT and PE
             do the same job, and the department each one runs is already the
             only thing their queries return. --}}

        @php
            // Both panels answer one question — is anything in this department
            // unreachable? — so they are counted as a single queue and the
            // heading says how long it is before the admin starts scrolling.
            $waiting = $emptyModules->count() + $idleAccounts->count();
        @endphp

        {{-- One grid for the whole screen, rather than three full-width
             bands stacked up. Uncapped, four stat cards across the page
             came out 430px each to hold one number and one word; in a
             two-thirds column they are the size they were drawn for, and
             the shortcuts become a rail beside the work instead of a
             fourth band under it. --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 2xl:grid-cols-4 gap-4 xl:gap-6 items-start">

            <div class="xl:col-span-2 2xl:col-span-3 space-y-6">
        {{-- WHO YOU ARE, AND THE TWO THINGS YOU MAKE MOST --}}
        <div class="rounded-2xl bg-white border border-[var(--line)] p-6 flex flex-wrap items-start justify-between gap-4">
            {{-- flex-1 rather than auto width, or the sentence below claims
                 the whole row and pushes the buttons onto a line of their
                 own; min-w keeps that wrap for phones, where it is right. --}}
            <div class="flex-1 min-w-[18rem]">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-semibold text-slate-900">{{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}</h2>
                    @if($department)
                        <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $department->pillClasses() }}">
                            {{ $department->value }}
                        </span>
                    @endif
                </div>
                {{-- The counts were read out here and then again in the tiles
                     below. Said once now, in the tiles, which is also where
                     they are clickable; this line says what the job is. --}}
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('You run :department — its people, its modules and its announcements. The other department is run by its own admin.', [
                        'department' => $department?->label() ?? __('your department'),
                    ]) }}
                </p>
            </div>

            {{-- These sat at the foot of the page, under a list of
                 unpredictable length, so the two things an admin creates most
                 moved further down the screen the more work there was. --}}
            <div class="flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('admin.users.create') }}"
                   class="rounded-lg bg-[var(--accent)] text-[var(--ink)] text-sm font-semibold px-4 py-2 hover:bg-[var(--accent-hover)] transition-colors">
                    {{ __('New account') }}
                </a>
                <a href="{{ route('admin.courses.create') }}"
                   class="rounded-lg border border-[var(--line)] text-[var(--brand)] text-sm font-medium px-4 py-2 hover:bg-[var(--surface)] transition-colors">
                    {{ __('New module') }}
                </a>
            </div>
        </div>

        {{-- THE COUNTS, EACH ONE A WAY IN --}}
        <div class="grid grid-cols-2 2xl:grid-cols-4 gap-4">
            @foreach([
                ['label' => 'Students',  'value' => $stats['students'],  'icon' => 'students',  'href' => route('admin.users.index', ['role' => 'student'])],
                ['label' => 'Lecturers', 'value' => $stats['lecturers'], 'icon' => 'lecturers', 'href' => route('admin.users.index', ['role' => 'lecturer'])],
                ['label' => 'Modules',   'value' => $stats['modules'],   'icon' => 'modules',   'href' => route('admin.courses.index')],
                ['label' => 'Admins',    'value' => $stats['admins'],    'icon' => 'admins',    'href' => route('admin.users.index', ['role' => 'admin'])],
            ] as $stat)
                {{-- A number you cannot click is a dead end, and each of these
                     has an obvious list behind it: the first thing you want
                     after reading "10 students" is the ten students. --}}
                {{-- Labelled, because read aloud the tile is otherwise a bare
                     number followed by a word in a separate paragraph. The
                     heading above it stays plural whatever the count, so the
                     singular is made here rather than taken from it. --}}
                <a href="{{ $stat['href'] }}"
                   aria-label="{{ __(':count :label', ['count' => $stat['value'], 'label' => Str::lower(__($stat['label']))]) }}"
                   class="group rounded-2xl bg-white border border-[var(--line)] p-5 flex items-start justify-between gap-3
                          hover:border-[var(--brand)] hover:shadow-[0_6px_16px_-8px_rgba(15,27,45,0.25)] transition-all">
                    <div class="min-w-0">
                        <p class="text-2xl font-semibold text-slate-900">{{ $stat['value'] }}</p>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-1">{{ __($stat['label']) }}</p>
                    </div>
                    <span class="rounded-lg bg-[var(--surface)] p-2 text-[var(--brand)] flex-shrink-0 group-hover:bg-[var(--brand)] group-hover:text-white transition-colors">
                        @include('partials.icon', ['name' => $stat['icon']])
                    </span>
                </a>
            @endforeach
        </div>


            {{-- ANYTHING WAITING ON YOU --}}
            <div class="space-y-4">

                <div class="flex items-center gap-2">
                    <p class="text-xs font-semibold text-slate-200 uppercase tracking-widest">{{ __('Needs your attention') }}</p>
                    @if($waiting > 0)
                        <span class="text-[11px] font-semibold rounded-full px-2 py-0.5 bg-[var(--accent)] text-[var(--ink)]">
                            {{ $waiting }}
                        </span>
                    @endif
                </div>

                @if($waiting === 0)
                    {{-- A screen with nothing on it cannot be told apart from
                         one that has not finished loading. This says the
                         checks ran and came back clean. --}}
                    <div class="rounded-2xl bg-white border border-[var(--line)] p-6 flex items-start gap-4">
                        <span class="rounded-lg bg-emerald-50 p-2 text-emerald-600 flex-shrink-0">
                            @include('partials.icon', ['name' => 'check'])
                        </span>
                        <div>
                            <h3 class="font-semibold text-slate-900">{{ __('Nothing is waiting on you') }}</h3>
                            <p class="text-sm text-slate-500 mt-1">
                                {{ __('Every module has students on it, and every student is on a module. Anything that needs doing will appear here.') }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- MODULES WITH NOBODY ON THEM --}}
                @if($emptyModules->isNotEmpty())
                    <div class="rounded-2xl bg-white border border-amber-200 overflow-hidden">
                        @include('partials.attention-panel-header', [
                            'title' => 'Modules with no students',
                            'hint'  => 'Nobody is enrolled yet, so nobody can see them.',
                            'count' => $emptyModules->count(),
                        ])
                        <div class="divide-y divide-[var(--surface)]">
                            @foreach($emptyModules as $course)
                                <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $course->code }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $course->name }}</p>
                                    </div>
                                    <a href="{{ route('admin.courses.show', $course) }}"
                                       class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors flex-shrink-0">
                                        {{ __('Enrol students') }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- STUDENTS ON NO MODULE --}}
                @if($idleAccounts->isNotEmpty())
                    <div class="rounded-2xl bg-white border border-amber-200 overflow-hidden">
                        @include('partials.attention-panel-header', [
                            'title' => 'Students not enrolled in anything',
                            'hint'  => 'They can sign in, but there is nothing for them to see yet.',
                            'count' => $idleAccounts->count(),
                        ])
                        <div class="divide-y divide-[var(--surface)]">
                            @foreach($idleAccounts as $person)
                                <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $person->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $person->email }}</p>
                                    </div>
                                    <a href="{{ route('admin.courses.index') }}"
                                       class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-white transition-colors flex-shrink-0">
                                        {{ __('Find a module') }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>

            </div>

            @include('partials.admin-shortcuts')

        </div>

    @endif

</div>
@endsection
