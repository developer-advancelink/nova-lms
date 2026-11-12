@extends('layouts.app')

@section('title', $assignment->title)
@section('page-title', $assignment->title)

@section('content')
@php
    $due = $assignment->due_date;
    $overdue = $due?->isPast() && ! $submission;
@endphp

{{-- Narrower than a listing on purpose: this is one thing to read, and a
     brief set in a line that runs the width of a monitor is hard work. --}}
<div class="space-y-6 max-w-3xl">

    {{-- WHERE YOU ARE --}}
    <div class="flex flex-wrap items-center gap-2 text-sm">
        <a href="/courses/{{ $course->id }}?section=assignments"
           class="inline-flex items-center gap-1.5 text-slate-300 hover:text-white transition-colors">
            @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rotate-180'])
            {{ $course->code }} — Assignments
        </a>
    </div>

    {{-- THE BRIEF --}}
    <div class="rounded-2xl bg-white border border-[#C8D3E0] overflow-hidden">

        <div class="px-6 py-5 border-b border-[#E8EEF4] flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-xl font-semibold text-slate-900">{{ $assignment->title }}</h2>
                <p class="text-xs text-slate-400 mt-1">
                    {{ $course->code }} · {{ $course->name }}
                    @if($assignment->week) · Week {{ $assignment->week }} @endif
                </p>
            </div>

            {{-- The same badge the list shows, so the two cannot disagree
                 about where this student stands. --}}
            @include('partials.assignment-status', [
                'assignment' => $assignment,
                'submission' => $submission,
            ])
        </div>

        <div class="px-6 py-5 space-y-5">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">Due</p>
                    <p class="text-sm mt-1 {{ $overdue ? 'text-rose-700 font-medium' : 'text-slate-800' }}">
                        {{ $due?->format('d M Y, g:i A') ?? 'No deadline set' }}
                    </p>
                    @if($due)
                        <p class="text-xs text-slate-400 mt-0.5">{{ $due->diffForHumans() }}</p>
                    @endif
                </div>

                <div>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">Marks</p>
                    <p class="text-sm text-slate-800 mt-1">
                        {{ $assignment->total_marks ? $assignment->total_marks.' marks' : 'Not weighted' }}
                    </p>
                </div>

                <div>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">Set by</p>
                    <p class="text-sm text-slate-800 mt-1">{{ $course->lecturer?->name ?? 'Unassigned' }}</p>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E8EEF4]">
                <p class="text-[10px] uppercase tracking-widest text-slate-400 mb-2">Brief</p>
                @if($assignment->description)
                    {{-- whitespace-pre-line, because a brief typed with line
                         breaks should keep them rather than collapsing into
                         one paragraph. --}}
                    <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $assignment->description }}</p>
                @else
                    <p class="text-sm text-slate-400">No brief was written for this assignment.</p>
                @endif
            </div>

        </div>
    </div>

    {{-- YOUR SUBMISSION --}}
    <div class="rounded-2xl bg-white border border-[#C8D3E0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E8EEF4]">
            <h3 class="font-semibold text-slate-900">Your submission</h3>
        </div>

        <div class="px-6 py-5">
            @if(! $submission)
                <div class="flex items-start gap-3">
                    <span class="rounded-lg {{ $overdue ? 'bg-rose-50 text-rose-600' : 'bg-[#E8EEF4] text-slate-500' }} p-2 flex-shrink-0">
                        @include('partials.icon', ['name' => $overdue ? 'alert' : 'modules'])
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-800">
                            {{ $overdue ? 'Nothing was handed in, and the deadline has passed.' : 'Nothing handed in yet.' }}
                        </p>
                        {{-- Says what to do rather than offering a button
                             that does nothing: NOVA has no upload route for
                             students, so work is handed in the way the
                             module already does it. --}}
                        <p class="text-xs text-slate-500 mt-1">
                            Hand your work to {{ $course->lecturer?->name ?? 'your lecturer' }} the way this module
                            normally collects it. Once it is marked, the result and any feedback appear here.
                        </p>
                    </div>
                </div>
            @else
                <div class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400">Handed in</p>
                            <p class="text-sm text-slate-800 mt-1">
                                {{ $submission->submitted_at?->format('d M Y, g:i A') ?? 'Date not recorded' }}
                            </p>
                            @if($submission->submitted_at && $due && $submission->submitted_at->gt($due))
                                <p class="text-xs text-amber-700 mt-0.5">After the deadline</p>
                            @endif
                        </div>

                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400">Result</p>
                            @if($submission->hasScore())
                                <p class="text-sm text-slate-800 mt-1">
                                    <span class="font-semibold">{{ $submission->scoreLabel() }}</span>
                                    @if($submission->letterGrade())
                                        <span class="text-xs font-medium rounded-full px-2 py-0.5 ml-1.5 {{ $submission->gradePillClasses() }}">
                                            {{ $submission->letterGrade() }}
                                        </span>
                                    @endif
                                </p>
                            @else
                                <p class="text-sm text-slate-500 mt-1">Not marked yet</p>
                            @endif
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E8EEF4]">
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 mb-2">Feedback</p>
                        @if($submission->feedback)
                            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $submission->feedback }}</p>
                        @else
                            <p class="text-sm text-slate-400">
                                {{ $submission->hasScore() ? 'No written feedback was left.' : 'Feedback appears once this is marked.' }}
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
