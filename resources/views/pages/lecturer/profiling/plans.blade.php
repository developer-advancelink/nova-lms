@extends('layouts.app')

@section('title', __('Individual plans'))
@section('page-title', __('Individual plans'))

@section('content')

<div class="space-y-5">

    @include('partials.profiling-oversight')
    @include('partials.profiling-caseload-nav', ['current' => 'plans'])

    <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">

        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('Individual plans') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Select a row to open the person&rsquo;s profile') }}</p>
        </div>

        @php
            $filters = [
                'all'        => __('All'),
                'awaiting'   => __('Awaiting approval'),
                'active'     => __('Active'),
                'no-profile' => __('No profile yet'),
            ];
        @endphp

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach($filters as $key => $label)
                <a href="{{ route('profiling.plans', $key === 'all' ? [] : ['show' => $key]) }}"
                   class="rounded-full px-4 py-2 text-xs transition-colors
                          {{ $filter === $key
                                ? 'bg-[var(--brand)] font-medium text-white'
                                : 'border border-[var(--line)] bg-white text-slate-600 hover:bg-[var(--surface)]' }}">
                    {{ $label }} <span class="opacity-60">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>

        <div class="mt-5 overflow-x-auto">
            <div class="min-w-[56rem]">

                <div class="flex gap-4 border-b border-[var(--line)] px-3 pb-2 text-[10px] uppercase tracking-widest text-slate-400">
                    <span class="w-56 flex-none">{{ __('Participant') }}</span>
                    <span class="w-28 flex-none">{{ __('Profile') }}</span>
                    <span class="w-32 flex-none">{{ __('Confidence') }}</span>
                    <span class="w-36 flex-none">{{ __('Readiness') }}</span>
                    <span class="flex-1">{{ __('Top needs') }}</span>
                    <span class="w-36 flex-none">{{ __('Plan') }}</span>
                </div>

                @forelse($rows as $row)
                    @php
                        $profile = $row['profile'];
                        $reading = $row['reading'];
                        $plan = $row['plan'];

                        $profileState = match (true) {
                            $profile?->isComplete()   => __('Complete'),
                            $profile?->isDeferred()   => __('Put aside'),
                            $profile?->isInProgress() => __('In progress'),
                            default                   => __('Not started'),
                        };

                        $top = collect($plan?->needs ?? [])
                            ->filter(fn ($level) => $level === \App\Support\Profiling\Needs::HIGH)
                            ->keys()
                            ->map(fn ($key) => __(\App\Support\Profiling\Needs::ALL[$key] ?? $key));
                    @endphp

                    <a href="{{ route('profiling.review', $row['student']) }}"
                       class="flex items-center gap-4 border-b border-[var(--surface)] px-3 py-3.5 text-sm transition-colors hover:bg-[var(--surface)]">

                        <span class="w-56 flex-none">
                            <span class="block font-medium text-slate-900">{{ $row['student']->name }}</span>
                            <span class="block text-xs text-slate-400">{{ $row['student']->id_number ?: $row['student']->email }}</span>
                        </span>

                        <span class="w-28 flex-none text-[13px] text-slate-600">{{ $profileState }}</span>

                        <span class="w-32 flex-none text-[13px] {{ $reading?->hasLowConfidence() ? 'text-amber-700' : 'text-slate-500' }}">
                            @if($reading) {{ $reading->hasLowConfidence() ? __('Low') : __('Good') }} @else &mdash; @endif
                        </span>

                        <span class="w-36 flex-none text-[13px] text-slate-600">
                            {{ $reading?->readinessStage() ?? '—' }}
                            @if($reading?->moodFlag())
                                <span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] text-amber-800">{{ __('mood') }}</span>
                            @endif
                        </span>

                        <span class="flex flex-1 flex-wrap gap-1">
                            @forelse($top as $need)
                                <span class="rounded bg-[var(--surface)] px-2 py-0.5 text-[11px] text-slate-600">{{ $need }}</span>
                            @empty
                                <span class="text-[13px] text-slate-300">&mdash;</span>
                            @endforelse
                        </span>

                        <span class="w-36 flex-none">
                            @if($plan?->isApproved())
                                <span class="inline-flex items-center gap-1.5 text-[13px] text-emerald-700">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-emerald-600"></span>{{ __('Active') }}
                                </span>
                            @elseif($plan?->isDraft())
                                <span class="inline-flex items-center gap-1.5 text-[13px] text-rose-700">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-rose-600"></span>{{ __('Awaiting approval') }}
                                </span>
                            @else
                                <span class="text-[13px] text-slate-400">{{ __('Not started') }}</span>
                            @endif
                        </span>
                    </a>
                @empty
                    <p class="py-12 text-center text-sm text-slate-400">{{ __('Nobody matches that filter.') }}</p>
                @endforelse
            </div>
        </div>

        <p class="mt-4 text-xs text-slate-400">
            {{ trans_choice('Showing :count participant|Showing :count participants', $rows->count(), ['count' => $rows->count()]) }}
        </p>
    </section>
</div>

@endsection
