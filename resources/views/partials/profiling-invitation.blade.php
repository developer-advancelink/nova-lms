{{--
    The invitation on a student's dashboard.

    An invitation, not a demand. The brief this was built from was explicit
    that refusal is never penalised and that pressure is what produces
    answers aimed at looking good — which lowers confidence in the profile
    and makes it worth less to the counsellor than no profile at all. So:
    "Not now" sits beside "Start", and the card disappears once either has
    been used rather than following the person around the product.

    Renders nothing where profiling is off, so the dashboards can include it
    unconditionally.
--}}
@php
    $enabled = config('tenant.features.profiling', false);
    $profile = $enabled ? Auth::user()->psychologicalProfile : null;
@endphp

@if($enabled && $profile?->isComplete())

    {{-- Done. Said once, quietly, with the way back to the result -- the
         alternative was a dashboard that mentioned the questionnaire only
         while it was outstanding, so finishing it made the whole feature
         disappear from the screen the person actually looks at. --}}
    <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white px-6 py-5 shadow-sm">
        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ __('Thank you — that is done') }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ __('Your counsellor will go through it with you at your next session.') }}
            </p>
        </div>
        <a href="{{ route('profiling.results') }}"
           class="inline-flex min-h-[2.5rem] flex-none items-center rounded-lg border border-[var(--line)] bg-white px-4 text-[13px] text-slate-600 transition-colors hover:bg-[var(--surface)]">
            {{ __('See my results') }}
        </a>
    </section>

@elseif($enabled && ! $profile?->isComplete())

    @if($profile?->isDeferred())

        <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white px-6 py-5 shadow-sm">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ __('Put aside for now') }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Your counsellor will raise it at your next session. Nothing is recorded against you.') }}
                </p>
            </div>
            <a href="{{ route('profiling.intro') }}"
               class="inline-flex min-h-[2.5rem] flex-none items-center rounded-lg border border-[var(--line)] bg-white px-4 text-[13px] text-slate-600 transition-colors hover:bg-[var(--surface)]">
                {{ __('Do it now') }}
            </a>
        </section>

    @else

        <section class="rounded-2xl bg-white px-6 py-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">{{ __('Getting to know you') }}</h2>

            <p class="mt-2 max-w-prose text-sm leading-relaxed text-slate-600">
                {{ __(':count short statements, about four minutes. Your answers help your counsellor plan training and support that fit you.', ['count' => $total]) }}
            </p>

            <div class="mt-4 max-w-prose rounded-xl bg-amber-50 px-4 py-3">
                <p class="text-[13px] leading-relaxed text-amber-900">
                    <strong class="font-semibold">{{ __('This is not a test, and it does not affect privileges or release.') }}</strong>
                    {{ __('Skip anything you would rather not answer, stop whenever you like, or say no.') }}
                </p>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a href="{{ route('profiling.intro') }}"
                   class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-[var(--brand)] px-6 text-[13px] font-semibold text-white transition-colors hover:bg-[var(--brand-hover)]">
                    {{ $profile?->isInProgress() ? __('Carry on where you stopped') : __('Start') }}
                </a>

                <form method="POST" action="{{ route('profiling.defer') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-[var(--line)] bg-white px-4 text-[13px] text-slate-600 transition-colors hover:bg-[var(--surface)]">
                        {{ __('Not now') }}
                    </button>
                </form>

                <p class="text-xs text-slate-400">{{ __('Read aloud · Bahasa Melayu · do it with a counsellor') }}</p>
            </div>
        </section>

    @endif
@endif
