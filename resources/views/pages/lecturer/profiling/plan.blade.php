@extends('layouts.app')

@section('title', __('Rehabilitation plan'))
@section('page-title', __('Rehabilitation plan'))

@section('content')

@php
    $needs = $plan?->needs ?? \App\Support\Profiling\Needs::defaults($profile);
    $hints = \App\Support\Profiling\Needs::hints($profile);
    $reading = $profile?->isComplete() ? $profile->reading() : null;
@endphp

<div class="space-y-5">

    @if(session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @include('partials.profiling-oversight')

    <div class="flex flex-wrap items-center justify-between gap-5 rounded-2xl bg-white px-6 py-5 shadow-sm">
        <div class="flex items-center gap-4">
            @include('partials.avatar', ['user' => $student, 'class' => 'w-14 h-14 rounded-xl'])
            <div>
                <h2 class="text-xl font-semibold text-slate-900">{{ $student->name }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $student->departmentEnum()?->pillClasses() ?? 'bg-[var(--surface)] text-slate-600' }}">
                        {{ $student->roleLabel() }}
                    </span>
                    <a href="{{ route('profiling.review', $student) }}" class="text-sm text-[var(--brand)] hover:underline">
                        {{ __('Open psychological profile') }}
                    </a>
                </div>
            </div>
        </div>

        <div class="text-right">
            <p class="text-[11px] uppercase tracking-widest text-slate-400">{{ __('Plan status') }}</p>
            <p class="mt-1 inline-flex items-center gap-2 text-sm text-slate-900">
                <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $plan?->isApproved() ? 'bg-emerald-600' : ($plan?->isDraft() ? 'bg-rose-600' : 'bg-slate-300') }}"></span>
                {{ $plan?->status() ?? __('Not started') }}
            </p>
            @if($plan?->isApproved())
                <p class="mt-1 text-xs text-slate-400">
                    {{ __('Approved by :name :when', ['name' => $plan->approvedBy?->name ?? __('a counsellor'), 'when' => $plan->approved_at->diffForHumans()]) }}
                </p>
            @endif
        </div>
    </div>

    {{-- The needs, and the only control on this page that creates a plan.
         Rated by the counsellor; the profile points, it does not rate. --}}
    <form method="POST" action="{{ route('profiling.plan.draft', $student) }}" class="rounded-2xl bg-white px-6 py-5 shadow-sm">
        @csrf

        <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[var(--line)] pb-4">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('Needs ratings') }}</h2>
            <p class="max-w-prose text-xs text-slate-400">
                {{ __('Rated from the records and the interview. Where the profile points elsewhere, it says so — you decide.') }}
            </p>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach(\App\Support\Profiling\Needs::ALL as $key => $label)
                <fieldset class="rounded-xl border border-[var(--line)] px-4 py-3">
                    <legend class="sr-only">{{ __($label) }}</legend>
                    <p class="text-[13px] text-slate-900">{{ __($label) }}</p>
                    <p class="mt-0.5 text-[10px] {{ isset($hints[$key]) ? 'text-amber-700' : 'text-slate-400' }}">
                        {{ $hints[$key] ?? __('From the records') }}
                    </p>

                    <div class="mt-3 flex overflow-hidden rounded-lg border border-[var(--line)]">
                        @foreach(\App\Support\Profiling\Needs::LEVELS as $level)
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" name="needs[{{ $key }}]" value="{{ $level }}"
                                       class="peer sr-only" @checked(($needs[$key] ?? null) === $level)>
                                <span class="flex min-h-[2.125rem] items-center justify-center px-2 text-[12px] text-slate-600
                                             transition-colors hover:bg-[var(--surface)]
                                             peer-checked:bg-[var(--brand)] peer-checked:font-medium peer-checked:text-white">
                                    {{ __($level) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-[var(--line)] pt-5">
            <p class="text-[13px] text-slate-600">
                {{ $plan?->isApproved()
                    ? __('Revising the needs draws up a new draft and withdraws your approval.')
                    : __('Confirming these needs drafts a plan. Nothing starts until you approve it.') }}
            </p>
            <button type="submit"
                    class="flex-none rounded-lg bg-[var(--brand)] px-7 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--brand-hover)]">
                {{ $plan ? __('Re-draft the plan') : __('Confirm needs and draft a plan') }}
            </button>
        </div>
    </form>

    @if($plan?->programmes)

        <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('Suggested programmes') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Each says why it is here') }}</p>
            </div>

            @if(! $plan->isApproved())
                <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3">
                    <p class="text-[13px] text-rose-800">{{ __('Draft. Nothing starts until you approve this plan.') }}</p>
                </div>
            @endif

            @if($reading?->moodFlag())
                <div class="mt-3 rounded-xl bg-amber-50 px-4 py-3">
                    <p class="text-[13px] leading-relaxed text-amber-900">
                        <strong class="font-semibold">{{ __('Wellbeing first:') }}</strong>
                        {{ __('low mood on more than half the days. A psychologist reviews within 48 hours, before any programme starts.') }}
                    </p>
                </div>
            @endif

            @foreach($plan->programmes as $i => $programme)
                <div class="flex flex-wrap items-start gap-4 border-t border-[var(--line)] py-4">
                    <span aria-hidden="true" class="mt-0.5 inline-flex h-6 w-6 flex-none items-center justify-center rounded-full bg-[var(--surface)] text-[11px] text-slate-500">
                        {{ $i + 1 }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-slate-900">{{ $programme['name'] }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">{{ $programme['need'] }}</p>
                        <p class="mt-1.5 text-[13px] leading-snug text-slate-600">{{ $programme['why'] }}</p>
                    </div>
                    <div class="flex-none text-right">
                        <p class="text-xs text-slate-500">{{ $programme['length'] }}</p>
                        @if($programme['required'])
                            <p class="mt-1 text-[11px] text-slate-400">{{ __('Required') }}</p>
                        @endif
                    </div>
                </div>
            @endforeach

            @if(! $plan->isApproved())
                <form method="POST" action="{{ route('profiling.plan.approve', $student) }}"
                      class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-[var(--line)] pt-5">
                    @csrf
                    <p class="text-[13px] text-slate-600">
                        {{ trans_choice(':count programme|:count programmes', count($plan->programmes), ['count' => count($plan->programmes)]) }}
                        · {{ __('approving adds :name to the active caseload', ['name' => $student->name]) }}
                    </p>
                    <button type="submit"
                            class="flex-none rounded-lg bg-[var(--brand)] px-7 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--brand-hover)]">
                        {{ __('Approve plan') }}
                    </button>
                </form>
            @endif
        </section>

    @endif
</div>

@endsection
