@extends('layouts.app')

@section('title', __('Programmes & pathways'))
@section('page-title', __('Programmes & pathways'))

@section('content')

<div class="space-y-5">

    @include('partials.profiling-oversight')
    @include('partials.profiling-caseload-nav', ['current' => 'programmes'])

    <div class="grid gap-5 xl:grid-cols-2 items-start">

        <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-3 pb-4">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('Needs across the caseload') }}</h2>
                <p class="text-xs text-slate-400">{{ __('From confirmed assessments only') }}</p>
            </div>

            @php $scale = max(1, $total); @endphp

            @foreach($needTally as $key => $counts)
                @php $sum = $counts['High'] + $counts['Moderate']; @endphp
                <div class="flex items-center gap-4 py-2">
                    <span class="w-44 flex-none text-[13px] text-slate-600">{{ __(\App\Support\Profiling\Needs::ALL[$key]) }}</span>
                    <span class="flex h-2.5 flex-1 overflow-hidden rounded-sm bg-[var(--surface)]">
                        <span aria-hidden="true" class="bg-[var(--accent)]" style="width: {{ $counts['High'] / $scale * 100 }}%"></span>
                        <span aria-hidden="true" class="bg-[var(--brand)]" style="width: {{ $counts['Moderate'] / $scale * 100 }}%"></span>
                    </span>
                    <span class="w-8 flex-none text-right text-xs text-slate-900">{{ $sum }}</span>
                </div>
            @endforeach

            <div class="mt-4 flex gap-5 border-t border-[var(--line)] pt-4 text-xs text-slate-600">
                <span class="flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm bg-[var(--accent)]"></span>{{ __('High') }}</span>
                <span class="flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm bg-[var(--brand)]"></span>{{ __('Moderate') }}</span>
            </div>
        </section>

        <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-3 pb-4">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('Programme demand') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Drafted · approved') }}</p>
            </div>

            @php $peak = max(1, collect($programmeTally)->max('enrolled') ?? 1); @endphp

            @forelse($programmeTally as $name => $counts)
                <div class="flex items-center gap-4 py-2">
                    <span class="w-52 flex-none text-[13px] leading-snug text-slate-600">{{ $name }}</span>
                    <span class="flex h-2.5 flex-1 overflow-hidden rounded-sm bg-[var(--surface)]">
                        <span aria-hidden="true" class="bg-[var(--brand)]" style="width: {{ $counts['approved'] / $peak * 100 }}%"></span>
                        <span aria-hidden="true" class="bg-slate-300" style="width: {{ ($counts['enrolled'] - $counts['approved']) / $peak * 100 }}%"></span>
                    </span>
                    <span class="w-8 flex-none text-right text-xs text-slate-900">{{ $counts['enrolled'] }}</span>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-400">{{ __('No plans drafted yet.') }}</p>
            @endforelse

            @if($programmeTally)
                <div class="mt-4 flex gap-5 border-t border-[var(--line)] pt-4 text-xs text-slate-600">
                    <span class="flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm bg-[var(--brand)]"></span>{{ __('In approved plans') }}</span>
                    <span class="flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm bg-slate-300"></span>{{ __('Still in draft') }}</span>
                </div>
            @endif
        </section>
    </div>

    {{-- The modules are the pathway. A separate list maintained beside the
         course catalogue would be the same facts written twice, and the
         second copy is the one that goes stale. --}}
    <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-3 pb-4">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('Skills pathways to release') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Taken from what each person is enrolled in') }}</p>
        </div>

        @php $widest = max(1, collect($pathways)->max() ?? 1); @endphp

        @forelse($pathways as $name => $count)
            <div class="flex items-center gap-4 border-t border-[var(--line)] py-3">
                <span class="w-56 flex-none text-[13px] text-slate-900">{{ $name }}</span>
                <span class="flex h-2.5 flex-1 overflow-hidden rounded-sm bg-[var(--surface)]">
                    <span aria-hidden="true" class="bg-emerald-600" style="width: {{ $count / $widest * 100 }}%"></span>
                </span>
                <span class="w-20 flex-none text-right text-xs text-slate-500">
                    {{ trans_choice(':count person|:count people', $count, ['count' => $count]) }}
                </span>
            </div>
        @empty
            <p class="py-8 text-center text-sm text-slate-400">{{ __('Nobody is enrolled in anything yet.') }}</p>
        @endforelse

        <p class="mt-4 text-xs leading-relaxed text-slate-400">
            {{ __('Aftercare referrals and job matching start three months before release.') }}
        </p>
    </section>
</div>

@endsection
