{{-- ONE ANNOUNCEMENT, AS A ROW

     Expects:
       $announcement
       $showAudience  optional, defaults true — the badge saying who it reached
       $deleteAction  optional — a URL; given one, the row offers Delete

     This was a card: its own border, its own background, and for system-wide
     notices an amber fill with amber body text. One looked deliberate. Four
     stacked looked like four unrelated warnings, and pushed the dashboard
     itself below the fold before anyone had read their own name.

     So it is a row now, meant to sit inside a divided list with one heading
     over it. The three kinds still rank, but by a 3px stripe and the badge
     rather than by shouting:

       system-wide  amber. Everyone, and usually urgent.
       department   navy. Official, from the people running your department.
       course       slate. Routine, from your lecturer.

     Body text is the same slate in all three. Colouring it was what made a
     routine maintenance notice read like a fault.

     Anything long is clamped to two lines with a control to open it. The
     control only appears where there is something hidden behind it, so a
     one-line notice does not grow a pointless "more".
--}}
@php
    $showAudience = $showAudience ?? true;

    $tier = $announcement->isSystemWide()
        ? 'system'
        : ($announcement->isDepartmentWide() ? 'department' : 'course');

    $style = [
        'system' => [
            'stripe' => 'bg-amber-400',
            'icon' => 'text-amber-500',
            'badge' => 'bg-amber-100 text-amber-800',
        ],
        'department' => [
            'stripe' => 'bg-[var(--brand)]',
            'icon' => 'text-[var(--brand)]',
            'badge' => 'bg-[var(--surface)] text-[var(--brand)]',
        ],
        'course' => [
            'stripe' => 'bg-slate-300',
            'icon' => 'text-slate-400',
            'badge' => 'bg-slate-100 text-slate-500',
        ],
    ][$tier];

    // Roughly two lines at this width. Measured in characters rather than
    // by the clamp itself, because CSS cannot tell the template whether it
    // actually had to hide anything.
    $long = mb_strlen($announcement->body) > 150 || str_contains($announcement->body, "\n");
@endphp

<div x-data="{ open: false }" class="relative pl-6 pr-5 py-4">

    {{-- Inset from the row edges, so a list of these reads as separate
         notices rather than one continuous coloured bar. --}}
    <span class="absolute left-3 top-4 bottom-4 w-[3px] rounded-full {{ $style['stripe'] }}"></span>

    <div class="flex items-start gap-2.5">

        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 {{ $style['icon'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
        </svg>

        <div class="min-w-0 flex-1">

            <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-semibold text-slate-900">{{ $announcement->title }}</p>

                @if($showAudience)
                    <span class="text-[10px] font-medium rounded-full px-2 py-0.5 {{ $style['badge'] }}">
                        {{ $announcement->audienceLabel() }}
                    </span>
                @endif
            </div>

            <p class="text-sm text-slate-600 mt-1 whitespace-pre-line leading-relaxed"
               @if($long) :class="open ? '' : 'line-clamp-2'" @endif>{{ $announcement->body }}</p>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2">
                <p class="text-xs text-slate-400">
                    {{ $announcement->poster?->name ?? 'NOVA' }} · {{ $announcement->created_at->diffForHumans() }}
                </p>

                @if($long)
                    <button type="button" @click="open = ! open"
                            class="text-xs font-medium text-[var(--brand)] hover:underline">
                        <span x-show="! open">{{ __('Read more') }}</span>
                        <span x-show="open" x-cloak>{{ __('Show less') }}</span>
                    </button>
                @endif

                {{-- Only where the caller passed an action, so the same row
                     stays read-only everywhere a student meets it. --}}
                @isset($deleteAction)
                    <form method="POST" action="{{ $deleteAction }}" class="ml-auto">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">
                            {{ __('Delete') }}
                        </button>
                    </form>
                @endisset
            </div>

        </div>
    </div>
</div>
