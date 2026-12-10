@extends('layouts.app')

@section('title', __('Caseload'))
@section('page-title', __('Caseload'))

@section('content')

<div class="space-y-5">

    @include('partials.profiling-oversight')
    @include('partials.profiling-caseload-nav', ['current' => 'caseload'])

    @php
        $stats = [
            ['label' => __('Plans awaiting approval'), 'value' => $awaiting, 'note' => __('Drafts needing your signature'), 'dot' => 'bg-rose-600'],
            ['label' => __('Active plans'),            'value' => $active,   'note' => __('Approved and running'),        'dot' => 'bg-emerald-600'],
            ['label' => __('Profiles completed'),      'value' => $profiled, 'note' => __('Of :total participants', ['total' => $rows->count()]), 'dot' => null],
            ['label' => __('Put aside'),               'value' => $declined, 'note' => __('Raise at the next session'),   'dot' => null],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($stats as $stat)
            <div class="rounded-2xl bg-white px-5 py-4 shadow-sm">
                <p class="flex items-center gap-2 text-[13px] text-slate-600">
                    @if($stat['dot'])<span aria-hidden="true" class="h-2 w-2 rounded-full {{ $stat['dot'] }}"></span>@endif
                    {{ $stat['label'] }}
                </p>
                <p class="mt-2 text-4xl font-semibold leading-none text-slate-900">{{ $stat['value'] }}</p>
                <p class="mt-2 text-xs text-slate-400">{{ $stat['note'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem] items-start">

        {{-- Work outstanding, worst first. A counsellor arriving in the
             morning wants the person who said they have felt low most days
             for a fortnight, not the 46 plans running fine. --}}
        <section class="rounded-2xl bg-white px-6 pb-2 pt-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-3 pb-2">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('Needs your attention') }}</h2>
                <p class="text-xs text-slate-400">{{ trans_choice(':count item|:count items', count($attention), ['count' => count($attention)]) }}</p>
            </div>

            @forelse($attention as $item)
                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[var(--line)] py-4">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <span aria-hidden="true" class="mt-1.5 h-2 w-2 flex-none rounded-full {{ $item['urgent'] ? 'bg-rose-600' : 'bg-amber-500' }}"></span>
                        <div class="min-w-0">
                            <p class="text-sm text-slate-900">
                                <span class="font-medium">{{ $item['student']->name }}</span>
                                <span class="text-slate-400">·</span> {{ $item['title'] }}
                            </p>
                            <p class="mt-1 text-[13px] text-slate-500">{{ $item['detail'] }}</p>
                        </div>
                    </div>
                    <a href="{{ $item['route'] }}" class="flex-none text-[13px] font-medium text-[var(--brand)] hover:underline">
                        {{ $item['action'] }} &rarr;
                    </a>
                </div>
            @empty
                <p class="border-t border-[var(--line)] py-8 text-center text-sm text-slate-400">
                    {{ __('Nothing waiting. Every plan is signed and no profile is flagged.') }}
                </p>
            @endforelse
        </section>

        <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('Readiness to change') }}</h2>
            <p class="mt-0.5 text-xs text-slate-400">{{ __('Self-report at intake') }}</p>

            @php
                $tone = [
                    __('Ready to act')   => 'bg-[var(--brand)]',
                    __('Getting ready')  => 'bg-slate-500',
                    __('Not yet')        => 'bg-amber-500',
                    __('Not answered')   => 'bg-[var(--line)]',
                ];
                $sum = max(1, array_sum($readiness));
            @endphp

            <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-[var(--surface)]">
                @foreach($readiness as $stage => $count)
                    @if($count > 0)
                        <span aria-hidden="true" class="{{ $tone[$stage] ?? 'bg-slate-300' }}" style="width: {{ $count / $sum * 100 }}%"></span>
                    @endif
                @endforeach
            </div>

            <div class="mt-4 space-y-2">
                @foreach($readiness as $stage => $count)
                    <div class="flex items-center justify-between gap-3 text-[13px]">
                        <span class="flex items-center gap-2 text-slate-600">
                            <span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm {{ $tone[$stage] ?? 'bg-slate-300' }}"></span>{{ $stage }}
                        </span>
                        <span class="font-medium text-slate-900">{{ $count }}</span>
                    </div>
                @endforeach
            </div>

            <p class="mt-5 border-t border-[var(--line)] pt-4 text-xs leading-relaxed text-slate-400">
                {{ __('Anyone not yet ready starts with one-to-one motivational work rather than a group.') }}
            </p>
        </section>
    </div>
</div>

@endsection
