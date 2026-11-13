<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Forgot Password — NOVA') }}</title>
    @vite('resources/css/app.css')

    @include('partials.theme')
</head>

<body class="min-h-screen flex flex-col overflow-y-auto bg-[var(--ink)]">

    {{-- FORGOT PASSWORD CONTENT --}}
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
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                        </svg>
                    </div>
                </div>

                {{-- HEADING --}}
                <h2 class="text-center text-sm font-semibold tracking-wide uppercase text-slate-800 mb-2">
                    {{ __('Password Reset') }}
                </h2>

                {{-- MESSAGE --}}
                <p class="text-center text-sm text-slate-600 leading-relaxed mb-6">
                    {{ __('Password resets on NOVA are handled by your administrator. Please reach out with your registered email to request a reset.') }}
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