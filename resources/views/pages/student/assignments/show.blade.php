@extends('layouts.app')

@section('title', $assignment->title)
@section('page-title', $assignment->title)

@section('content')
@php
    $due = $assignment->due_date;
    $overdue = $due?->isPast() && ! $submission;
@endphp

{{-- The scope pages.admin._confirm-delete expects. A native confirm()
     returns false wherever dialogs are blocked, and the form then silently
     never submits, so NOVA uses an in-page modal everywhere. --}}
<div x-data="{
        confirmOpen: false, confirmAction: '', confirmTitle: '',
        confirmBody: '', confirmCta: 'Remove',
        ask(action, title, body, cta = 'Remove') {
            this.confirmAction = action; this.confirmTitle = title;
            this.confirmBody = body; this.confirmCta = cta;
            this.confirmOpen = true;
        },
        closeConfirm() { this.confirmOpen = false; }
     }"
     @keydown.escape.window="closeConfirm()"
     class="space-y-6">

    {{-- WHERE YOU ARE --}}
    {{-- A bordered control rather than bare text on the canvas: this is the
         way back off a leaf page, and the same shape the other "back"
         affordances in the admin screens use, so it reads as a button
         instead of as a stray line of navigation. --}}
    <a href="/courses/{{ $course->id }}?section=assignments"
       class="inline-flex items-center gap-2 rounded-lg border border-white/30 px-4 py-2
              text-sm font-medium text-white hover:bg-white/10 hover:border-white/50 transition-colors">
        @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rotate-180'])
        {{ __('Back to :code assignments', ['code' => $course->code]) }}
    </a>

    {{-- The brief beside the submission rather than above it. One narrow
         column left a wide screen mostly empty to its right, which reads as
         a gap rather than as margin. Two up only from xl: in half of a
         laptop screen the three meta columns below would be too narrow for
         their own labels. --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">

    {{-- THE BRIEF --}}
    <div class="xl:col-span-2 rounded-2xl bg-white border border-[#C8D3E0] overflow-hidden">

        <div class="px-6 py-5 border-b border-[#E8EEF4] flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-xl font-semibold text-slate-900">{{ $assignment->title }}</h2>
                <p class="text-xs text-slate-400 mt-1">
                    {{ $course->code }} · {{ $course->name }}
                    @if($assignment->week) · {{ __('Week :number', ['number' => $assignment->week]) }} @endif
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
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Due') }}</p>
                    <p class="text-sm mt-1 {{ $overdue ? 'text-rose-700 font-medium' : 'text-slate-800' }}">
                        {{ $due?->format('d M Y, g:i A') ?? __('No deadline set') }}
                    </p>
                    @if($due)
                        <p class="text-xs text-slate-400 mt-0.5">{{ $due->diffForHumans() }}</p>
                    @endif
                </div>

                <div>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Marks') }}</p>
                    <p class="text-sm text-slate-800 mt-1">
                        {{ $assignment->total_marks ? __(':count marks', ['count' => $assignment->total_marks]) : __('Not weighted') }}
                    </p>
                </div>

                <div>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Set by') }}</p>
                    <p class="text-sm text-slate-800 mt-1">{{ $course->lecturer?->name ?? __('Unassigned') }}</p>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E8EEF4]">
                <p class="text-[10px] uppercase tracking-widest text-slate-400 mb-2">{{ __('Brief') }}</p>
                @if($assignment->description)
                    {{-- whitespace-pre-line, because a brief typed with line
                         breaks should keep them rather than collapsing into
                         one paragraph. max-w-prose caps the measure: the
                         card is wide now, and a line of text that runs the
                         full width of a monitor is genuinely hard to read. --}}
                    <p class="text-base text-slate-700 leading-relaxed whitespace-pre-line max-w-prose">{{ $assignment->description }}</p>
                @else
                    <p class="text-sm text-slate-400">{{ __('No brief was written for this assignment.') }}</p>
                @endif
            </div>

        </div>
    </div>

    {{-- YOUR SUBMISSION --}}
    <div class="rounded-2xl bg-white border border-[#C8D3E0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E8EEF4]">
            <h3 class="font-semibold text-slate-900">{{ __('Your submission') }}</h3>
        </div>

        <div class="px-6 py-5">

            {{-- Confirmation lands here rather than at the top of the page:
                 this is the card the student was just looking at. --}}
            @if(session('success'))
                <div class="mb-5 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @error('file')
                <div class="mb-5 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                    {{ $message }}
                </div>
            @enderror

            @if(! $submission)
                <div class="flex items-start gap-3">
                    <span class="rounded-lg {{ $overdue ? 'bg-rose-50 text-rose-600' : 'bg-[#E8EEF4] text-slate-500' }} p-2 flex-shrink-0">
                        @include('partials.icon', ['name' => $overdue ? 'alert' : 'modules'])
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-800">
                            {{ $overdue ? __('The deadline has passed and you have not handed anything in.') : __('Nothing handed in yet.') }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $overdue
                                ? __('You can still hand in. Your lecturer will see that it arrived late.')
                                : __('Upload your work below. You can add or remove files freely until it is marked.') }}
                        </p>
                    </div>
                </div>
            @else
                <div class="space-y-5">

                    {{-- THE WORK ITSELF --}}
                    @if($submission->hasFiles())
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 mb-2">
                                {{ trans_choice(':count file attached|:count files attached', $submission->files->count(), ['count' => $submission->files->count()]) }}
                            </p>

                            <div class="space-y-2">
                                @foreach($submission->files as $file)
                                    <div class="rounded-lg border border-[#C8D3E0] bg-[#F7FAFC] px-4 py-3 flex items-center gap-3">
                                        <span class="rounded-lg bg-[#E8EEF4] text-[var(--brand)] p-2 flex-shrink-0">
                                            @include('partials.icon', ['name' => 'modules', 'class' => 'w-4 h-4'])
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-slate-800 truncate">{{ $file->original_name }}</p>
                                            <p class="text-xs text-slate-400">
                                                {{ $file->sizeLabel() }}{{ $file->sizeLabel() ? ' · ' : '' }}{{ $file->created_at?->diffForHumans() }}
                                            </p>
                                        </div>

                                        <a href="{{ route('submissions.file', $file) }}"
                                           class="text-xs font-medium text-[var(--brand)] hover:underline flex-shrink-0">
                                            {{ __('Download') }}
                                        </a>

                                        {{-- Removing is its own deliberate act, and closes
                                             with the rest of the submission once marked. --}}
                                        @if($submission->isOpenToReplacement())
                                            <button type="button"
                                                    @click="ask(@js(route('submissions.file.destroy', $file)),
                                                                @js(__('Remove :name from this submission?', ['name' => $file->original_name])),
                                                                @js(__('It will no longer be part of what your lecturer marks. You can attach it again before this is marked.')),
                                                                @js(__('Remove')))"
                                                    class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors flex-shrink-0">
                                                {{ __('Remove') }}
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Handed in') }}</p>
                            <p class="text-sm text-slate-800 mt-1">
                                {{ $submission->submitted_at?->format('d M Y, g:i A') ?? __('Date not recorded') }}
                            </p>
                            @if($submission->submitted_at && $due && $submission->submitted_at->gt($due))
                                @php
                                    // Absolute, so it reads "3 days 4 hours" rather than
                                    // "3 days after". Two parts: days and hours is what a
                                    // student needs, and adding minutes and seconds to a
                                    // week-old submission only buries it.
                                    $lateBy = $due->diffForHumans($submission->submitted_at, [
                                        'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
                                        'parts' => 2,
                                    ]);
                                @endphp
                                {{-- Rose, not amber. A missed deadline is not a caution,
                                     and it already shares the amber with "due today",
                                     which is the opposite situation. --}}
                                <p class="text-xs font-medium text-rose-700 mt-1">{{ __('Late Submission') }}</p>
                                <p class="text-xs text-rose-600">
                                    {{ __(':duration after the deadline', ['duration' => $lateBy]) }}
                                </p>
                            @endif
                        </div>

                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Result') }}</p>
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
                                <p class="text-sm text-slate-500 mt-1">{{ __('Not marked yet') }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E8EEF4]">
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 mb-2">{{ __('Feedback') }}</p>
                        @if($submission->feedback)
                            <p class="text-base text-slate-700 leading-relaxed whitespace-pre-line">{{ $submission->feedback }}</p>
                        @else
                            <p class="text-sm text-slate-400">
                                {{ $submission->hasScore() ? __('No written feedback was left.') : __('Feedback appears once this is marked.') }}
                            </p>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ADD MORE --}}
            {{-- Closed once a mark exists: the mark refers to a particular
                 set of files, and changing it underneath would leave the
                 two describing different things. --}}
            @php
                $slots = $submission?->remainingFileSlots() ?? \App\Models\Submission::MAX_FILES;
            @endphp

            @if(! $submission || $submission->isOpenToReplacement())
                @if($slots > 0)
                    <form method="POST"
                          action="{{ route('student.submissions.store', [$course, $assignment]) }}"
                          enctype="multipart/form-data"
                          class="mt-5 pt-5 border-t border-[#E8EEF4] space-y-3">
                        @csrf

                        <p class="text-[10px] uppercase tracking-widest text-slate-400">
                            {{ $submission?->hasFiles() ? __('Add another file') : __('Hand in your work') }}
                        </p>

                        @error('files')
                            <p class="text-xs text-rose-600">{{ $message }}</p>
                        @enderror

                        @include('partials.dropzone', [
                            'inputId' => 'submission-files',
                            'buttonLabel' => $submission?->hasFiles() ? 'Add files' : 'Hand in',
                            'accept' => '.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.png,.jpg,.jpeg',
                            'hint' => __('Document, spreadsheet, slides, zip or image · up to 10 MB each'),
                            'multiple' => true,
                            'max' => $slots,
                        ])
                    </form>
                @else
                    <p class="mt-5 pt-5 border-t border-[#E8EEF4] text-xs text-slate-400">
                        {{ trans_choice('That is the most this assignment will take — :count file. Remove one to attach another.|That is the most this assignment will take — :count files. Remove one to attach another.', \App\Models\Submission::MAX_FILES, ['count' => \App\Models\Submission::MAX_FILES]) }}
                    </p>
                @endif
            @elseif($submission->hasFiles())
                <p class="mt-5 pt-5 border-t border-[#E8EEF4] text-xs text-slate-400">
                    {{ __('This has been marked, so it can no longer be changed. Speak to your lecturer if something is wrong with it.') }}
                </p>
            @endif
        </div>
    </div>

    </div>{{-- /grid --}}

    @include('pages.admin._confirm-delete')

</div>
@endsection
