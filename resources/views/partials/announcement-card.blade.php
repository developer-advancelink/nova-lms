{{-- ONE ANNOUNCEMENT, STYLED BY HOW FAR IT REACHES

     Expects:
       $announcement
       $showAudience  optional, defaults true — the badge saying who it reached

     Announcements used to be flat grey boxes that read as page furniture. They
     now share one shape — accent bar, megaphone, title, body, attribution — and
     differ only in weight, so the three kinds form a visible hierarchy rather
     than three unrelated designs:

       system-wide  amber, heaviest. Everyone, and usually urgent.
       department   navy. Official, from the people running your department.
       course       slate, lightest. Routine, from your lecturer.

     An admin notice therefore always out-shouts a course one on the same
     screen, which is the point.
--}}
@php
    $showAudience = $showAudience ?? true;

    $tier = $announcement->isSystemWide()
        ? 'system'
        : ($announcement->isDepartmentWide() ? 'department' : 'course');

    $style = [
        'system' => [
            'wrap'   => 'bg-amber-50 border-amber-200 ring-1 ring-amber-200',
            'accent' => 'bg-amber-400',
            'icon'   => 'text-amber-600',
            'title'  => 'text-amber-950 font-semibold',
            'badge'  => 'bg-amber-200 text-amber-900',
            'body'   => 'text-amber-900/80',
            'meta'   => 'text-amber-800/60',
        ],
        'department' => [
            'wrap'   => 'bg-white border-[#C8D3E0] ring-1 ring-[#C8D3E0]',
            'accent' => 'bg-[var(--brand)]',
            'icon'   => 'text-[var(--brand)]',
            'title'  => 'text-slate-900 font-semibold',
            'badge'  => 'bg-[#E8EEF4] text-[var(--brand)]',
            'body'   => 'text-slate-600',
            'meta'   => 'text-slate-400',
        ],
        'course' => [
            'wrap'   => 'bg-[#F2F5F9] border-[#C8D3E0]',
            'accent' => 'bg-slate-300',
            'icon'   => 'text-slate-400',
            'title'  => 'text-slate-800 font-medium',
            'badge'  => 'bg-white text-slate-500',
            'body'   => 'text-slate-500',
            'meta'   => 'text-slate-400',
        ],
    ][$tier];
@endphp

<div class="relative overflow-hidden rounded-xl border pl-5 pr-4 py-3.5 {{ $style['wrap'] }}">

    {{-- The accent bar is the fastest signal of which kind this is. --}}
    <span class="absolute inset-y-0 left-0 w-1.5 {{ $style['accent'] }}"></span>

    <div class="flex items-start gap-2.5">

        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 {{ $style['icon'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
        </svg>

        <div class="min-w-0 flex-1">

            <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm {{ $style['title'] }}">{{ $announcement->title }}</p>

                @if($showAudience)
                    <span class="text-[10px] font-medium rounded-full px-2 py-0.5 {{ $style['badge'] }}">
                        {{ $announcement->audienceLabel() }}
                    </span>
                @endif
            </div>

            <p class="text-sm mt-1 whitespace-pre-wrap {{ $style['body'] }}">{{ $announcement->body }}</p>

            <p class="text-xs mt-2 {{ $style['meta'] }}">
                {{ $announcement->poster?->name ?? 'NOVA' }} · {{ $announcement->created_at->diffForHumans() }}
            </p>

        </div>
    </div>
</div>
