{{--
    The copyright bar at the foot of every page.

    Expects:
      $wrapper  layout classes for this placement — the full footer sits this
                under three columns of marketing, while on every other screen
                it is the whole footer.

    Its own file because the line in it names the company. There were two
    copies before, so a wording change had to be made twice and would have
    gone half-applied without anyone noticing: the slim bar is what most of
    the app shows, and the full one only appears on two dashboards.
--}}
<div class="{{ $wrapper }}">

    <div class="flex items-center gap-3">
        {{-- The version of the mark with the gold glow, which is what lets the
             black diamond hold its shape against a dark footer — the earlier
             flat one lost that half of the logo entirely. Supplied on a solid
             #F7F7F7 background, so the background was keyed out and the glow's
             falloff turned into alpha; see the note in the commit.

             Decorative: the company name is spelled out immediately to its
             right, so announcing the mark would only say it twice. --}}
        <img src="{{ asset('images/advancelink-logo.png') }}"
             alt=""
             width="512" height="416"
             class="h-6 w-auto flex-shrink-0">

        <p class="text-[10px] text-shell-fg">
            {{-- date('Y') rather than a fixed year: it reads 2026 today and
                 will not need editing in January. --}}
            {{-- The company name is a name and stays put; only the
                 sentence around it turns over. --}}
            {{ __('Copyright © :year Advancelink Company. All Rights Reserved.', ['year' => date('Y')]) }}
        </p>
    </div>

    <div class="flex items-center gap-1 text-shell-fg">
        <a href="/privacy"  class="text-[10px] hover:text-white transition-colors">{{ __('Privacy Policy') }}</a>
        <span class="text-shell-dim mx-1">&middot;</span>
        <a href="/terms"    class="text-[10px] hover:text-white transition-colors">{{ __('Terms of Use') }}</a>
        <span class="text-shell-dim mx-1">&middot;</span>
        <a href="/security" class="text-[10px] hover:text-white transition-colors">{{ __('Security') }}</a>
    </div>

</div>
