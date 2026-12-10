@extends('layouts.app')

@section('title', __('Dashboard').' — NOVA')
@section('page-title', __('Dashboard'))

@section('content')

{{-- Course accent palette — cycled by course id so each card reads distinctly --}}
@php
    $accents = [
        ['bg' => 'bg-indigo-50', 'ring' => 'ring-indigo-100', 'text' => 'text-indigo-600'],
        ['bg' => 'bg-amber-50',  'ring' => 'ring-amber-100',  'text' => 'text-amber-600'],
        ['bg' => 'bg-emerald-50','ring' => 'ring-emerald-100','text' => 'text-emerald-600'],
        ['bg' => 'bg-rose-50',   'ring' => 'ring-rose-100',   'text' => 'text-rose-600'],
    ];
@endphp

@include('partials.notices')

{{-- Renders nothing unless this institution runs profiling and this student
     has neither finished nor declined, so it needs no condition here. --}}
@include('partials.profiling-invitation')

{{-- The side rail is a fixed width rather than a third of the screen.
     What it holds is short lines — a button, a time, "X submitted Y" — so a
     proportional column spent a wide monitor setting those further apart
     while the module cards and the marking queue, which do want the room,
     kept the same two thirds of it.

     minmax(0,1fr) rather than plain 1fr: the main column holds a table with
     a min-width, and 1fr would refuse to shrink below it and push the rail
     off the side. --}}
