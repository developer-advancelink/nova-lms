{{--
    How to reach whoever runs this installation.

    The same three rows — email, phone, office — were written out five times
    across the sign-in, register and forgot-password screens, each with the
    institution's details typed into the markup. Showing the product to
    anyone else meant editing all five and hoping none were missed.

    Reads config('tenant.support'), so it says whatever the current
    institution's profile says — including saying nothing: a profile with no
    office set drops that row instead of printing a blank one.
--}}
@php
    $support = config('tenant.support');
@endphp

<div class="rounded-lg bg-white ring-1 ring-slate-300 px-4 py-4 space-y-3 mb-6">

    <div class="flex items-start gap-3">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 text-[var(--ink)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
        </svg>
        <div class="min-w-0">
            <p class="text-[11px] font-semibold tracking-wide uppercase text-slate-500">{{ __('Email') }}</p>
            <a href="mailto:{{ $support['admin_email'] }}" class="text-sm text-slate-800 hover:text-[var(--ink)] break-all">
                {{ $support['admin_email'] }}
            </a>
        </div>
    </div>

    <div class="flex items-start gap-3">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 text-[var(--ink)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a1.5 1.5 0 001.5-1.5v-3.028a1.5 1.5 0 00-1.212-1.472l-4.493-.899a1.5 1.5 0 00-1.541.67l-.622 1.036a12.032 12.032 0 01-6.16-6.16l1.036-.622a1.5 1.5 0 00.67-1.541l-.899-4.493A1.5 1.5 0 007.028 3H4.5a1.5 1.5 0 00-1.5 1.5v2.25z" />
        </svg>
        <div class="min-w-0">
            <p class="text-[11px] font-semibold tracking-wide uppercase text-slate-500">{{ __('Phone') }}</p>
            <a href="tel:{{ $support['phone_href'] }}" class="text-sm text-slate-800 hover:text-[var(--ink)]">
                {{ $support['phone'] }}
            </a>
        </div>
    </div>

    @if(filled($support['office_short'] ?? null))
        <div class="flex items-start gap-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 text-[var(--ink)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.804a1.125 1.125 0 00-1.006 0L3.622 6.24C3.24 6.43 3 6.822 3 7.247v10.006c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" />
            </svg>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold tracking-wide uppercase text-slate-500">{{ __('Office') }}</p>
                <p class="text-sm text-slate-800">{{ $support['office_short'] }}</p>
            </div>
        </div>
    @endif

</div>
