<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Login — NOVA') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('partials.theme')
</head>

{{--
    A split card: who this is on the left, what to do on the right.

    The brand panel carries the shell colour the signed-in app uses, so the
    first screen and every screen after it belong to the same product, and the
    gold seam between the panels is the same gold that marks the current page
    in the sidebar.

    Deliberately NOT a tabbed card. A Login / Sign up pair implies you can
    make your own account, and on NOVA you cannot — accounts are created by an
    administrator. The left panel offers that route instead, as a question
    rather than a tab that leads nowhere.
--}}
<body x-data="{ activeModal: null }" class="nova-paper min-h-screen flex flex-col">

    <div class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-4xl">

            {{-- A lighter shadow than a dark page wants, and a hairline ring:
                 on cream, black/40 reads as a smudge under the card rather
                 than as the card lifting off the page. --}}
            <div class="grid md:grid-cols-5 rounded-2xl overflow-hidden ring-1 ring-slate-900/5 shadow-2xl shadow-slate-900/15">

                {{-- ============ BRAND PANEL ============ --}}
                {{-- The seam is a border rather than a third column, so it
                     turns from a vertical rule into a horizontal one when the
                     panels stack, without any extra markup. --}}
                <div class="md:col-span-2 bg-shell p-8 sm:p-10 flex flex-col gap-8
                            border-b-4 md:border-b-0 md:border-r-4 border-[var(--accent)]">

                    {{-- flex-1 + justify-center, so the name sits on the panel's
                         midline on a wide screen instead of clinging to the top
                         edge. On a phone the panel is only as tall as its
                         contents, so this costs nothing there. --}}
                    <div class="flex-1 flex flex-col justify-center gap-6">
                        <div class="flex items-center gap-3">
                            <span class="w-1 h-10 rounded-full bg-[var(--accent)] flex-shrink-0"></span>
                            <div class="min-w-0">
                                <p class="text-2xl font-semibold tracking-[0.15em] text-white leading-none">NOVA</p>
                                <p class="text-[9px] tracking-[0.18em] uppercase text-shell-fg mt-1.5 leading-tight">
                                    Networked Online Virtual Academy
                                </p>
                            </div>
                        </div>

                        {{-- Optional. An institution that would rather not
                             announce itself on its own sign-in screen leaves
                             the tagline empty in its profile, and the panel
                             closes up rather than leaving a gap. --}}
                        @if(filled(config('tenant.tagline')))
                            <p class="text-sm text-shell-fg leading-relaxed">
                                {{ __(config('tenant.tagline')) }}
                            </p>
                        @endif
                    </div>

                    {{-- Stays at the foot of the panel on a wide screen and
                         simply follows the text on a narrow one. --}}
                    <button type="button"
                            @click="activeModal = 'register'"
                            class="group flex items-center gap-3 text-left text-sm text-shell-fg hover:text-white transition-colors">
                        <span class="rounded-lg bg-shell-hover p-2 text-[var(--accent)] flex-shrink-0 group-hover:bg-shell-active transition-colors">
                            @include('partials.icon', ['name' => 'help', 'class' => 'w-4 h-4'])
                        </span>
                        <span>{{ __("Need an account, or can't get in?") }}</span>
                    </button>

                </div>

                {{-- ============ FORM PANEL ============ --}}
                <div class="md:col-span-3 bg-white p-8 sm:p-10">

                    {{-- The switcher rides on the heading row rather than
                         sitting in the brand panel: someone who cannot read
                         the form is looking at the form, and this is the
                         first place their eye lands after the heading. --}}
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h1 class="text-3xl font-semibold text-[var(--brand)]">{{ __('Welcome back') }}</h1>
                            <p class="text-sm text-slate-500 mt-1.5">{{ __('Log in to continue to NOVA.') }}</p>
                        </div>
                        <div class="-mt-1 flex-shrink-0">
                            @include('partials.locale-switcher', ['variant' => 'light'])
                        </div>
                    </div>

                    {{-- SESSION STATUS --}}
                    @if(session('status'))
                        <div class="mt-6 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
                            {{ session('status') }}
                        </div>
                    @endif

                    {{-- VALIDATION ERRORS --}}
                    @if($errors->any())
                        <div class="mt-6 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                            <ul class="space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
                        @csrf

                        @php
                            $field = 'w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] pl-10 pr-3 py-3 text-sm text-slate-900
                                      placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all';
                            $leading = 'absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none';
                        @endphp

                        {{-- EMAIL --}}
                        {{-- A real label rather than a placeholder standing in
                             for one: a placeholder leaves as soon as you type,
                             taking with it the only clue about what belongs in
                             the box. autocomplete lets a password manager fill
                             the pair, which the previous version did not. --}}
                        <div>
                            <label for="email" class="block text-xs font-medium text-slate-600 mb-1.5">
                                {{ __('Email address') }}
                            </label>
                            <div class="relative">
                                <span class="{{ $leading }}">
                                    @include('partials.icon', ['name' => 'mail', 'class' => 'w-4 h-4'])
                                </span>
                                <input type="email"
                                       name="email"
                                       id="email"
                                       value="{{ old('email') }}"
                                       required
                                       autofocus
                                       autocomplete="username"
                                       {{-- Built inside one expression rather than written as you@{{ ... }}:
                                            Blade reads @{{ as the escape for a literal
                                            brace, so that form prints the braces. --}}
                                       placeholder="{{ 'you@'.config('tenant.email_domain') }}"
                                       class="{{ $field }}">
                            </div>
                        </div>

                        {{-- PASSWORD --}}
                        <div>
                            <label for="password" class="block text-xs font-medium text-slate-600 mb-1.5">
                                {{ __('Password') }}
                            </label>
                            <div class="relative">
                                <span class="{{ $leading }}">
                                    @include('partials.icon', ['name' => 'lock', 'class' => 'w-4 h-4'])
                                </span>
                                <input type="password"
                                       name="password"
                                       id="password"
                                       required
                                       autocomplete="current-password"
                                       class="{{ $field }}">
                            </div>
                        </div>

                        {{-- REMEMBER / FORGOT --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <label for="remember" class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                                <input type="checkbox"
                                       name="remember"
                                       id="remember"
                                       class="rounded border-slate-400 text-[var(--brand)] focus:ring-[var(--brand)]">
                                {{ __('Remember me') }}
                            </label>

                            <button type="button"
                                    @click="activeModal = 'forgot'"
                                    class="text-sm font-medium text-[var(--brand)] hover:text-[var(--brand-hover)] hover:underline underline-offset-2 transition-colors">
                                {{ __('Forgot password?') }}
                            </button>
                        </div>

                        <button type="submit"
                                class="w-full rounded-lg bg-[var(--brand)] py-3 text-sm font-semibold text-white
                                       hover:bg-[var(--brand-hover)] focus:outline-none focus:ring-2 focus:ring-[var(--brand)] focus:ring-offset-2
                                       transition-colors">
                            {{ __('Log in') }}
                        </button>

                    </form>

                </div>

            </div>

        </div>
    </div>

    {{-- FOOTER --}}
    {{-- The same bar every signed-in screen ends with, rather than the taller
         auth footer the other guest pages use. The contact details that bar
         drops are not lost from this screen: they are in the modal behind
         "Need an account, or can't get in?", which is where someone locked
         out is already looking. Register and forgot-password still use
         partials/login-footer. --}}
    <footer class="bg-shell border-t border-shell-line mt-auto">
        @include('partials.footer-bar', [
            'wrapper' => 'px-4 sm:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left',
        ])
    </footer>

    {{-- MODAL BACKDROP + PANELS --}}
    <div x-cloak
         x-show="activeModal !== null"
         x-transition.opacity
         @keydown.escape.window="activeModal = null"
         class="fixed inset-0 z-50 flex items-center justify-center px-4 bg-black/60">

        {{-- click outside to close --}}
        <div class="absolute inset-0" @click="activeModal = null"></div>

        {{-- REGISTER MODAL --}}
        <div x-show="activeModal === 'register'"
             x-transition
             @click.outside="activeModal = null"
             class="relative w-full max-w-sm rounded-2xl p-8 bg-[#F5F3EE]">

            <button type="button"
                    @click="activeModal = null"
                    class="absolute top-4 right-4 text-slate-400 hover:text-slate-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="flex justify-center mb-5">
                <div class="w-12 h-12 rounded-full bg-[var(--ink)] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[var(--accent)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
            </div>

            <h2 class="text-center text-sm font-semibold tracking-wide uppercase text-slate-800 mb-2">
                {{ __('Account Registration') }}
            </h2>

            <p class="text-center text-sm text-slate-600 leading-relaxed mb-6">
                {{ __('Accounts on NOVA are created and managed by your administrator. Please reach out with your name and role to request access.') }}
            </p>

            @include('partials.support-contact')

            <button type="button"
                    @click="activeModal = null"
                    class="block w-full text-center rounded-lg py-2.5 text-sm font-semibold tracking-wide uppercase text-white transition-colors
                           bg-[var(--ink)] hover:bg-[#1B2D47]">
                {{ __('Close') }}
            </button>
        </div>

        {{-- FORGOT PASSWORD MODAL --}}
        <div x-show="activeModal === 'forgot'"
             x-transition
             @click.outside="activeModal = null"
             class="relative w-full max-w-sm rounded-2xl p-8 bg-[#F5F3EE]">

            <button type="button"
                    @click="activeModal = null"
                    class="absolute top-4 right-4 text-slate-400 hover:text-slate-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="flex justify-center mb-5">
                <div class="w-12 h-12 rounded-full bg-[var(--ink)] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[var(--accent)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                    </svg>
                </div>
            </div>

            <h2 class="text-center text-sm font-semibold tracking-wide uppercase text-slate-800 mb-2">
                {{ __('Password Reset') }}
            </h2>

            <p class="text-center text-sm text-slate-600 leading-relaxed mb-6">
                {{ __('Password resets on NOVA are handled by your administrator. Please reach out with your registered email to request a reset.') }}
            </p>

            @include('partials.support-contact')

            <button type="button"
                    @click="activeModal = null"
                    class="block w-full text-center rounded-lg py-2.5 text-sm font-semibold tracking-wide uppercase text-white transition-colors
                           bg-[var(--ink)] hover:bg-[#1B2D47]">
                {{ __('Close') }}
            </button>
        </div>

    </div>

</body>
</html>
