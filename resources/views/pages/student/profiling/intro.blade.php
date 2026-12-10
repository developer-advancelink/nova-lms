@extends('layouts.app')

@section('title', __('Getting to know you'))
@section('page-title', __('Questionnaire'))

@section('content')

<div class="mx-auto max-w-3xl">
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] px-8 py-4">
            <p class="text-[11px] uppercase tracking-widest text-slate-400">{{ __('Getting to know you') }}</p>
            <p class="text-xs text-slate-400">{{ __(':count statements · about 4 minutes', ['count' => $total]) }}</p>
        </div>

        <div class="px-8 py-10">
            <h2 class="text-3xl font-semibold leading-tight text-slate-900">{{ __('Getting to know you') }}</h2>

            <p class="mt-6 max-w-prose text-[15px] leading-relaxed text-slate-600">
                {{ __(':count short statements about how you act, how you see things and how you have been feeling. There are no right or wrong answers, and you can skip any of them.', ['count' => $total]) }}
            </p>

            <p class="mt-4 max-w-prose text-[15px] leading-relaxed text-slate-600">
                {{ __('Answer for how you really are, not how you think you should be. Your answers help your counsellor plan support that fits you.') }}
            </p>

            <div class="mt-6 rounded-xl bg-amber-50 px-5 py-4">
                <p class="text-sm leading-relaxed text-amber-900">
                    <strong class="font-semibold">{{ __('This is not a test, and it does not affect privileges or release.') }}</strong>
                    {{ __('Skip anything you would rather not answer, stop whenever you like, or say no.') }}
                </p>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-[var(--line)] pt-6">
                <a href="{{ route('profiling.part', $resumeAt ?? 1) }}"
                   class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-[var(--brand)] px-7 text-sm font-semibold text-white transition-colors hover:bg-[var(--brand-hover)]">
                    {{ $resumeAt ? __('Carry on where you stopped') : __('Start') }}
                </a>

                <form method="POST" action="{{ route('profiling.defer') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-[var(--line)] bg-white px-5 text-sm text-slate-600 transition-colors hover:bg-[var(--surface)]">
                        {{ __('Not now') }}
                    </button>
                </form>

                @if($profile->isComplete())
                    <a href="{{ route('profiling.results') }}" class="text-sm text-[var(--brand)] underline">
                        {{ __('See my results') }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
