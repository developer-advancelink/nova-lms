{{--
    The six areas as one chart.

    A line per scale with the two anchors written at either end, so nobody
    has to remember which direction it runs, and the bands shaded behind it
    rather than printed as a number. A scale with no dot was skipped, and is
    drawn empty rather than in the middle: a missing answer is not a
    middling one.

    Takes $reading. Counsellors' screens only — the person who answered gets
    their result in words, not cut-offs.
--}}
@php
    $bandColour = [
        'Strength' => 'text-emerald-700',
        'Watch'    => 'text-slate-500',
        'Work on'  => 'text-amber-700',
        'Skipped'  => 'text-slate-400',
    ];
    $dotColour = [
        'Strength' => 'bg-[var(--brand)]',
        'Watch'    => 'bg-slate-500',
        'Work on'  => 'bg-[var(--accent)]',
    ];
@endphp

<div class="overflow-x-auto">
    <div class="min-w-[44rem]">

        <div class="flex pl-[12.5rem] pr-[11rem] pb-3">
            <div class="w-[38%] text-center text-[11px] uppercase tracking-wider text-slate-400">{{ __('Strength') }}</div>
            <div class="w-[24%] text-center text-[11px] uppercase tracking-wider text-slate-400">{{ __('Watch') }}</div>
            <div class="w-[38%] text-center text-[11px] uppercase tracking-wider text-slate-400">{{ __('Work on') }}</div>
        </div>

        @foreach($reading->scales() as $name => $scale)
            <div class="flex items-center py-2.5">

                <div class="w-28 flex-none">
                    <p class="text-sm font-medium text-slate-900">{{ __($name) }}</p>
                    <p class="text-[11px] text-slate-400">Q{{ $scale['statements'][0] }} · Q{{ $scale['statements'][1] }}</p>
                </div>

                <div class="w-24 flex-none pr-3 text-right text-xs leading-snug text-slate-600">{{ __($scale['low']) }}</div>

                <div class="relative h-7 flex-1">
                    <span class="absolute inset-y-0 bg-[var(--surface)]" style="left: 38%; width: 24%"></span>
                    <span class="absolute inset-y-0 right-0 bg-amber-50" style="left: 62%"></span>
                    <span class="absolute inset-x-0 top-1/2 h-px bg-[var(--line)]"></span>

                    @if($scale['position'] !== null)
                        <span class="absolute top-1/2 h-3 w-3 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white {{ $dotColour[$scale['band']] }}"
                              style="left: {{ $scale['position'] }}%"
                              title="{{ __($scale['band']) }}"></span>
                    @endif
                </div>

                <div class="w-28 flex-none pl-3 text-xs leading-snug text-slate-600">{{ __($scale['high']) }}</div>

                <div class="w-20 flex-none text-right text-[11px] {{ $bandColour[$scale['band']] }}">{{ __($scale['band']) }}</div>
            </div>
        @endforeach
    </div>
</div>

<p class="mt-4 text-xs leading-relaxed text-slate-400">
    {{ __('Each area averages two statements and is placed against fixed screening cut-offs. Read a dot in "Work on" as a question for the interview, not a conclusion.') }}
</p>
