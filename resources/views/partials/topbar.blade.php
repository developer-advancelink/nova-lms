{{--
    SHARED TOPBAR
    Used by both lecturer and student layouts.
--}}
@php
    $quickActions = $quickActions ?? [];

@endphp

<header class="relative z-30 h-16 bg-white border-b border-slate-200 shadow-[0_1px_2px_rgba(15,27,45,0.04),0_6px_16px_-8px_rgba(15,27,45,0.12)] flex items-center justify-between gap-2 px-4 sm:px-6 lg:px-8 flex-shrink-0">

    {{-- LEFT: nav toggle + page title --}}
    <div class="flex items-center gap-3 min-w-0">

        {{-- Only needed where the sidebar is off-canvas. --}}
        <button type="button"
                @click="navOpen = true"
                aria-label="{{ __('Open navigation') }}"
                class="lg:hidden -ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <h1 class="text-base sm:text-lg font-semibold text-slate-900 truncate">
            {{-- The section already yields a translated title where it
                 has one; the fallback is translated here. --}}
            @yield('page-title', __('Dashboard'))
        </h1>
    </div>

    {{-- RIGHT SIDE

         There was a bell here once that was a drawing: no handler, and an
         unread dot reading a variable nothing in the application ever set.
         It was taken out on the grounds that chrome which does nothing is
         worse than chrome which is absent, and left a note saying what it
         would take to bring it back — unread messages, announcements aimed
         at this user, and deadlines a few days out, all of which the
         database already held.

         That is what it reads now. AlertService derives the lot from the
         same rows the dashboards use, so the bell cannot disagree with the
         screen under it.

         The search field is still gone. It had no name, no form around it
         and no route behind it, and the Calendar screen keeps its own
         search, which is real. --}}
    <div class="flex items-center gap-2 sm:gap-3">

        {{-- QUICK ACTIONS (lecturer only) --}}
        @if(count($quickActions) > 0)
            <div x-data="{ open: false }" class="relative">
                <button
                    @click="open = !open"
                    class="rounded-lg bg-[var(--brand)] text-white px-3 sm:px-4 py-2 text-sm font-medium
                           whitespace-nowrap hover:bg-[var(--brand-hover)] transition-colors">
                    <span class="sm:hidden">+</span>
                    <span class="hidden sm:inline">+ {{ __('Quick actions') }}</span>
                </button>
                <div
                    x-cloak
                    x-show="open"
                    @click.outside="open = false"
                    x-transition
                    class="absolute right-0 top-full mt-2 w-52 bg-white rounded-xl shadow-lg ring-1 ring-slate-200 z-50 overflow-hidden">
                    @foreach($quickActions as $i => $action)
                        <a href="{{ $action['href'] }}"
                           class="block px-4 py-3 text-sm text-slate-700 hover:bg-[var(--surface)] transition-colors {{ $i > 0 ? 'border-t border-slate-100' : '' }}">
                            {{ __($action['label']) }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ALERTS --}}
        @include('partials.notification-bell')

        {{-- LANGUAGE --}}
        {{-- Out in the bar rather than buried in the profile menu: on a
             deployment that offers two languages, this is a control people
             reach for, not a setting they visit once. --}}
        @include('partials.locale-switcher', ['variant' => 'light'])

        {{-- DIVIDER --}}
        <div class="hidden sm:block w-px h-6 bg-slate-200"></div>

        {{-- USER — the name and role drop away on phones; the sidebar's user
             card still carries both. --}}
        <div class="flex items-center gap-2.5">
            @include('partials.avatar', ['user' => Auth::user(), 'class' => 'w-8 h-8 rounded-lg'])
            <div class="leading-tight hidden sm:block">
                <p class="text-sm font-medium text-slate-900">{{ Auth::user()->name }}</p>
                <p class="text-xs text-slate-400">{{ Auth::user()->roleLabel() }}</p>
            </div>
        </div>

    </div>

</header>