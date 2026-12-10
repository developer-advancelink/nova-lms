{{-- SHARED CALENDAR PARTIAL

     Expects:
       $filter         App\Support\CalendarFilter — holds the filter state and
                       builds every link on this screen, so month navigation and
                       filtering never clobber each other
       $currentMonth   the month being shown (the same object as $filter->month)
       $events         CalendarEvent collection for this month, already filtered
       $upcoming       CalendarEvent collection for the agenda panel
       $filterCourses  the modules this user may filter by
--}}
@php
    use Carbon\Carbon;
    use App\Support\CalendarEvent;
    use App\Support\CalendarFilter;

    $month = $currentMonth;
    $today = Carbon::today();

    $startWeekday = $month->copy()->startOfMonth()->dayOfWeek; // 0 = Sunday
    $daysInMonth = $month->daysInMonth;

    $eventsByDay = $events->groupBy(fn (CalendarEvent $e) => $e->at->day);

    // Colour each module consistently across the grid and the agenda, so a
    // calendar mixing several modules still reads at a glance. Keyed by
    // position in this user's own module list, not by id, so the palette
    // always starts at the top.
    $palette = [
        ['dot' => 'bg-sky-500',     'chip' => 'text-sky-800 bg-sky-50 border-sky-200'],
        ['dot' => 'bg-violet-500',  'chip' => 'text-violet-800 bg-violet-50 border-violet-200'],
        ['dot' => 'bg-amber-500',   'chip' => 'text-amber-800 bg-amber-50 border-amber-200'],
        ['dot' => 'bg-emerald-500', 'chip' => 'text-emerald-800 bg-emerald-50 border-emerald-200'],
        ['dot' => 'bg-rose-500',    'chip' => 'text-rose-800 bg-rose-50 border-rose-200'],
        ['dot' => 'bg-teal-500',    'chip' => 'text-teal-800 bg-teal-50 border-teal-200'],
    ];

    $colourFor = function ($courseId) use ($filterCourses, $palette) {
        $i = $filterCourses->values()->search(fn ($c) => $c->id === $courseId);

        return $palette[($i === false ? 0 : $i) % count($palette)];
    };

    // The kind is carried by weight, and by the time a class is given — not by
    // a second colour axis, because module already owns colour.
    $typeIcon = [
        'assignment' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />',
        'class'      => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />',
    ];
@endphp

