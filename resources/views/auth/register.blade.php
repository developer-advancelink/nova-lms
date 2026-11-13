<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Register — NOVA') }}</title>
    @vite('resources/css/app.css')

    @include('partials.theme')
</head>

<body class="min-h-screen flex flex-col overflow-y-auto bg-[var(--ink)]">

    {{-- REGISTER CONTENT --}}
    <div class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">

            {{-- WORDMARK --}}
            <div class="mb-10 text-center">
                <h1 class="text-4xl font-semibold tracking-[0.15em] text-white">NOVA</h1>
                <p class="text-[11px] tracking-[0.2em] uppercase text-slate-400 mt-2">
                    Networked Online Virtual Academy
                </p>
            </div>

            {{-- CARD --}}
            <div class="rounded-sm p-8 bg-[#F5F3EE]">

                {{-- ICON --}}
                <div class="flex justify-center mb-5">
                    <div class="w-12 h-12 rounded-full bg-[var(--ink)] flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[var(--accent)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>

                {{-- HEADING --}}
                <h2 class="text-center text-sm font-semibold tracking-wide uppercase text-slate-800 mb-2">
                    {{ __('Account Registration') }}
                </h2>

                {{-- MESSAGE --}}
                <p class="text-center text-sm text-slate-600 leading-relaxed mb-6">
                    {{ __('Accounts on NOVA are created and managed by your administrator. Please reach out with your name and role to request access.') }}
                </p>

                {{-- CONTACT DETAILS --}}
                @include('partials.support-contact')

                {{-- BACK TO LOGIN --}}
                <a href="{{ route('login') }}"
                   class="block w-full text-center rounded-sm py-2.5 text-sm font-semibold tracking-wide uppercase text-white transition-colors
                          bg-[var(--ink)] hover:bg-[#1B2D47]">
                    {{ __('Back to sign in') }}
                </a>

            </div>

        </div>
    </div>

    {{-- FOOTER --}}
    @include('partials.login-footer')

</body>
</html>