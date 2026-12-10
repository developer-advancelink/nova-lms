@extends('layouts.app')

@section('title', __($title))
@section('page-title', __('Questionnaire'))

@section('content')

@php
    $answered = $reading->answeredCount() + $reading->skippedCount();
    $progress = $total > 0 ? round($answered / $total * 100) : 0;
@endphp

<div class="mx-auto max-w-3xl">
    <form method="POST" action="{{ route('profiling.part.store', $part) }}"
          class="overflow-hidden rounded-2xl bg-white shadow-sm">
        @csrf

        <div class="border-b border-[var(--line)] px-8 py-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-2xl font-semibold text-slate-900">{{ __($title) }}</h2>
                <p class="text-xs text-slate-400">
                    {{ __('Part :part of :parts', ['part' => $part, 'parts' => $parts]) }} ·
                    {{ __(':done of :total', ['done' => $answered, 'total' => $total]) }}
                </p>
            </div>

            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-[var(--surface)]">
                <div class="h-full rounded-full bg-[var(--accent)]" style="width: {{ $progress }}%"></div>
            </div>
        </div>

        <div class="px-8">
            @foreach($statements as $number => $text)
                @php
                    $current = $reading->skipped($number) ? 'skip' : $reading->answer($number);
                @endphp

                <fieldset class="border-b border-[var(--line)] py-6 last:border-b-0">
                    <legend class="sr-only">{{ __($text) }}</legend>

                    <div class="flex items-start gap-3">
                        <span aria-hidden="true"
                              class="mt-px inline-flex h-6 w-6 flex-none items-center justify-center rounded-full bg-[var(--surface)] text-xs text-slate-500">
                            {{ $number }}
                        </span>
                        <p class="text-[17px] leading-snug text-slate-900">{{ __($text) }}</p>
                    </div>

                    <div class="ml-9 mt-4 flex flex-wrap items-center gap-2">
                        @foreach($responses as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="answers[{{ $number }}]" value="{{ $value }}"
                                       class="peer sr-only" @checked($current === $value)>
                                <span class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-[var(--line)] bg-white px-4 text-[13px] text-slate-600
                                             transition-colors hover:bg-[var(--surface)]
                                             peer-checked:border-[var(--brand)] peer-checked:bg-[var(--brand)] peer-checked:font-medium peer-checked:text-white
                                             peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--brand)]">
                                    {{ __($label) }}
                                </span>
                            </label>
                        @endforeach

                        {{-- Skipping is an answer the reading understands, not a gap. --}}
                        <label class="cursor-pointer">
                            <input type="radio" name="answers[{{ $number }}]" value="skip"
                                   class="peer sr-only" @checked($current === 'skip')>
                            <span class="inline-flex min-h-[2.75rem] items-center rounded-lg px-3 text-[13px] text-slate-400 underline
                                         transition-colors hover:bg-[var(--surface)]
                                         peer-checked:bg-[var(--surface)] peer-checked:text-slate-600 peer-checked:no-underline
                                         peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--brand)]">
                                {{ __('Skip') }}
                            </span>
                        </label>
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] px-8 py-5">
            <a href="{{ $part > 1 ? route('profiling.part', $part - 1) : route('profiling.intro') }}"
               class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-[var(--line)] bg-white px-5 text-sm text-slate-600 transition-colors hover:bg-[var(--surface)]">
                {{ $part > 1 ? __('Back') : __('Back to the start') }}
            </a>

            <button type="submit"
                    class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-[var(--brand)] px-7 text-sm font-semibold text-white transition-colors hover:bg-[var(--brand-hover)]">
                {{ $isLast ? __('Finish') : __('Next part') }}
            </button>
        </div>
    </form>
</div>

@endsection
