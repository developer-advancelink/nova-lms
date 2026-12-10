@extends('layouts.app')

@section('title', __('Your results'))
@section('page-title', __('My profile'))

@section('content')

<div class="mx-auto max-w-3xl space-y-5">

    @if(! $profile->isComplete())

        <div class="rounded-2xl bg-white p-8 shadow-sm">
            <h2 class="text-2xl font-semibold text-slate-900">{{ __('Nothing here yet') }}</h2>
            <p class="mt-3 text-[15px] leading-relaxed text-slate-600">
                {{ __('You have not finished the questionnaire. There is no hurry, and no one is marked down for leaving it.') }}
            </p>
            <a href="{{ route('profiling.intro') }}"
               class="mt-6 inline-flex min-h-[2.75rem] items-center rounded-lg bg-[var(--brand)] px-7 text-sm font-semibold text-white transition-colors hover:bg-[var(--brand-hover)]">
                {{ $profile->isInProgress() ? __('Carry on where you stopped') : __('Start') }}
            </a>
        </div>

    @else

        <div>
            <h2 class="text-3xl font-semibold leading-tight text-white">{{ __('What you told us') }}</h2>
            <p class="mt-2 text-sm text-slate-300">{{ $profile->roundLabel() }} &middot; {{ $profile->completed_at->diffForHumans() }}</p>
            <p class="mt-4 max-w-prose text-[15px] leading-relaxed text-slate-200">
                {{ __('This is your own copy, in plain words. Your counsellor has the same answers and will go through them with you — nothing here is decided without you in the room.') }}
            </p>
        </div>

        {{-- Their own words back to them, not the banded chart. A cut-off
             read alone says something a counsellor would never say. --}}
        <div class="rounded-2xl bg-white px-8 pb-2 pt-6 shadow-sm">
            <h3 class="text-lg font-semibold text-slate-900">{{ __('How you see yourself') }}</h3>

            @foreach($reading->inPlainWords() as $area)
                <div class="flex flex-wrap items-baseline justify-between gap-3 border-t border-[var(--line)] py-4 first:border-t-0">
                    <p class="flex-1 text-[15px] leading-snug text-slate-600">{{ $area['text'] }}</p>

                    @php
                        $tone = [
                            'strength' => ['bg-emerald-50 text-emerald-700', __('A strength')],
                            'talk'     => ['bg-amber-50 text-amber-800', __('To talk about')],
                            'skipped'  => ['bg-[var(--surface)] text-slate-400', __('Skipped')],
                        ][$area['tone']];
                    @endphp

                    <span class="flex-none rounded-full px-3 py-1 text-[11px] {{ $tone[0] }}">{{ $tone[1] }}</span>
                </div>
            @endforeach
        </div>

        {{-- Only once there is something to compare against. A first
             sitting has no story, and inventing one from a single reading
             is exactly the overreach the whole feature avoids. --}}
        @if($comparison)
            <div class="rounded-2xl bg-white p-8 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('What has changed since last time') }}</h3>

                @if($comparison->nothingMoved())
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-600">
                        {{ __('Your answers are much the same as last time. That is not a bad thing — it just means nothing much has shifted since you last sat down with this.') }}
                    </p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach($comparison->inPlainWords() as $change)
                            <li class="flex items-start gap-3 text-[15px] leading-snug text-slate-600">
                                <span aria-hidden="true" class="mt-1.5 h-2 w-2 flex-none rounded-full {{ $change['tone'] === 'better' ? 'bg-emerald-600' : 'bg-amber-500' }}"></span>
                                {{ $change['text'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="mt-5 border-t border-[var(--line)] pt-4 text-xs leading-relaxed text-slate-400">
                    {{ __('Comparing two sittings says more than either one on its own. Nothing here is a score, and none of it is held against you.') }}
                </p>
            </div>
        @endif

        {{-- The promise on this page, kept where they can see it was. --}}
        @if($profile->hasNote())
            <div class="rounded-2xl bg-white p-8 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('What you said about this') }}</h3>
                <p class="mt-3 whitespace-pre-line text-[15px] leading-relaxed text-slate-600">{{ $profile->participant_note }}</p>
                <p class="mt-4 border-t border-[var(--line)] pt-3 text-xs text-slate-400">
                    {{ __('Written down :when. It sits beside your result, and anyone reading your profile sees it.', [
                        'when' => $profile->noted_at?->diffForHumans(),
                    ]) }}
                </p>
            </div>
        @endif

        <div class="rounded-2xl bg-white p-8 shadow-sm">
            <h3 class="text-lg font-semibold text-slate-900">{{ __('What happens next') }}</h3>
            <ul class="mt-4 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-600">
                <li>{{ __('Your counsellor reads this with the rest of your file and talks it through with you.') }}</li>
                <li>{{ __('They draw up a plan of training and support. You can disagree with any of it.') }}</li>
                <li>{{ __('You answer the same questions again in six months, so you can see what has changed.') }}</li>
            </ul>
        </div>

        <div class="rounded-2xl bg-amber-50 px-6 py-5">
            <p class="text-sm leading-relaxed text-amber-900">
                <strong class="font-semibold">{{ __('A starting point, not a verdict.') }}</strong>
                {{ __('This comes from your own answers. It is not a diagnosis, it does not change your risk level, and it is never used for discipline, privileges or release. If something here is wrong, say so and it gets written down next to the result.') }}
            </p>
        </div>

        {{-- Who has looked. The lock line below used to be the whole
             answer to "who can see this", which is a policy; this is the
             record. --}}
        @if($readBy->isNotEmpty())
            <div class="rounded-2xl bg-white px-8 py-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Who has read this') }}</h3>
                <div class="mt-3">
                    @foreach($readBy as $access)
                        <div class="flex items-baseline justify-between gap-4 border-b border-[var(--surface)] py-2.5 last:border-b-0">
                            <span class="text-[13px] text-slate-700">{{ $access->reader?->name ?? __('A removed account') }}</span>
                            <span class="text-xs text-slate-400">{{ $access->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <p class="flex items-center gap-2 text-xs text-slate-300">
            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <rect x="4" y="10" width="16" height="11" rx="2" />
                <path stroke-linecap="round" d="M8 10V7a4 4 0 018 0v3" />
            </svg>
            {{ __('You and your counsellor. Not other students.') }}
        </p>

    @endif
</div>

@endsection