<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_20rem] gap-6">

    {{-- LEFT SECTION --}}
    <div class="space-y-6">

        {{-- WELCOME --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-2xl font-semibold text-slate-900 mb-1">
                {{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}
            </h2>
            <p class="text-sm text-slate-500">
                {{-- trans_choice rather than a ternary on an 's': Malay does
                     not inflect for number at all, so the plural has to be a
                     property of the translation, not of the template. --}}
                {{ trans_choice("You're enrolled in :count course this semester.|You're enrolled in :count courses this semester.", $courses->count(), ['count' => $courses->count()]) }}
            </p>
        </div>

        {{-- COURSE CARDS --}}
        <div>
            <h3 class="text-sm font-medium text-slate-200 uppercase tracking-wide mb-3">{{ __('Your courses') }}</h3>

            <div class="grid md:grid-cols-2 gap-4">

                @forelse($courses as $course)
                    @php $accent = $accents[$course->id % count($accents)]; @endphp

                    <a href="/courses/{{ $course->id }}"
                       class="group rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 overflow-hidden
                              hover:shadow-md hover:ring-slate-300 transition-all">

                        <div class="h-28 {{ $accent['bg'] }} ring-1 {{ $accent['ring'] }} flex items-center justify-center">
                            <span class="text-3xl font-semibold {{ $accent['text'] }} tracking-tight">
                                {{ strtoupper(substr($course->code, 0, 2)) }}
                            </span>
                        </div>

                        <div class="p-4">
                            <p class="text-xs font-medium text-slate-400 mb-1">{{ $course->code }}</p>
                            <h3 class="text-base font-semibold text-slate-900 group-hover:text-indigo-600 transition-colors">
                                {{ $course->name }}
                            </h3>
                            <p class="text-xs text-slate-400 mt-2">
                                {{ $course->lecturer->name }}
                            </p>
                        </div>

                    </a>

                @empty

                    <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200 col-span-2 text-center">
                        <p class="text-sm text-slate-500">{{ __("You're not enrolled in any courses yet.") }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ __('Courses you join will show up here.') }}</p>
                    </div>

                @endforelse

            </div>
        </div>

    </div>

    {{-- RIGHT SECTION

         One island rather than three cards.

         The rail used to be a column of white cards, which is precisely what
         the main column is, so nothing on the screen said the two were
         different kinds of thing — they read as one long list that happened
         to be in two columns. A single panel with hairlines between its
         sections says it plainly: a stack of cards on the left, one rail
         beside it.

         self-start because a grid item stretches by default, and a single
         card that stretched would be a tall white rectangle holding a few
         inches of content and a foot of nothing. --}}
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 overflow-hidden divide-y divide-[var(--line)] self-start">

        {{-- TO DO --}}
        <div class="p-6">

            <div class="-mx-6 -mt-6 mb-4 px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">{{ __('To do') }}</h3>
                @if($pendingAssignments->count() > 0)
                    <span class="text-xs font-medium text-indigo-700 bg-indigo-50 ring-1 ring-indigo-200 rounded-full px-2.5 py-0.5">
                        {{ __(':count pending', ['count' => $pendingAssignments->count()]) }}
                    </span>
                @endif
            </div>

            <ul class="space-y-3 text-sm">

                @forelse($pendingAssignments as $assignment)

                    {{-- Title across the full width, with the badges down on
                         the line that carries the module and the date. Beside
                         the title they took a third of a 320px rail and left
                         "Field Plot Measurement Exercise" to come down in
                         three pieces. --}}
                    <li class="{{ !$loop->last ? 'border-b border-slate-100 pb-3' : '' }}">

                        <p class="font-medium text-slate-800">{{ $assignment->title }}</p>

                        {{-- Wraps rather than truncates: a due date with its
                             tail cut off is the one thing on this panel that
                             has to be read whole. --}}
                        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 mt-1">
                            <p class="text-xs text-slate-400">
                                {{ $assignment->course->code }} · {{ __('Due :date', ['date' => $assignment->due_date->format('d M Y')]) }}
                            </p>

                            {{-- The same badge the module pages show, so "Ongoing"
                                 and "Not submitted" mean one thing across NOVA.
                                 Nothing here is handed in, by the query above. --}}
                            @include('partials.assignment-status', [
                                'assignment' => $assignment,
                                'submission' => null,
                            ])
                        </div>

                    </li>

                @empty

                    <li class="text-sm text-slate-400">{{ __("Nothing pending — you're all caught up.") }}</li>

                @endforelse

            </ul>

        </div>

        {{-- COMING UP --}}
        <div class="p-6">
            <div class="-mx-6 -mt-6 mb-4 px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] flex justify-between items-center">
                <h3 class="text-base font-semibold text-slate-900">{{ __('Coming up') }}</h3>
                <a href="/calendar" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                    {{ __('View calendar') }}
                </a>
            </div>

            <ul class="space-y-3 text-sm">

                @forelse($schedules as $schedule)

                    <li class="{{ !$loop->last ? 'border-b border-slate-100 pb-3' : '' }}">
                        <p class="font-medium text-slate-800">{{ $schedule->title }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ $schedule->day }}, {{ \Carbon\Carbon::parse($schedule->time)->format('g:i A') }}
                        </p>
                    </li>

                @empty

                    <li class="text-sm text-slate-400">{{ __('No upcoming classes.') }}</li>

                @endforelse

            </ul>
        </div>

        {{-- RECENT FEEDBACK --}}
        <div class="p-6">
            <h3 class="-mx-6 -mt-6 mb-4 px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] text-base font-semibold text-slate-900">{{ __('Recent feedback') }}</h3>

            <ul class="space-y-3 text-sm">

                @forelse($recentFeedback as $submission)

                    <li class="{{ !$loop->last ? 'border-b border-slate-100 pb-3' : '' }}">
                        <div class="flex justify-between items-start gap-2">
                            <p class="font-medium text-slate-800">{{ $submission->assignment->title }}</p>
                            <span class="text-xs font-medium text-emerald-700 bg-emerald-50 ring-1 ring-emerald-200 rounded-full px-2.5 py-0.5 flex-shrink-0">
                                {{ $submission->grade }}
                            </span>
                        </div>
                        <p class="text-slate-500 text-xs mt-1">{{ $submission->feedback }}</p>
                    </li>

                @empty

                    <li class="text-sm text-slate-400">{{ __('No feedback yet.') }}</li>

                @endforelse

            </ul>
        </div>

        {{-- VIEW GRADES — inside the island now, as its closing
             section, rather than floating under it with nothing to sit on. --}}
        <div class="p-6">
            <a href="/courses"
               class="block text-center rounded-xl bg-indigo-600 text-white py-3 text-sm font-medium
                      hover:bg-indigo-700 transition-colors">
                {{ __('View grades') }}
            </a>
        </div>

    </div>

</div>

@endsection