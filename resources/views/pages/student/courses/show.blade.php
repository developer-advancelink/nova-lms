@extends('layouts.app')

@section('title', $course->name)
@section('page-title', $course->name)

@section('content')

@php $section = request('section', 'home'); @endphp

<div class="flex gap-6">

    {{-- COURSE NAV --}}
    <div class="w-52 flex-shrink-0 space-y-3">

        {{-- COURSE IDENTITY CARD --}}
        <div class="rounded-2xl bg-[var(--brand)] p-4 text-white">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-[#7C9EC0] mb-1">{{ $course->code }}</p>
            <p class="text-sm font-semibold leading-snug">{{ $course->name }}</p>
            <div class="mt-3 pt-3 border-t border-[#26527A]">
                <p class="text-[10px] uppercase tracking-wide text-[#7C9EC0] mb-0.5">{{ __('Lecturer') }}</p>
                <p class="text-xs font-medium text-white">{{ $course->lecturer->name }}</p>
            </div>
        </div>

        {{-- NAV LINKS --}}
        <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
            @php
                $navLinks = [
                    'home'          => ['label' => 'Home',          'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />'],
                    'modules'       => ['label' => 'Modules',       'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />'],
                    'assignments'   => ['label' => 'Assignments',   'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />'],
                    'announcements' => ['label' => 'Announcements', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />'],
                    'grades'        => ['label' => 'Grades',        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />'],
                    'people'        => ['label' => 'People',        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />'],
                ];
            @endphp

            @foreach($navLinks as $key => $nav)
                <a href="?section={{ $key }}"
                   class="flex items-center gap-3 px-4 py-3 text-sm transition-colors
                   {{ !$loop->last ? 'border-b border-[var(--surface)]' : '' }}
                   {{ $section === $key
                       ? 'bg-[var(--surface)] text-[var(--brand)] font-semibold'
                       : 'text-slate-600 hover:bg-[var(--surface)] hover:text-slate-900' }}">
                    <svg class="w-4 h-4 flex-shrink-0 {{ $section === $key ? 'text-[var(--brand)]' : 'text-slate-400' }}"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        {!! $nav['icon'] !!}
                    </svg>
                    {{ __($nav['label']) }}
                </a>
            @endforeach
        </div>

    </div>

    {{-- MAIN CONTENT --}}
    <div class="flex-1 space-y-6">

        {{-- HOME --}}
        @if($section === 'home')

            {{-- RECENT ANNOUNCEMENTS --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center justify-between">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Announcements') }}</h3>
                    <a href="?section=announcements" class="text-xs font-medium text-[var(--brand)] hover:underline">{{ __('View all') }}</a>
                </div>
                <div class="divide-y divide-[var(--surface)]">
                    @forelse($course->announcements->take(2) as $announcement)
                        {{-- The audience badge is redundant inside a module. --}}
                        @include('partials.announcement-card', ['announcement' => $announcement, 'showAudience' => false])
                    @empty
                        <p class="px-6 py-6 text-sm text-slate-400">{{ __('No announcements yet.') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- UPCOMING ASSIGNMENTS --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center justify-between">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Assignments') }}</h3>
                    <a href="?section=assignments" class="text-xs font-medium text-[var(--brand)] hover:underline">{{ __('View all') }}</a>
                </div>
                {{-- Newest first, so what the lecturer just set is what a
                     student lands on. The assignments tab stays in the
                     module's own order, which is where the full picture is. --}}
                <div class="divide-y divide-[var(--surface)]">
                    @forelse($course->assignments->sortByDesc('created_at')->take(3) as $assignment)
                        {{-- Same destination as the Assignments tab's rows,
                             so the two summaries of one thing do not lead
                             to different places. --}}
                        <a href="{{ route('student.assignments.show', [$course, $assignment]) }}"
                           class="group px-6 py-3 flex flex-wrap gap-2 items-center justify-between text-sm hover:bg-[var(--surface)] transition-colors">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-800 group-hover:text-[var(--brand)] transition-colors">
                                    {{ $assignment->title }}
                                </p>
                                <p class="text-xs text-slate-400 mt-0.5">{{ __('Due :date', ['date' => $assignment->due_date->format('d M Y')]) }}</p>
                            </div>

                            {{-- The badge used to read the clock alone, so work
                                 already handed in still said "Closed". --}}
                            @include('partials.assignment-status', [
                                'assignment' => $assignment,
                                'submission' => $mySubmissions->get($assignment->id),
                            ])
                        </a>
                    @empty
                        <div class="px-6 py-8 text-sm text-slate-400 text-center">{{ __('No assignments yet.') }}</div>
                    @endforelse
                </div>
            </div>

        {{-- MODULES — weeks in teaching order, each split by type.
             Built by App\Support\ModuleOutline, the same structure the
             lecturer's module tab renders, so a student sees the module laid
             out the way it was taught rather than as one flat upload list. --}}
        @elseif($section === 'modules')

            @php
                $totalItems = collect($outline)->flatten(2)->count();
            @endphp

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Module Outline') }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ count($outline) }} {{ Str::plural('week', count($outline)) }} ·
                        {{ $totalItems }} {{ Str::plural('item', $totalItems) }}
                    </p>
                </div>

                @forelse($outline as $week => $types)
                    <div class="border-b border-[var(--line)] last:border-b-0">

                        <div class="px-6 py-3 bg-[var(--brand)] flex items-center justify-between gap-3">
                            <h4 class="text-xs font-semibold text-white uppercase tracking-widest">{{ \App\Support\ModuleOutline::weekLabel($week) }}</h4>
                            <span class="text-[10px] text-[#A8B3C4] flex-shrink-0">
                                {{ collect($types)->flatten(1)->count() }}
                                {{ Str::plural('item', collect($types)->flatten(1)->count()) }}
                            </span>
                        </div>

                        @foreach($types as $type => $items)
                            <div class="px-6 py-2 bg-[var(--surface)] border-y border-[var(--line)] flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full
                                    {{ $type === 'assignment' ? 'bg-amber-500' : ($type === 'slides' ? 'bg-sky-500' : ($type === 'tutorial' ? 'bg-violet-500' : 'bg-slate-400')) }}"></span>
                                <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-widest">
                                    {{ \App\Support\ModuleOutline::label($type) }}
                                </p>
                                <span class="text-[11px] text-slate-400">{{ count($items) }}</span>
                            </div>

                            <ul class="divide-y divide-[var(--surface)]">
                                @foreach($items as $item)
                                    @php
                                        $m = $item->model;
                                        $submission = $item->kind === 'assignment'
                                            ? $mySubmissions->get($m->id)
                                            : null;
                                    @endphp
                                    <li class="px-6 py-4 flex flex-wrap gap-3 justify-between items-center text-sm hover:bg-[var(--surface)] transition-colors">

                                        <div class="flex items-start gap-3 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center flex-shrink-0">
                                                @if($item->kind === 'assignment')
                                                    <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                    </svg>
                                                @endif
                                            </div>

                                            <div class="min-w-0">
                                                <p class="font-medium text-slate-800 break-words">{{ $m->title }}</p>

                                                @if($item->kind === 'assignment')
                                                    <p class="text-xs text-slate-500 mt-0.5">
                                                        {{ __('Due :date', ['date' => $m->due_date?->format('d M Y, g:i A')]) }}
                                                        @if($m->total_marks) · {{ __(':count marks', ['count' => $m->total_marks]) }} @endif
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            @if($item->kind === 'assignment')

                                                @include('partials.assignment-status', [
                                                    'assignment' => $m,
                                                    'submission' => $submission,
                                                ])

                                                <a href="?section=assignments"
                                                   class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-white transition-colors">
                                                    {{ __('Details') }}
                                                </a>

                                            @elseif($m->file_url)
                                                <a href="{{ route('materials.show', $m) }}"
                                                   download
                                                   class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
                                                    Download
                                                    @if($m->formatLabel())
                                                        <span class="text-white/60">· {{ $m->formatLabel() }}</span>
                                                    @endif
                                                </a>
                                            @else
                                                {{-- Listed in the outline but nothing attached yet, so the row
                                                     says why there is no button rather than going bare. --}}
                                                <span class="text-xs text-slate-400 italic">{{ __('No file attached') }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach

                    </div>
                @empty
                    <div class="px-6 py-10 text-sm text-slate-400 text-center">
                        {{ __('Nothing has been posted for this module yet.') }}
                    </div>
                @endforelse

            </div>
        {{-- ASSIGNMENTS --}}
        @elseif($section === 'assignments')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)] flex flex-wrap gap-3 justify-between items-center">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ __('Assignments') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ trans_choice(':count assignment|:count assignments', $course->assignments->count(), ['count' => $course->assignments->count()]) }}</p>
                    </div>

                    @include('partials.list-sort', [
                        'options' => \App\Support\AssignmentSort::OPTIONS,
                        'current' => $assignmentSort,
                        'section' => 'assignments',
                        'name'    => 'order',
                        'label'   => 'Show',
                    ])
                </div>

                {{-- Grouped under status headings by default. "Ordered by
                     status" is only legible if the boundaries are visible; the
                     flat orders come through as one unlabelled group. --}}
                @forelse($assignmentGroups as $group)

                    @if($group['status'])
                        <div class="flex items-center gap-2 px-6 py-2 bg-[#F2F5F9] border-b border-[var(--surface)]">
                            <span class="w-1.5 h-4 rounded-full {{ $group['status']->accentClasses() }}"></span>
                            <p class="text-xs font-semibold text-slate-600">
                                {{ $group['status']->groupLabel($group['assignments']->count()) }}
                            </p>
                        </div>
                    @endif

                    <ul class="divide-y divide-[var(--surface)]">
                        @foreach($group['assignments'] as $assignment)
                            <li>
                                {{-- The whole row, not just the title: a
                                     target the width of the list is far
                                     easier to hit than four words of it. --}}
                                <a href="{{ route('student.assignments.show', [$course, $assignment]) }}"
                                   class="group block px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                                    <div class="flex flex-wrap gap-3 justify-between items-start">
                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-900 group-hover:text-[var(--brand)] transition-colors">
                                                {{ $assignment->title }}
                                            </p>
                                            @if($assignment->description)
                                                {{-- One line here. The brief
                                                     is read in full on the
                                                     assignment's own page. --}}
                                                <p class="text-xs text-slate-500 mt-1 line-clamp-1">{{ $assignment->description }}</p>
                                            @endif
                                            <p class="text-xs text-slate-400 mt-1">
                                                {{ __('Due :date', ['date' => $assignment->due_date->format('d M Y, g:i A')]) }}
                                                @if($assignment->total_marks) · {{ __(':count marks', ['count' => $assignment->total_marks]) }} @endif
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-3 flex-shrink-0">
                                            @include('partials.assignment-status', [
                                                'assignment' => $assignment,
                                                'submission' => $mySubmissions->get($assignment->id),
                                            ])
                                            <span class="text-slate-300 group-hover:text-[var(--brand)] transition-colors">
                                                @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4'])
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                @empty
                    <p class="px-6 py-10 text-sm text-slate-400 text-center">{{ __('No assignments posted yet.') }}</p>
                @endforelse

            </div>

        {{-- ANNOUNCEMENTS --}}
        @elseif($section === 'announcements')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Announcements') }}</h3>
                </div>

                <div class="divide-y divide-[var(--surface)]">
                    @forelse($course->announcements as $announcement)
                        @include('partials.announcement-card', ['announcement' => $announcement, 'showAudience' => false])
                    @empty
                        <p class="py-10 text-sm text-slate-400 text-center">{{ __('No announcements posted yet.') }}</p>
                    @endforelse
                </div>

            </div>

        {{-- GRADES --}}
        @elseif($section === 'grades')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-x-auto">

                <div class="px-6 py-4 border-b border-[var(--surface)] flex flex-wrap gap-3 justify-between items-center">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ __('Grades') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ $submissions->whereNotNull('grade')->count() }} of {{ $submissions->count() }} graded</p>
                    </div>

                    @include('partials.list-sort', [
                        'options' => \App\Support\GradeSort::STUDENT_OPTIONS,
                        'current' => $gradeSort,
                        'section' => 'grades',
                    ])
                </div>

                <div class="grid grid-cols-12 min-w-[620px] px-6 py-3 text-[10px] font-semibold text-slate-400 uppercase tracking-widest bg-[var(--surface)] border-b border-[var(--line)]">
                    <div class="col-span-6">{{ __('Assignment') }}</div>
                    <div class="col-span-3">{{ __('Grade') }}</div>
                    <div class="col-span-3">{{ __('Feedback') }}</div>
                </div>

                <div class="divide-y divide-[var(--surface)]">
                    @forelse($submissions as $submission)
                        <div class="grid grid-cols-12 min-w-[620px] px-6 py-4 items-center text-sm hover:bg-[var(--surface)] transition-colors">
                            <div class="col-span-6 font-medium text-slate-800">{{ $submission->assignment->title }}</div>
                            <div class="col-span-3">
                                @if($submission->grade)
                                    <span class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2.5 py-0.5">
                                        {{ $submission->grade }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">{{ __('Pending') }}</span>
                                @endif
                            </div>
                            <div class="col-span-3 text-xs text-slate-500">{{ $submission->feedback ?? '—' }}</div>
                        </div>
                    @empty
                        <div class="px-6 py-10 text-sm text-slate-400 text-center">{{ __('No grades recorded yet.') }}</div>
                    @endforelse
                </div>

            </div>

        {{-- PEOPLE --}}
        @elseif($section === 'people')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('People') }}</h3>
                </div>

                {{-- LECTURER --}}
                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-400 mb-3">{{ __('Lecturer') }}</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-[var(--brand)] text-white flex items-center justify-center text-sm font-semibold flex-shrink-0">
                            {{ strtoupper(substr($course->lecturer->name, 0, 1)) }}{{ strtoupper(substr(strrchr($course->lecturer->name, ' '), 1, 1)) }}
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $course->lecturer->name }}</p>
                            <p class="text-xs text-slate-400">{{ $course->lecturer->email }}</p>
                        </div>
                    </div>
                </div>

                {{-- STUDENTS --}}
                <div class="p-6">
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-400 mb-3">
                        Students ({{ $course->students->count() }})
                    </p>
                    <ul class="divide-y divide-[var(--surface)] rounded-xl border border-[var(--line)] overflow-hidden">
                        @foreach($course->students as $classmate)
                            <li class="px-4 py-3 flex justify-between items-center text-sm hover:bg-[var(--surface)] transition-colors">
                                <div class="flex items-center gap-3">
                                    <div class="w-7 h-7 rounded-md bg-[var(--surface)] border border-[var(--line)] text-[var(--brand)] flex items-center justify-center text-[10px] font-semibold flex-shrink-0">
                                        {{ strtoupper(substr($classmate->name, 0, 1)) }}
                                    </div>
                                    <span class="font-medium text-slate-800">{{ $classmate->name }}</span>
                                </div>
                                <span class="text-xs text-slate-400">{{ $classmate->email }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

            </div>

        @endif

    </div>

</div>

@endsection