<div class="space-y-6">

    {{-- ========================= FILTERS ========================= --}}
    <div class="rounded-2xl bg-white shadow-sm overflow-hidden">

        <div class="flex flex-wrap items-center gap-3 px-4 sm:px-6 py-4 border-b border-[var(--line)]">

            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                </svg>
                <span class="text-sm font-semibold text-slate-900">{{ __('Filters') }}</span>
            </div>

            {{-- SEARCH — a GET form; the rest of the state rides along hidden --}}
            <form method="GET" class="flex items-center gap-2 flex-1 min-w-[12rem]">
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                @foreach($filter->courseIds as $id)
                    <input type="hidden" name="courses[]" value="{{ $id }}">
                @endforeach
                @foreach($filter->types as $type)
                    <input type="hidden" name="types[]" value="{{ $type }}">
                @endforeach

                <div class="relative flex-1">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="search" name="q" value="{{ $filter->search }}"
                           placeholder="{{ __('Search by title...') }}"
                           class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] pl-9 pr-3 py-1.5 text-xs text-slate-900
                                  placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                </div>

                <button type="submit"
                        class="rounded-lg bg-[var(--brand)] text-white text-xs font-medium px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors flex-shrink-0">
                    {{ __('Search') }}
                </button>
            </form>

            @if($filter->isActive())
                <a href="{{ $filter->clearUrl() }}"
                   class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors flex-shrink-0">
                    {{ __('Clear filters') }}
                </a>
            @endif

        </div>

        {{-- MODULES AND TYPES — one toggle each --}}
        <div class="px-4 sm:px-6 py-3.5 bg-[#F2F5F9] space-y-2.5">

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-widest w-16 flex-shrink-0">{{ __('Modules') }}</span>

                <a href="{{ $filter->url(['courses' => []]) }}"
                   class="text-xs rounded-full border px-3 py-1 transition-colors
                          {{ $filter->courseIds === []
                              ? 'bg-[var(--brand)] text-white border-[var(--brand)] font-medium'
                              : 'bg-white text-slate-600 border-[var(--line)] hover:bg-[var(--surface)]' }}">
                    {{ __('All modules') }}
                </a>

                @forelse($filterCourses as $c)
                    @php $colour = $colourFor($c->id); @endphp
                    <a href="{{ $filter->toggleCourseUrl($c->id) }}"
                       title="{{ $c->name }}"
                       class="inline-flex items-center gap-1.5 text-xs rounded-full border px-3 py-1 transition-colors
                              {{ $filter->hasCourse($c->id)
                                  ? 'bg-[var(--brand)] text-white border-[var(--brand)] font-medium'
                                  : 'bg-white text-slate-600 border-[var(--line)] hover:bg-[var(--surface)]' }}">
                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $filter->hasCourse($c->id) ? 'bg-white' : $colour['dot'] }}"></span>
                        {{ $c->code }}
                        @if($filter->hasCourse($c->id))
                            <span class="leading-none opacity-70">&times;</span>
                        @endif
                    </a>
                @empty
                    <span class="text-xs text-slate-400">{{ __('No modules to filter.') }}</span>
                @endforelse
            </div>

            {{-- One of three, not two checkboxes and a reset. The grid has a
                 default now, and a row where nothing is ticked could not say
                 which default was in force. --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-widest w-16 flex-shrink-0">{{ __('Type') }}</span>

                @php
                    $typeChoices = [
                        ['label' => __('Deadlines'), 'types' => [],                      'icon' => 'assignment', 'on' => $filter->isOnlyType('assignment')],
                        ['label' => __('Classes'),   'types' => ['class'],               'icon' => 'class',      'on' => $filter->isOnlyType('class')],
                        ['label' => __('Both'),      'types' => array_keys(CalendarFilter::TYPES), 'icon' => null, 'on' => $filter->showsEveryType()],
                    ];
                @endphp

                @foreach($typeChoices as $choice)
                    <a href="{{ $filter->url(['types' => $choice['types']]) }}"
                       class="inline-flex items-center gap-1.5 text-xs rounded-full border px-3 py-1 transition-colors
                              {{ $choice['on']
                                  ? 'bg-[var(--brand)] text-white border-[var(--brand)] font-medium'
                                  : 'bg-white text-slate-600 border-[var(--line)] hover:bg-[var(--surface)]' }}">
                        @if($choice['icon'])
                            <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                {!! $typeIcon[$choice['icon']] !!}
                            </svg>
                        @endif
                        {{ $choice['label'] }}
                    </a>
                @endforeach
            </div>

        </div>

    </div>

    {{-- ========================= CALENDAR ========================= --}}
    <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

        <div class="xl:col-span-3 rounded-2xl bg-white shadow-sm p-4 sm:p-6 min-w-0">

            {{-- HEADER --}}
            <div class="flex flex-wrap gap-3 justify-between items-center mb-6">

                <div>
                    <h2 class="text-xl font-semibold text-slate-900">{{ $month->format('F Y') }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ $events->count() }} {{ Str::plural('event', $events->count()) }}
                        @if($filter->isActive())
                            <span class="text-[var(--brand)] font-medium">· filtered</span>
                        @endif
                    </p>
                </div>

                <div class="flex gap-2 text-sm">
                    <a href="{{ $filter->monthUrl($month->copy()->subMonth()) }}"
                       class="rounded-lg border border-[var(--line)] px-3 py-1.5 text-slate-600 hover:bg-[var(--surface)] transition-colors">
                        &larr; Prev
                    </a>
                    <a href="{{ $filter->monthUrl(Carbon::today()) }}"
                       class="rounded-lg bg-[var(--brand)] text-white px-3 py-1.5 font-medium hover:bg-[var(--brand-hover)] transition-colors">
                        {{ __('Today') }}
                    </a>
                    <a href="{{ $filter->monthUrl($month->copy()->addMonth()) }}"
                       class="rounded-lg border border-[var(--line)] px-3 py-1.5 text-slate-600 hover:bg-[var(--surface)] transition-colors">
                        Next &rarr;
                    </a>
                </div>

            </div>

            {{-- WEEK HEADER --}}
            <div class="grid grid-cols-7 rounded-xl overflow-hidden border border-[var(--line)] mb-1">
                @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day)
                    <div class="py-2.5 text-center text-[10px] sm:text-xs font-medium text-slate-500 uppercase tracking-wide bg-[var(--surface)]
                        {{ !$loop->last ? 'border-r border-[var(--line)]' : '' }}">
                        <span class="hidden sm:inline">{{ $day }}</span>
                        <span class="sm:hidden">{{ substr($day, 0, 1) }}</span>
                    </div>
                @endforeach
            </div>

            {{-- GRID --}}
            <div class="grid grid-cols-7 rounded-xl overflow-hidden border border-[var(--line)]">

                @for($i = 0; $i < $startWeekday; $i++)
                    <div class="min-h-[5rem] sm:min-h-[7rem] bg-[var(--surface)] border-r border-b border-[var(--line)]"></div>
                @endfor

                @for($day = 1; $day <= $daysInMonth; $day++)

                    @php
                        $isToday = $today->isSameDay($month->copy()->day($day));

                        // Deadlines first, each kind still in time order — the
                        // month arrives sorted and PHP's sort is stable. The
                        // three lines a cell has room for must never be spent
                        // on classes while something due that day sits behind
                        // a "+1 more".
                        $dayEvents = $eventsByDay->get($day, collect())
                            ->sortBy(fn (CalendarEvent $e) => $e->isAssignment() ? 0 : 1)
                            ->values();

                        $isLastCol = (($startWeekday + $day - 1) % 7) === 6;
                    @endphp

                    <div class="min-h-[5rem] sm:min-h-[7rem] p-1.5 sm:p-2 text-sm overflow-hidden border-b border-[var(--line)] transition-colors
                        {{ !$isLastCol ? 'border-r border-[var(--line)]' : '' }}
                        {{ $isToday ? 'bg-[var(--surface)]' : 'bg-white hover:bg-[#F2F5F9]' }}">

                        <div class="mb-1">
                            @if($isToday)
                                <span class="inline-flex items-center justify-center w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-[var(--brand)] text-white text-[10px] sm:text-xs font-semibold">
                                    {{ $day }}
                                </span>
                            @else
                                <span class="text-[10px] sm:text-xs font-medium text-slate-500">{{ $day }}</span>
                            @endif
                        </div>

                        {{-- No pill. A tinted box, a border and a coloured dot
                             were three drawings of one fact in a ten-pixel
                             font, and between them they left about eleven
                             characters for the title — which is why every
                             chip used to read "Workshop ...". The dot carries
                             the module, weight carries the kind, and a class
                             takes a time, since two workshops in a week differ
                             by nothing else. --}}
                        @foreach($dayEvents->take(3) as $event)
                            @php $colour = $colourFor($event->courseId); @endphp
                            <div class="mt-1 flex items-start gap-1 text-[10px] sm:text-xs leading-tight
                                        {{ $event->isAssignment() ? 'font-medium text-slate-700' : 'text-slate-500' }}"
                                 title="{{ $event->typeLabel() }} · {{ $event->title }} — {{ $event->courseCode }} · {{ $event->at->format('D, d M, g:i A') }}">
                                <span class="w-1.5 h-1.5 mt-1 rounded-full flex-shrink-0 {{ $colour['dot'] }}"></span>
                                @unless($event->isAssignment())
                                    <span class="tabular-nums text-slate-400 flex-shrink-0">{{ $event->at->format('H:i') }}</span>
                                @endunless
                                {{-- Two lines rather than one: a cell is about
                                     fourteen characters wide, and "Timber
                                     Selection Case Study" cut at that is the
                                     same nothing the old pill gave. --}}
                                <span class="min-w-0 line-clamp-2">{{ $event->title }}</span>
                            </div>
                        @endforeach

                        @if($dayEvents->count() > 3)
                            <div class="text-[10px] sm:text-xs text-slate-400 mt-1">+{{ $dayEvents->count() - 3 }} more</div>
                        @endif

                    </div>

                @endfor

            </div>

            {{-- Only shown when the filters are what emptied the month --}}
            @if($events->isEmpty() && $filter->isActive())
                <p class="mt-4 text-xs text-slate-400">
                    {{-- Three keys rather than one sentence with markup in
                         it: __() escapes what it returns, so a link inside a
                         translation would reach the page as text. Each part
                         stands on its own in Malay. --}}
                    {{ __('Nothing matches these filters in :month.', ['month' => $month->format('F Y')]) }}
                    <a href="{{ $filter->clearUrl() }}" class="text-[var(--brand)] font-medium hover:underline">{{ __('Clear them') }}</a>
                    {{ __('or try another month.') }}
                </p>
            @endif

        </div>

        {{-- AGENDA PANEL — always forward-looking, whichever month is on screen --}}
        <div class="space-y-6 min-w-0">

            <div class="rounded-2xl bg-white shadow-sm p-5">

                <h3 class="text-base font-semibold text-slate-900 mb-4">{{ $filter->agendaHeading() }}</h3>

                <ul class="space-y-3 text-sm">

                    @forelse($upcoming as $event)
                        @php $colour = $colourFor($event->courseId); @endphp
                        <li class="{{ !$loop->last ? 'border-b border-[var(--line)] pb-3' : '' }}">
                            <div class="flex items-start gap-2">
                                <span class="w-1.5 h-1.5 rounded-full mt-1.5 flex-shrink-0 {{ $colour['dot'] }}"></span>
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-800 break-words">{{ $event->title }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        {{ $event->courseCode }} · {{ $event->at->format('D, d M, g:i A') }}
                                    </p>
                                    @if(! $event->isAssignment())
                                        <span class="inline-block mt-1.5 text-xs font-medium text-slate-600 bg-[var(--surface)] ring-1 ring-[var(--line)] rounded-full px-2 py-0.5">
                                            {{ __('Class') }}
                                        </span>
                                    @elseif($event->at->isToday())
                                        <span class="inline-block mt-1.5 text-xs font-medium text-amber-700 bg-amber-50 ring-1 ring-amber-200 rounded-full px-2 py-0.5">
                                            {{ __('Due today') }}
                                        </span>
                                    @elseif($event->at->isTomorrow())
                                        <span class="inline-block mt-1.5 text-xs font-medium text-rose-700 bg-rose-50 ring-1 ring-rose-200 rounded-full px-2 py-0.5">
                                            {{ __('Due tomorrow') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-400">
                            @if($filter->isActive())
                                {{ __('Nothing matches these filters.') }}
                            @else
                                {{ __('Nothing coming up.') }}
                            @endif
                        </li>
                    @endforelse

                </ul>

            </div>

        </div>

    </div>

</div>
