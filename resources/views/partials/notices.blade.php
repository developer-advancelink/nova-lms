{{-- ADMIN NOTICES — the department and system-wide announcements

     Course announcements stay on the course page, where their context is.
     These two kinds have no course to sit under, so the dashboard is where
     they land: the one screen everybody opens.

     Expects $notices, an Announcement collection already filtered by
     Announcement::visibleTo().

     One panel with a heading, not a stack of loose cards. Four cards read as
     four unrelated alarms and filled the screen before the dashboard itself;
     one panel reads as "your announcements", which is what they are. Past
     the first few the rest fold away, so a busy week cannot bury everything
     underneath it.
--}}
@php
    $notices = $notices ?? collect();

    // Enough to see at a glance that something is waiting, few enough that
    // the dashboard still starts near the top of the screen.
    $shown = 3;
    $hidden = max(0, $notices->count() - $shown);
@endphp

@if($notices->isNotEmpty())
    <div x-data="{ all: false }" class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

        <div class="px-5 py-3 border-b border-[var(--surface)] flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-slate-900">{{ __('Announcements') }}</h2>
            <span class="text-xs text-slate-400">
                {{ trans_choice(':count notice|:count notices', $notices->count(), ['count' => $notices->count()]) }}
            </span>
        </div>

        <div class="divide-y divide-[var(--surface)]">
            @foreach($notices as $index => $notice)
                <div @if($index >= $shown) x-show="all" x-cloak @endif>
                    @include('partials.announcement-card', ['announcement' => $notice])
                </div>
            @endforeach
        </div>

        @if($hidden > 0)
            <button type="button" @click="all = ! all"
                    class="w-full px-5 py-2.5 border-t border-[var(--surface)] bg-[#F7FAFC]
                           text-xs font-medium text-[var(--brand)] hover:bg-[var(--surface)] transition-colors">
                <span x-show="! all">
                    {{ trans_choice('Show :count older notice|Show :count older notices', $hidden, ['count' => $hidden]) }}
                </span>
                <span x-show="all" x-cloak>{{ __('Show less') }}</span>
            </button>
        @endif

    </div>
@endif
