@extends('layouts.app')

@section('title', __('Psychological profile'))
@section('page-title', __('Psychological profile'))

@section('content')

<div class="space-y-5">

    @if(session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Whose profile this is. Without it the only face on the page is the
         counsellor's own, which is how a reader ends up half a screen in
         before they know who they are reading about. --}}
    <div class="flex flex-wrap items-center justify-between gap-5 rounded-2xl bg-white px-6 py-5 shadow-sm">
        <div class="flex items-center gap-4">
            @include('partials.avatar', ['user' => $student, 'class' => 'w-14 h-14 rounded-xl'])
            <div>
                <h2 class="text-xl font-semibold text-slate-900">{{ $student->name }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $student->departmentEnum()?->pillClasses() ?? 'bg-[var(--surface)] text-slate-600' }}">
                        {{ $student->roleLabel() }}
                    </span>
                    <span class="text-sm text-slate-500">{{ $student->id_number ?: $student->email }}</span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-5">
            @if($profile?->isComplete())
                <div class="text-right">
                    <p class="text-[11px] uppercase tracking-widest text-slate-400">{{ $profile->roundLabel() }}</p>
                    <p class="mt-1 text-sm text-slate-900">{{ $profile->completed_at->diffForHumans() }}</p>
                    @if($sittings->count() > 1)
                        <p class="mt-0.5 text-xs text-slate-400">
                            {{ trans_choice(':count sitting on record|:count sittings on record', $sittings->count(), ['count' => $sittings->count()]) }}
                        </p>
                    @endif
                </div>
            @endif

            {{-- Opening the next sitting is the counsellor's act, which is
                 what keeps a reassessment an appointment. --}}
            @if(Auth::user()->isCounsellor() && $profile?->isComplete())
                <form method="POST" action="{{ route('profiling.reassess', $student) }}">
                    @csrf
                    <button type="submit"
                            class="flex-none rounded-lg border border-[var(--line)] bg-white px-5 py-2.5 text-sm text-slate-600 transition-colors hover:bg-[var(--surface)]">
                        {{ __('Open a reassessment') }}
                    </button>
                </form>
            @endif

            {{-- Only a counsellor draws up a plan, so only a counsellor is
                 offered the way through to one. --}}
            @if(Auth::user()->isCounsellor())
                <a href="{{ route('profiling.plan', $student) }}"
                   class="flex-none rounded-lg bg-[var(--brand)] px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-[var(--brand-hover)]">
                    {{ $student->rehabilitationPlan ? __('Open plan') : __('Draw up a plan') }}
                </a>
            @endif
        </div>
    </div>

    @if(! $profile?->isComplete())

        <div class="rounded-2xl bg-white p-8 shadow-sm">
            <h3 class="text-lg font-semibold text-slate-900">{{ __('No profile yet') }}</h3>
            <p class="mt-3 max-w-prose text-[15px] leading-relaxed text-slate-600">
                @if($profile?->isDeferred())
                    {{ __('They were asked and put it aside. Raise it at the next session — refusing is not held against anyone, and the topics can be covered in conversation instead.') }}
                @elseif($profile?->isInProgress())
                    {{ __('They have started and not finished. Nothing is scored until the last part is done.') }}
                @else
                    {{ __('They have not been through the questionnaire yet.') }}
                @endif
            </p>
        </div>

    @else

        {{-- Confidence first. Everything below it is read differently
             depending on what this says, so it cannot sit at the bottom. --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white px-5 py-4 shadow-sm">
                <p class="text-[11px] uppercase tracking-widest text-slate-400">{{ __('Confidence') }}</p>
                <p class="mt-2 flex items-center gap-2 text-[15px] {{ $reading->hasLowConfidence() ? 'text-amber-700' : 'text-emerald-700' }}">
                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $reading->hasLowConfidence() ? 'bg-amber-600' : 'bg-emerald-600' }}"></span>
                    {{ $reading->hasLowConfidence() ? __('Low confidence') : __('Good confidence') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">{{ $reading->confidenceReason() }}</p>
            </div>

            <div class="rounded-2xl bg-white px-5 py-4 shadow-sm">
                <p class="text-[11px] uppercase tracking-widest text-slate-400">{{ __('Mood screen') }}</p>
                <p class="mt-2 text-[15px] {{ $reading->moodFlag() ? 'text-amber-700' : 'text-slate-900' }}">
                    {{ $reading->moodFlag() ? __('Positive') : __('Clear') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">
                    {{ $reading->moodFlag() ? __('Psychologist review within 48 hours') : __('No review triggered') }}
                </p>
            </div>

            <div class="rounded-2xl bg-white px-5 py-4 shadow-sm">
                <p class="text-[11px] uppercase tracking-widest text-slate-400">{{ __('Readiness') }}</p>
                <p class="mt-2 text-[15px] text-slate-900">{{ $reading->readinessStage() ?? __('Not answered') }}</p>
                <p class="mt-1.5 text-xs text-slate-500">
                    {{ __(':done of :total answered', ['done' => $reading->answeredCount(), 'total' => $total]) }}
                </p>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[var(--line)] pb-4">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('The six areas') }}</h3>
                <p class="text-xs text-slate-400">{{ __('Screening aid, not a diagnosis') }}</p>
            </div>

            <div class="pt-5">
                @include('partials.profiling-chart', ['reading' => $reading])
            </div>

            {{-- Against the last sitting. Reported in points rather than
                 band changes: a dot that moved fifteen and stayed inside
                 "Watch" has still moved, and only showing band changes
                 would hide most of what happens between two sittings. --}}
            @if($comparison)
                <div class="mt-5 border-t border-[var(--line)] pt-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-3">
                        <h3 class="text-sm font-semibold text-slate-900">{{ __('Movement since the last sitting') }}</h3>
                        @if($comparison->confidenceImproved())
                            <p class="text-xs text-emerald-700">{{ __('Checks pass this time, having failed last time — often candour rather than change.') }}</p>
                        @elseif($comparison->confidenceWorsened())
                            <p class="text-xs text-amber-700">{{ __('Checks fail this time, having passed last time.') }}</p>
                        @endif
                    </div>

                    <div class="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($comparison->scales() as $name => $scale)
                            <div class="flex items-center justify-between gap-3 text-[13px]">
                                <span class="text-slate-600">{{ __($name) }}</span>
                                @if($scale['direction'] === 'unknown')
                                    <span class="text-slate-300">&mdash;</span>
                                @elseif($scale['direction'] === 'same')
                                    <span class="text-slate-400">{{ __('no change') }}</span>
                                @else
                                    <span class="{{ $scale['direction'] === 'better' ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $scale['direction'] === 'better' ? '▼' : '▲' }}
                                        {{ abs(round($scale['change'])) }}
                                        @if($scale['bandChanged'])
                                            <span class="text-slate-400">{{ __($scale['bandBefore']) }} &rarr; {{ __($scale['band']) }}</span>
                                        @endif
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <p class="mt-4 text-xs leading-relaxed text-slate-400">
                        {{ __('A fall is an improvement: every scale runs from healthiest upwards. Two sittings say more than either alone, because the direction does not depend on where the cut-offs happen to sit.') }}
                    </p>
                </div>
            @endif
        </div>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem]">

            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Reading the profile') }}</h3>

                @if($reading->hasLowConfidence())
                    <div class="mt-4 rounded-xl bg-amber-50 px-4 py-3">
                        <p class="text-sm leading-relaxed text-amber-900">
                            <strong class="font-semibold">{{ __('Low confidence:') }}</strong>
                            {{ __('the checks below suggest the answers may not reflect how they really are. Rely on the interview. It never means the person is in trouble.') }}
                        </p>
                    </div>
                @endif

                @if($reading->moodFlag())
                    <div class="mt-3 rounded-xl bg-amber-50 px-4 py-3">
                        <p class="text-sm leading-relaxed text-amber-900">
                            <strong class="font-semibold">{{ __('Wellbeing first:') }}</strong>
                            {{ __('low mood on more than half the days. A psychologist reviews within 48 hours, before any programme starts.') }}
                        </p>
                    </div>
                @endif

                <p class="mt-6 text-[11px] uppercase tracking-widest text-slate-400">{{ __('What stands out') }}</p>
                @forelse($reading->standouts() as $standout)
                    <div class="flex items-baseline justify-between gap-4 border-b border-[var(--line)] py-3">
                        <p class="text-sm leading-snug text-slate-600">{{ $standout['text'] }}</p>
                        <span class="flex-none text-[11px] text-slate-400">{{ $standout['statements'] }}</span>
                    </div>
                @empty
                    <p class="py-3 text-sm text-slate-500">{{ __('Nothing stands out from the answers given.') }}</p>
                @endforelse
            </div>

            <div class="space-y-5">

                {{-- What the person said about their own result.

                     Their page has promised this since the feature
                     shipped. It sits above the case file on purpose: a
                     counsellor reading a profile should meet the subject's
                     own objection to it before the institution's record of
                     them. --}}
                <div class="rounded-2xl bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[var(--line)] pb-3">
                        <h3 class="text-lg font-semibold text-slate-900">{{ __('What they said about this') }}</h3>
                        @if($profile->hasNote())
                            <p class="text-xs text-slate-400">
                                {{ __('Recorded by :name :when', [
                                    'name' => $profile->notedBy?->name ?? __('a counsellor'),
                                    'when' => $profile->noted_at?->diffForHumans(),
                                ]) }}
                            </p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('profiling.note', $student) }}" class="mt-4">
                        @csrf
                        <label for="participant-note" class="sr-only">{{ __('What they said about this') }}</label>
                        <textarea id="participant-note" name="note" rows="3" maxlength="2000"
                                  placeholder="{{ __('If they disagree with something here, write it down in their words.') }}"
                                  class="w-full resize-none rounded-lg border border-[var(--line)] bg-[var(--surface)] px-3 py-2.5 text-sm text-slate-900 outline-none transition-all focus:border-[var(--brand)] focus:bg-white focus:ring-2 focus:ring-[var(--brand)]">{{ old('note', $profile->participant_note) }}</textarea>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                            <p class="max-w-prose text-xs leading-relaxed text-slate-400">
                                {{ __('Shown to them on their own results page, beside the result it is about.') }}
                            </p>
                            <button type="submit"
                                    class="flex-none rounded-lg bg-[var(--brand)] px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-[var(--brand-hover)]">
                                {{ $profile->hasNote() ? __('Update note') : __('Write it down') }}
                            </button>
                        </div>
                    </form>
                </div>

                {{-- The thing the profile is a screening aid *to*. Where the
                     two disagree the file wins, which is the rule printed
                     under the chart -- and a rule nobody can follow unless
                     the file is on the same screen. --}}
                @if($caseFile)
                    <div class="rounded-2xl bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[var(--line)] pb-3">
                            <h3 class="text-lg font-semibold text-slate-900">{{ __('From the records') }}</h3>
                            <p class="text-xs text-slate-400">{{ __('Case file') }}</p>
                        </div>

                        <dl class="mt-1">
                            @foreach($caseFile->rows() as $row)
                                <div class="flex items-baseline justify-between gap-4 border-b border-[var(--surface)] py-2.5 last:border-b-0">
                                    <dt class="text-[13px] text-slate-500">{{ $row['label'] }}</dt>
                                    <dd class="text-right text-[13px] text-slate-900">{{ $row['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <p class="mt-3 text-xs text-slate-400">{{ __('The profile does not change the risk level.') }}</p>
                    </div>
                @endif

                <div class="rounded-2xl bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">{{ __('How the answers were given') }}</h3>
                    <p class="mt-1 text-xs text-slate-400">{{ __('Reliability checks') }}</p>

                    <div class="mt-4 space-y-3">
                        @foreach($reading->reliability() as $check)
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-[13px] leading-snug {{ $check['ok'] ? 'text-slate-500' : 'text-amber-700' }}">{{ $check['text'] }}</p>
                                <span class="flex-none text-[11px] text-slate-400">{{ $check['label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <p class="mt-6 border-t border-[var(--line)] pt-4 text-xs leading-relaxed text-slate-400">
                        {{ __('The profile never changes a risk level, and is never used for discipline, privileges or release.') }}
                    </p>
                </div>

                {{-- Every read is recorded, and shown here rather than kept
                     in a table nobody looks at. A log you can see is also a
                     log you remember exists. --}}
                @if($readBy->isNotEmpty())
                    <div class="rounded-2xl bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[var(--line)] pb-3">
                            <h3 class="text-lg font-semibold text-slate-900">{{ __('Who has read this') }}</h3>
                            <p class="text-xs text-slate-400">{{ __('Recorded automatically') }}</p>
                        </div>
                        <div class="mt-1">
                            @foreach($readBy as $access)
                                <div class="flex items-baseline justify-between gap-4 border-b border-[var(--surface)] py-2.5 last:border-b-0">
                                    <span class="text-[13px] text-slate-700">{{ $access->reader?->name ?? __('A removed account') }}</span>
                                    <span class="text-xs text-slate-400">
                                        {{ $access->context === 'plan' ? __('Opened the plan') : __('Opened the profile') }}
                                        &middot; {{ $access->created_at->diffForHumans() }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

    @endif
</div>

@endsection
