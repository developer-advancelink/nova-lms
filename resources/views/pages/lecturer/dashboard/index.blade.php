@extends('layouts.app')

@section('title', __('Dashboard — NOVA'))
@section('page-title', __('Dashboard'))

@section('content')

@php
    $accents = [
        ['bg' => 'bg-sky-50',    'ring' => 'ring-sky-100',    'text' => 'text-sky-700'],
        ['bg' => 'bg-amber-50',  'ring' => 'ring-amber-100',  'text' => 'text-amber-600'],
        ['bg' => 'bg-emerald-50','ring' => 'ring-emerald-100','text' => 'text-emerald-600'],
        ['bg' => 'bg-rose-50',   'ring' => 'ring-rose-100',   'text' => 'text-rose-600'],
    ];
@endphp

@include('partials.notices')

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
        <div class="rounded-2xl bg-[var(--brand)] p-6">
            <h2 class="text-2xl font-semibold text-white mb-1">
                {{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}
            </h2>
            <p class="text-sm text-[#7C8AA0]">
                {{ trans_choice('You have :count active course this semester.|You have :count active courses this semester.', $courses->count(), ['count' => $courses->count()]) }}
            </p>
        </div>

        {{-- COURSE CARDS --}}
        <div>
            <h3 class="text-xs font-semibold text-slate-200 uppercase tracking-wide mb-3">{{ __('Your courses') }}</h3>

            <div class="grid md:grid-cols-2 gap-4">

                @forelse($courses as $course)
                    @php $accent = $accents[$course->id % count($accents)]; @endphp

                    <a href="/lecturer/courses/{{ $course->id }}"
                       class="group rounded-2xl bg-white shadow-sm overflow-hidden hover:shadow-md transition-all">

                        <div class="h-28 {{ $accent['bg'] }} flex items-center justify-center">
                            <span class="text-3xl font-semibold {{ $accent['text'] }} tracking-tight">
                                {{ strtoupper(substr($course->code, 0, 2)) }}
                            </span>
                        </div>

                        <div class="p-4">
                            <p class="text-xs font-medium text-slate-400 mb-1">{{ $course->code }}</p>
                            <h3 class="text-base font-semibold text-slate-900 group-hover:text-sky-700 transition-colors">
                                {{ $course->name }}
                            </h3>
                            <p class="text-xs text-slate-400 mt-2">
                                {{ trans_choice(':count student enrolled|:count students enrolled', $course->students->count(), ['count' => $course->students->count()]) }}
                            </p>
                        </div>

                    </a>

                @empty

                    <div class="rounded-2xl bg-white p-8 shadow-sm col-span-2 text-center">
                        <p class="text-sm text-slate-500">{{ __('No courses assigned yet.') }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ __('New course assignments will appear here.') }}</p>
                    </div>

                @endforelse

            </div>
        </div>

        {{-- PENDING SUBMISSIONS --}}
        <div class="rounded-2xl bg-white shadow-sm overflow-x-auto">

            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">{{ __('Pending submissions') }}</h3>
                @if($pendingSubmissions->count() > 0)
                    <span class="text-xs font-medium text-amber-700 bg-amber-50 ring-1 ring-amber-200 rounded-full px-2.5 py-0.5">
                        {{ __(':count to grade', ['count' => $pendingSubmissions->count()]) }}
                    </span>
                @endif
            </div>

            <div class="divide-y divide-slate-100">

                @forelse($pendingSubmissions as $submission)
                    <div class="grid grid-cols-12 min-w-[620px] px-6 py-3.5 items-center text-sm hover:bg-slate-50 transition-colors">
                        <div class="col-span-4 font-medium text-slate-800">{{ $submission->user->name }}</div>
                        <div class="col-span-4 text-slate-600">{{ $submission->assignment->title }}</div>
                        <div class="col-span-2 text-xs text-slate-400">{{ $submission->assignment->course->code }}</div>
                        <div class="col-span-2 text-right">
                            <a href="/lecturer/courses/{{ $submission->assignment->course_id }}?section=grades"
                               class="inline-block text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1.5
                                      hover:bg-[var(--brand-hover)] transition-colors">
                                {{ __('Grade') }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-10 text-sm text-slate-400 text-center">
                        {{ __('Nothing waiting on you — all caught up.') }}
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
    <div class="rounded-2xl bg-white shadow-sm overflow-hidden divide-y divide-[var(--line)] self-start">

        {{-- QUICK ACTIONS --}}
        <div class="p-6">
            <h3 class="-mx-6 -mt-6 mb-4 px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] text-base font-semibold text-slate-900">{{ __('Quick actions') }}</h3>
            <div class="space-y-2">
                <a href="/lecturer/courses"
                   class="flex items-center justify-center rounded-xl bg-[var(--brand)] text-white py-2.5 text-sm font-medium
                          hover:bg-[var(--brand-hover)] transition-colors">
                    {{ __('New assignment') }}
                </a>
                <a href="/lecturer/courses"
                   class="flex items-center justify-center rounded-xl bg-[var(--surface)] text-slate-700 py-2.5 text-sm font-medium
                          hover:bg-slate-200 transition-colors">
                    {{ __('Post announcement') }}
                </a>
                <a href="/lecturer/inbox"
                   class="flex items-center justify-center rounded-xl text-slate-500 py-2.5 text-sm font-medium
                          hover:bg-[var(--surface)] transition-colors">
                    {{ __('Open chats') }}
                </a>
            </div>
        </div>

        {{-- COMING UP --}}
        <div class="p-6">
            <div class="-mx-6 -mt-6 mb-4 px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] flex justify-between items-center">
                <h3 class="text-base font-semibold text-slate-900">{{ __('Coming up') }}</h3>
                <a href="/lecturer/calendar" class="text-xs font-medium text-sky-700 hover:text-sky-800">
                    {{ __('View calendar') }}
                </a>
            </div>
            <ul class="space-y-3 text-sm">
                @forelse($upcoming as $item)
                    <li class="{{ !$loop->last ? 'border-b border-slate-100 pb-3' : '' }}">
                        <p class="font-medium text-slate-800">{{ $item->title }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">{{ $item->subtitle }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">{{ __('Nothing coming up.') }}</li>
                @endforelse
            </ul>
        </div>

        {{-- RECENT ACTIVITY --}}
        <div class="p-6">
            <h3 class="-mx-6 -mt-6 mb-4 px-6 py-3 bg-[var(--surface)] border-b border-[var(--line)] text-base font-semibold text-slate-900">{{ __('Recent activity') }}</h3>
            <ul class="space-y-3 text-sm">
                @forelse($recentActivity as $submission)
                    <li class="{{ !$loop->last ? 'border-b border-slate-100 pb-3' : '' }}">
                        <p class="text-slate-700">
                            <span class="font-medium text-slate-900">{{ $submission->user->name }}</span>
                            submitted {{ $submission->assignment->title }}
                        </p>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ $submission->assignment->course->code }} · {{ $submission->submitted_at?->diffForHumans() ?? $submission->created_at->diffForHumans() }}
                        </p>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">{{ __('No recent activity.') }}</li>
                @endforelse
            </ul>
        </div>

    </div>

</div>

@endsection