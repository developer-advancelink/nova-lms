{{-- AUTH FOOTER — login, register and forgot-password

     This was the same three-column marketing footer the dashboards use, which
     on a 900px screen took 352px: 39% of the viewport, below a sign-in box
     that needs barely a third of it.

     Those columns sell the product to someone deciding whether to use NOVA.
     Nobody on this page is deciding that — they already have an account and
     are trying to get in. So what survives is the one thing this screen
     genuinely needs: who to contact when you cannot sign in, plus the legal
     links. The same reasoning as partials/footer.blade.php, which keeps the
     full footer for the dashboards and a slim bar everywhere else.
--}}
<footer class="bg-[#0A1628] w-full border-t border-[#1A2D45] mt-auto">

    <div class="px-6 sm:px-10 py-4 flex flex-col sm:flex-row flex-wrap items-center justify-between gap-x-6 gap-y-3">

        {{-- The lifeline: you are on this page because you cannot get in. --}}
        <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 order-1">
            <a href="mailto:{{ config('tenant.support.email') }}"
               class="flex items-center gap-2 text-[11px] text-[#A8B3C4] hover:text-white transition-colors">
                <svg class="w-3.5 h-3.5 text-[var(--accent)] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                {{ config('tenant.support.email') }}
            </a>
            <a href="tel:{{ config('tenant.support.phone_href') }}"
               class="flex items-center gap-2 text-[11px] text-[#A8B3C4] hover:text-white transition-colors">
                <svg class="w-3.5 h-3.5 text-[var(--accent)] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                </svg>
                {{ config('tenant.support.phone') }}
            </a>
        </div>

        {{-- Legal links sit last in the markup but read right on desktop. --}}
        <div class="flex items-center gap-1 text-[#7C8AA0] order-3 sm:order-2">
            <a href="/privacy"  class="text-[10px] hover:text-white transition-colors">{{ __('Privacy Policy') }}</a>
            <span class="text-[#1A2D45] mx-1">&middot;</span>
            <a href="/terms"    class="text-[10px] hover:text-white transition-colors">{{ __('Terms of Use') }}</a>
            <span class="text-[#1A2D45] mx-1">&middot;</span>
            <a href="/security" class="text-[10px] hover:text-white transition-colors">{{ __('Security') }}</a>
        </div>

        <p class="text-[10px] text-[#7C8AA0] text-center order-2 sm:order-3 w-full sm:w-auto">
            Copyright &copy; {{ date('Y') }} Advancelink Company. All Rights Reserved.
        </p>

    </div>

</footer>
