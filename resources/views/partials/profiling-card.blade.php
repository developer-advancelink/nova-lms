{{--
    The psychological profile, on your own account page.

    Your details first and the result behind a button, rather than a chart
    opening in your face the moment you look at your own profile. The
    questionnaire asks about temper, low mood and whether you own what you
    did; a page that answers those unprompted every time you come to change
    your password is not a page anybody wants.

    Renders nothing where profiling is off, or for anyone but the student
    whose profile it is: a lecturer reaches a student's through the module
    roster, where they already know who they are looking for.
--}}
@php
    $user = Auth::user();
    $showCard = config('tenant.features.profiling', false) && $user->isStudent();
    $profile = $showCard ? $user->psychologicalProfile : null;
@endphp

@if($showCard)
    <div class="rounded-2xl bg-white shadow-sm overflow-hidden">

        <div class="px-6 py-4 border-b border-[var(--line)] flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Psychological profile') }}</h2>

            @if($profile?->isComplete())
                <span class="text-xs text-slate-400">
                    {{ __('Completed :when', ['when' => $profile->completed_at->diffForHumans()]) }}
                </span>
            @endif
        </div>

        <div class="p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="max-w-prose">
                @if($profile?->isComplete())
                    <p class="text-sm leading-relaxed text-slate-600">
                        {{ __('Your own copy of what you told us, in plain words. Your counsellor has the same answers.') }}
                    </p>
                    <p class="mt-1.5 text-xs text-slate-400">
                        {{ __('Visible to you and your counsellor. Not to other students.') }}
                    </p>
                @elseif($profile?->isInProgress())
                    <p class="text-sm leading-relaxed text-slate-600">
                        {{ __('You have started and not finished. Nothing is scored until the last part is done.') }}
                    </p>
                @elseif($profile?->isDeferred())
                    <p class="text-sm leading-relaxed text-slate-600">
                        {{ __('Put aside for now. Your counsellor will raise it at your next session, and nothing is recorded against you.') }}
                    </p>
                @else
                    <p class="text-sm leading-relaxed text-slate-600">
                        {{ __('A short questionnaire that helps your counsellor plan training and support that fit you. It is not a test, and it does not affect privileges or release.') }}
                    </p>
                @endif
            </div>

            @if($profile?->isComplete())
                <a href="{{ route('profiling.results') }}"
                   class="flex-none rounded-lg bg-[var(--brand)] px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-[var(--brand-hover)]">
                    {{ __('View results') }}
                </a>
            @else
                <a href="{{ route('profiling.intro') }}"
                   class="flex-none rounded-lg border border-[var(--line)] bg-white px-5 py-2.5 text-sm text-slate-600 transition-colors hover:bg-[var(--surface)]">
                    {{ $profile?->isInProgress() ? __('Carry on where you stopped') : __('Start') }}
                </a>
            @endif
        </div>
    </div>
@endif
