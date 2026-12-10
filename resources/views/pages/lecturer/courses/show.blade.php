@extends('layouts.app')

@section('title', $course->name)
@section('page-title', $course->name)

@section('content')

@php $section = request('section', 'home'); @endphp

{{-- SUCCESS MESSAGE --}}
@if(session('success'))
    <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 mb-6">
        {{ session('success') }}
    </div>
@endif

{{-- Stacks below lg: a 208px nav column beside the content leaves only ~165px
     for the content on a phone, which pushed the page past the viewport. --}}
<div class="flex flex-col lg:flex-row gap-6">

    {{-- COURSE NAV --}}
    <div class="w-full lg:w-52 flex-shrink-0 space-y-3">

        {{-- COURSE IDENTITY CARD --}}
        <div class="rounded-2xl bg-[var(--brand)] p-4 text-white">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-[#7C9EC0] mb-1">{{ $course->code }}</p>
            <p class="text-sm font-semibold leading-snug">{{ $course->name }}</p>
            <div class="mt-3 pt-3 border-t border-[#26527A] flex items-center gap-3">
                <div class="text-center">
                    <p class="text-lg font-bold">{{ $course->students->count() }}</p>
                    <p class="text-[9px] uppercase tracking-wide text-[#7C9EC0]">{{ __('Students') }}</p>
                </div>
                <div class="w-px h-8 bg-[#26527A]"></div>
                <div class="text-center">
                    <p class="text-lg font-bold">{{ $course->assignments->count() }}</p>
                    <p class="text-[9px] uppercase tracking-wide text-[#7C9EC0]">{{ __('Assignments') }}</p>
                </div>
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
    {{-- min-w-0 lets flex children shrink below their content width, so the
         tables scroll inside their own cards instead of widening the page. --}}
    <div class="flex-1 min-w-0 space-y-6">

        {{-- HOME --}}
        @if($section === 'home')

            {{-- RECENT ANNOUNCEMENTS --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center justify-between">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Recent Announcements') }}</h3>
                    <a href="?section=announcements"
                       class="text-xs font-medium text-[var(--brand)] hover:underline">{{ __('View all') }}</a>
                </div>
                <div class="p-6 space-y-3">
                    @forelse($course->announcements->take(2) as $announcement)
                        <div class="rounded-lg bg-[var(--surface)] border border-[var(--line)] p-4">
                            <p class="font-medium text-sm text-slate-900 mb-1">{{ $announcement->title }}</p>
                            <p class="text-sm text-slate-500">{{ $announcement->body }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">{{ __('No announcements yet.') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- RECENT ASSIGNMENTS --}}
            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--surface)] flex items-center justify-between">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Assignments') }}</h3>
                    <a href="?section=assignments"
                       class="text-xs font-medium text-[var(--brand)] hover:underline">{{ __('View all') }}</a>
                </div>
                <div class="divide-y divide-[var(--surface)]">
                    @forelse($course->assignments->take(3) as $assignment)
                        <div class="px-6 py-3 flex items-center justify-between text-sm hover:bg-[var(--surface)] transition-colors">
                            <p class="font-medium text-slate-800">{{ $assignment->title }}</p>
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-medium text-slate-600 bg-slate-100 border border-slate-200 rounded-full px-2.5 py-0.5">
                                    {{ $assignment->submissions->count() }} / {{ $course->students->count() }}
                                </span>
                                @if($assignment->due_date->isPast())
                                    <span class="text-xs font-medium text-slate-400 bg-[var(--surface)] border border-[var(--line)] rounded-full px-2.5 py-0.5">{{ __('Closed') }}</span>
                                @else
                                    <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-2.5 py-0.5">
                                        {{ $assignment->due_date->format('d M') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-sm text-slate-400 text-center">{{ __('No assignments yet.') }}</div>
                    @endforelse
                </div>
            </div>

        {{-- MODULES --}}
        @elseif($section === 'modules')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900 mb-4">{{ __('Upload Module') }}</h3>

                    <form method="POST" action="/lecturer/courses/{{ $course->id }}/materials" enctype="multipart/form-data" class="space-y-3">
                        @csrf

                        {{-- x-data on the row, so the "specify" field can appear
                             beside the select the moment Other is chosen. --}}
                        <div x-data="{ type: '{{ old('type', 'notes') }}' }" class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <input type="text" name="week" placeholder="{{ __('Week (e.g. Week 1)') }}" value="{{ old('week') }}"
                                       class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                              placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                                <input type="text" name="title" placeholder="{{ __('Title (e.g. Notes)') }}" value="{{ old('title') }}" required
                                       class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                              placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                                <select name="type" x-model="type"
                                        class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-700
                                               outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                                    <option value="notes">{{ __('Notes') }}</option>
                                    <option value="tutorial">{{ __('Tutorial') }}</option>
                                    <option value="slides">{{ __('Slides') }}</option>
                                    {{-- Three types cover most of a module and not all of it.
                                         A reading list or a case study should say what it is
                                         rather than being filed under Notes. --}}
                                    <option value="other">{{ __('Other…') }}</option>
                                </select>
                            </div>

                            <div x-show="type === 'other'" x-cloak>
                                <input type="text" name="custom_type" maxlength="40"
                                       value="{{ old('custom_type') }}"
                                       :required="type === 'other'"
                                       placeholder="{{ __('Specify the type (e.g. Case Study)') }}"
                                       class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                              placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                                <p class="text-xs text-slate-400 mt-1">
                                    {{ __('It becomes a heading in the module outline, beside Notes and Slides.') }}
                                </p>
                                @error('custom_type')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @include('partials.dropzone', [
                            'inputId' => 'material-file',
                            'buttonLabel' => 'Upload',
                        ])

                        @error('file')
                            <p class="text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </form>
                </div>

                {{-- OUTLINE — weeks in teaching order, each split by type.
                     Built by App\Support\ModuleOutline so materials and
                     assignments share one structure. --}}
                @forelse($outline as $week => $types)
                    <div class="border-b border-[var(--line)] last:border-b-0">

                        <div class="px-6 py-3 bg-[var(--brand)] flex items-center justify-between">
                            <h4 class="text-xs font-semibold text-white uppercase tracking-widest">{{ \App\Support\ModuleOutline::weekLabel($week) }}</h4>
                            <span class="text-[10px] text-[#A8B3C4]">
                                {{ collect($types)->flatten(1)->count() }} item{{ collect($types)->flatten(1)->count() === 1 ? '' : 's' }}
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
                                    @php $m = $item->model; @endphp
                                    <li class="px-6 py-4 flex flex-wrap gap-3 justify-between items-center text-sm hover:bg-[var(--surface)] transition-colors">

                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-800">{{ $m->title }}</p>

                                            @if($item->kind === 'assignment')
                                                <p class="text-xs text-slate-500 mt-0.5">
                                                    {{ __('Due :date', ['date' => $m->due_date?->format('d M Y, g:i A')]) }}
                                                    @if($m->total_marks) · {{ __(':count marks', ['count' => $m->total_marks]) }} @endif
                                                    · {{ __(':graded of :total graded', ['graded' => $m->submissions->whereNotNull('score')->count(), 'total' => $course->students->count()]) }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            @if($item->kind === 'assignment')
                                                <a href="?section=grades"
                                                   class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-[var(--surface)] transition-colors">
                                                    {{ __('Grade') }}
                                                </a>
                                            @else
                                                @if($m->file_url)
                                                    <a href="{{ route('materials.show', $m) }}"
                                                       download
                                                       class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-[var(--surface)] transition-colors">
                                                        Download
                                                        @if($m->formatLabel())
                                                            <span class="text-slate-400">· {{ $m->formatLabel() }}</span>
                                                        @endif
                                                    </a>
                                                @endif
                                                <form method="POST" action="/lecturer/courses/{{ $course->id }}/materials/{{ $m->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="text-xs font-medium text-rose-600 border border-rose-200 rounded-lg px-3 py-1.5 hover:bg-rose-50 transition-colors">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    </div>
                @empty
                    <p class="px-6 py-10 text-sm text-slate-400 text-center">{{ __('No modules uploaded yet.') }}</p>
                @endforelse

            </div>

        {{-- ASSIGNMENTS --}}
        @elseif($section === 'assignments')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900 mb-4">{{ __('New Assignment') }}</h3>

                    <form method="POST" action="/lecturer/courses/{{ $course->id }}/assignments" enctype="multipart/form-data" class="space-y-3">
                        @csrf

                        <input type="text" name="title" placeholder="{{ __('Assignment title') }}" required
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                      placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">

                        <textarea name="description" rows="2" placeholder="{{ __('Description (optional)') }}"
                                  class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                         placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all resize-none"></textarea>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input type="datetime-local" name="due_date" required
                                   class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-700
                                          outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">

                            {{-- Places the assignment in the module outline alongside that week's materials. --}}
                            <input type="text" name="week" placeholder="{{ __('Week (e.g. Week 3)') }}"
                                   class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                          placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">

                            {{-- The denominator every score on this assignment is marked against. --}}
                            <input type="number" name="total_marks" min="1" max="1000" placeholder="{{ __('Total marks (e.g. 50)') }}"
                                   class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                          placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                        </div>

                        @include('partials.dropzone', [
                            'inputId' => 'assignment-file',
                            'buttonLabel' => 'Create Assignment',
                            'required' => false,
                        ])
                    </form>
                </div>

                <ul class="divide-y divide-[var(--surface)]">
                    @forelse($course->assignments as $assignment)
                        <li class="px-6 py-4 text-sm hover:bg-[var(--surface)] transition-colors">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $assignment->title }}</p>
                                    @if($assignment->description)
                                        <p class="text-xs text-slate-500 mt-1">{{ $assignment->description }}</p>
                                    @endif
                                </div>
                                <div class="text-right flex-shrink-0 ml-4 space-y-1.5">
                                    @if($assignment->due_date->isPast())
                                        <span class="text-xs font-medium text-slate-400 bg-[var(--surface)] border border-[var(--line)] rounded-full px-2.5 py-0.5 block">
                                            {{ __('Closed') }}
                                        </span>
                                    @else
                                        <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-2.5 py-0.5 block">
                                            {{ $assignment->due_date->format('d M Y, g:i A') }}
                                        </span>
                                    @endif
                                    <span class="text-xs font-medium text-slate-600 bg-slate-100 border border-slate-200 rounded-full px-2.5 py-0.5 block">
                                        {{ $assignment->submissions->count() }} / {{ $course->students->count() }} submitted
                                    </span>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-sm text-slate-400 text-center">{{ __('No assignments created yet.') }}</li>
                    @endforelse
                </ul>

            </div>

        {{-- ANNOUNCEMENTS --}}
        @elseif($section === 'announcements')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900 mb-4">{{ __('Post Announcement') }}</h3>

                    <form method="POST" action="/lecturer/courses/{{ $course->id }}/announcements" class="space-y-3">
                        @csrf

                        <input type="text" name="title" placeholder="{{ __('Announcement title') }}" required
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                      placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">

                        <textarea name="body" rows="3" placeholder="{{ __('Write your announcement...') }}" required
                                  class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900
                                         placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all resize-none"></textarea>

                        <button type="submit"
                                class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2.5
                                       hover:bg-[var(--brand-hover)] transition-colors">
                            {{ __('Post Announcement') }}
                        </button>
                    </form>
                </div>

                <div class="divide-y divide-[var(--surface)] border-t border-[var(--surface)]">
                    @forelse($course->announcements as $announcement)
                        @include('partials.announcement-card', [
                            'announcement' => $announcement,
                            'showAudience' => false,
                            'deleteAction' => "/lecturer/courses/{$course->id}/announcements/{$announcement->id}",
                        ])
                    @empty
                        <p class="py-10 text-sm text-slate-400 text-center">{{ __('No announcements posted yet.') }}</p>
                    @endforelse
                </div>

            </div>

        {{-- GRADES

             A list of the assignments, and one of them open at a time.

             Every cohort stacked on one page meant a module with a term of
             work behind it answered "who still needs marking?" with several
             screens of scrolling and a form per student per assignment. The
             list carries the answer instead — how much of each cohort is
             done, and how many are still waiting — and the marking table is
             rendered for the one assignment that was picked.

             The choice lives in the URL beside `section`, so it survives
             saving a mark (the form posts and comes back here), reordering
             the cohort, a refresh, and being sent to somebody. --}}
        @elseif($section === 'grades')

            @if($course->assignments->isEmpty())

                <div class="rounded-2xl bg-white border border-[var(--line)] px-6 py-10 text-sm text-slate-400 text-center">
                    {{ __('No assignments to grade yet.') }}
                </div>

            @elseif($gradeAssignment === null)

                <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                    <div class="px-6 py-4 border-b border-[var(--surface)]">
                        <h3 class="text-base font-semibold text-slate-900">{{ __('Grades') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ __('Pick an assignment to mark.') }}
                            {{ trans_choice(':count student in this module|:count students in this module', $course->students->count(), ['count' => $course->students->count()]) }}
                        </p>
                    </div>

                    <ul class="divide-y divide-[var(--surface)]">
                        @foreach($course->assignments as $assignment)

                            @php
                                $maxMarks = $assignment->marksTotal();
                                $cohort = $course->students->count();
                                $graded = $assignment->submissions->filter(fn ($s) => $s->hasScore())->count();
                                $outstanding = max(0, $cohort - $graded);
                                $average = $assignment->averagePercentage();
                            @endphp

                            <li>
                                <a href="?section=grades&assignment={{ $assignment->id }}"
                                   class="flex items-center gap-4 px-6 py-4 hover:bg-[var(--surface)] transition-colors">

                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-slate-800 truncate">{{ $assignment->title }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">
                                            {{ __('Out of :count marks', ['count' => $maxMarks]) }}
                                            @if($assignment->due_date)
                                                &middot; {{ __('Due :date', ['date' => $assignment->due_date->format('d M Y')]) }}
                                            @endif
                                        </p>
                                    </div>

                                    {{-- How far through the cohort this one is, which
                                         is the question the screen is opened with. --}}
                                    <div class="hidden sm:block w-32 flex-shrink-0">
                                        <div class="h-1.5 rounded-full bg-[var(--surface)] overflow-hidden">
                                            <div class="h-full rounded-full bg-[var(--brand)]"
                                                 style="width: {{ $cohort > 0 ? round($graded / $cohort * 100) : 0 }}%"></div>
                                        </div>
                                        <p class="text-[10px] text-slate-400 mt-1">
                                            {{ __(':graded of :total graded', ['graded' => $graded, 'total' => $cohort]) }}
                                        </p>
                                    </div>

                                    <div class="hidden md:block w-28 flex-shrink-0 text-right text-xs text-slate-500">
                                        @if($average !== null)
                                            {{ __('Average') }}
                                            <span class="font-semibold text-slate-800">{{ $average }}%</span>
                                        @else
                                            <span class="text-slate-300">&mdash;</span>
                                        @endif
                                    </div>

                                    @if($outstanding > 0)
                                        <span class="text-[11px] font-medium rounded-full px-2 py-0.5 border bg-amber-50 text-amber-700 border-amber-200 flex-shrink-0">
                                            {{ __(':count to mark', ['count' => $outstanding]) }}
                                        </span>
                                    @else
                                        <span class="text-[11px] font-medium rounded-full px-2 py-0.5 border bg-emerald-50 text-emerald-700 border-emerald-200 flex-shrink-0">
                                            {{ __('All marked') }}
                                        </span>
                                    @endif

                                    <svg class="w-4 h-4 text-slate-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>

                                </a>
                            </li>

                        @endforeach
                    </ul>

                </div>

            @else

                {{-- The marking card below is written against $assignment,
                     which is what it was called inside the loop this screen
                     used to be. --}}
                @php $assignment = $gradeAssignment; @endphp

                <div class="space-y-4">

                    <div class="rounded-2xl bg-white border border-[var(--line)] px-6 py-3 flex flex-wrap gap-3 justify-between items-center">
                        <a href="?section=grades"
                           class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--brand)] hover:underline">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            {{ __('All assignments') }}
                        </a>

                        @include('partials.list-sort', [
                            'options' => \App\Support\GradeSort::LECTURER_OPTIONS,
                            'current' => $gradeSort,
                            'section' => 'grades',
                            'hidden' => ['assignment' => $assignment->id],
                        ])
                    </div>

                <div class="rounded-2xl bg-white border border-[var(--line)] overflow-x-auto">

                    @php
                        $maxMarks = $assignment->marksTotal();
                        $graded = $assignment->submissions->filter(fn ($s) => $s->hasScore());
                        $average = $assignment->averagePercentage();
                    @endphp

                    <div class="px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $assignment->title }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ __('Out of :count marks', ['count' => $maxMarks]) }}
                                @unless($assignment->total_marks)
                                    <span class="text-amber-700">{{ __('(no total set — assumed 100)') }}</span>
                                @endunless
                            </p>
                        </div>
                        <div class="flex items-center gap-4 text-xs">
                            <span class="text-slate-500">
                                {{ __(':graded of :total graded', ['graded' => $graded->count(), 'total' => $course->students->count()]) }}
                            </span>
                            @if($average !== null)
                                {{-- Cohort average: the quickest check that a set of marks looks sane. --}}
                                <span class="text-slate-500">
                                    {{ __('Average') }} <span class="font-semibold text-slate-800">{{ $average }}%</span>
                                    <span class="font-medium">({{ \App\Support\GradeScale::letterFor($average) }})</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-12 min-w-[620px] px-6 py-3 text-[10px] font-semibold text-slate-400 uppercase tracking-widest bg-[var(--surface)] border-b border-[var(--line)]">
                        <div class="col-span-3">{{ __('Student') }}</div>
                        <div class="col-span-2">{{ __('Score') }}</div>
                        <div class="col-span-2">{{ __('Breakdown') }}</div>
                        <div class="col-span-4">{{ __('Feedback') }}</div>
                        <div class="col-span-1"></div>
                    </div>

                    @foreach(\App\Support\GradeSort::students($course->students, $assignment, $gradeSort) as $student)
                        @php $submission = $assignment->submissions->firstWhere('user_id', $student->id); @endphp

                        <form method="POST"
                              action="/lecturer/courses/{{ $course->id }}/assignments/{{ $assignment->id }}/grade/{{ $student->id }}"
                              class="grid grid-cols-12 min-w-[620px] px-6 py-3 items-center text-sm border-b border-[var(--surface)] last:border-0 gap-2 hover:bg-[var(--surface)] transition-colors">
                            @csrf

                            <div class="col-span-3 min-w-0">
                                <p class="font-medium text-slate-800 truncate">{{ $student->name }}</p>
                                {{-- The work itself, where the mark for it is
                                     entered. A marker should not have to leave
                                     this row to read what they are marking. --}}
                                @if($submission?->hasFiles())
                                    @foreach($submission->files as $file)
                                        <a href="{{ route('submissions.file', $file) }}"
                                           class="text-xs font-medium text-[var(--brand)] hover:underline truncate block">
                                            {{ $file->original_name }}
                                        </a>
                                    @endforeach
                                @else
                                    <span class="text-xs text-slate-400">{{ __('Nothing handed in') }}</span>
                                @endif

                                {{-- A marker scanning a cohort needs to spot the late
                                     ones without comparing timestamps row by row. --}}
                                @if($submission?->isLate($assignment))
                                    <p class="text-xs font-medium text-rose-600">
                                        {{ __('Late · :duration', ['duration' => $submission->lateness($assignment)]) }}
                                    </p>
                                @endif
                            </div>

                            {{-- Marks in, letter out — the letter is derived
                                 server-side so it can never contradict the score. --}}
                            <div class="col-span-2 flex items-center gap-1">
                                <input type="number" name="score" step="0.5" min="0" max="{{ $maxMarks }}"
                                       value="{{ $submission?->hasScore() ? rtrim(rtrim(number_format((float) $submission->score, 2, '.', ''), '0'), '.') : '' }}"
                                       placeholder="—"
                                       class="w-16 rounded-lg bg-[var(--surface)] border border-[var(--line)] px-2 py-1.5 text-xs text-slate-900
                                              outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                                <span class="text-xs text-slate-400">/ {{ $maxMarks }}</span>
                            </div>

                            <div class="col-span-2">
                                @if($submission?->hasScore())
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-medium rounded-full px-2 py-0.5 {{ $submission->gradePillClasses() }}">
                                            {{ $submission->letterGrade() }}
                                        </span>
                                        <span class="text-xs text-slate-500">{{ $submission->percentage() }}%</span>
                                    </div>
                                @elseif($submission?->grade)
                                    {{-- Marked before scores existed: letter only, flagged as unverifiable. --}}
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-medium rounded-full px-2 py-0.5 {{ $submission->gradePillClasses() }}">
                                            {{ $submission->grade }}
                                        </span>
                                        <span class="text-[10px] text-amber-700">{{ __('no score') }}</span>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">{{ __('Not graded') }}</span>
                                @endif
                            </div>

                            <div class="col-span-4">
                                <input type="text" name="feedback" value="{{ $submission->feedback ?? '' }}"
                                       placeholder="{{ __('Add feedback') }}"
                                       class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-2.5 py-1.5 text-xs text-slate-900
                                              outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                            </div>

                            <div class="col-span-1 text-right">
                                <button type="submit"
                                        class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-2.5 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
                                    {{ __('Save') }}
                                </button>
                            </div>

                        </form>
                    @endforeach

                    <div class="px-6 py-2.5 bg-[var(--surface)] border-t border-[var(--line)]">
                        <p class="text-[10px] text-slate-500">{{ \App\Support\GradeScale::legend() }}</p>
                    </div>

                </div>

                </div>

            @endif

        {{-- PEOPLE --}}
        @elseif($section === 'people')

            <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

                <div class="px-6 py-4 border-b border-[var(--surface)]">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('People') }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">{{ trans_choice(':count student enrolled|:count students enrolled', $course->students->count(), ['count' => $course->students->count()]) }}</p>
                </div>

                <ul class="divide-y divide-[var(--surface)]">
                    @forelse($course->students as $student)
                        <li class="px-6 py-3 flex justify-between items-center text-sm hover:bg-[var(--surface)] transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-[var(--brand)] text-white flex items-center justify-center text-xs font-semibold flex-shrink-0">
                                    {{ strtoupper(substr($student->name, 0, 1)) }}{{ strtoupper(substr(strrchr($student->name, ' '), 1, 1)) }}
                                </div>
                                <span class="font-medium text-slate-800">{{ $student->name }}</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="text-xs text-slate-400">{{ $student->email }}</span>

                                {{-- The counsellor's way in. From the roster
                                     rather than a list of its own: you open a
                                     profile because you are about to see that
                                     person, not to browse people. --}}
                                @if(config('tenant.features.profiling', false))
                                    <a href="{{ route('profiling.review', $student) }}"
                                       class="text-xs font-medium text-[var(--brand)] underline whitespace-nowrap">
                                        {{ __('Profile') }}
                                    </a>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-sm text-slate-400 text-center">{{ __('No students enrolled yet.') }}</li>
                    @endforelse
                </ul>

            </div>

        @endif

    </div>

</div>

@endsection