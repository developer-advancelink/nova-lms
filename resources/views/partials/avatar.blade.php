{{--
    A stand-in portrait, until photo upload exists.

    Two paths. Where somebody has said which portrait an account shows, that
    illustration is used. Where nobody has — a new account, or one nobody has
    got to yet — a small character is drawn from the email instead, so the
    page still looks like it belongs to a person rather than falling back to
    a grey box or, worse, to one of the two pictures picked at random.

    The drawn fallback is deliberately not a photograph and deliberately not
    fetched from an avatar service: those put a hash of the address in the
    URL, which would hand a third party a list of this ministry's email
    addresses one page view at a time, and this works with no network at all.

    Expects:
      $user   the person to draw
      $class  optional size and corner radius for the wrapper, as one string,
              because the two travel together — a 32px tile in the sidebar
              wants rounded-lg where the 64px one on a profile wants
              rounded-xl. Defaults to the profile size.
--}}
@php
    $portrait = $user->genderEnum();
@endphp

@if($portrait)
    {{-- Decorative: every place this appears, the person's name is written
         beside it, so a screen reader announcing the picture too would only
         say the same thing twice. --}}
    <span class="{{ $class ?? 'w-16 h-16 rounded-xl' }} overflow-hidden flex-shrink-0 block bg-[var(--surface)]">
        <img src="{{ asset($portrait->avatar()) }}"
             alt=""
             width="256" height="256"
             class="w-full h-full object-cover">
    </span>
@else
    @php
        $seed = crc32(\Illuminate\Support\Str::lower($user->email ?: $user->name));

        $backgrounds = ['var(--brand)', 'var(--brand-hover)', '#44607C', '#2D6A5A', '#7C3A4A', '#5B4A7C'];
        $skins       = ['#F2C9A0', '#DFA877', '#C08552', '#9C6644'];
        $hairs       = ['#2B2118', '#4A3728', '#6B4423', '#141414', '#8B6F47'];
        $tops        = ['var(--surface)', 'var(--line)', '#F5F3EE'];

        // Divisors differ so the four traits vary independently; sharing one
        // would tie hair colour to skin tone.
        $bg    = $backgrounds[$seed % count($backgrounds)];
        $skin  = $skins[intdiv($seed, 6) % count($skins)];
        $hair  = $hairs[intdiv($seed, 24) % count($hairs)];
        $top   = $tops[intdiv($seed, 120) % count($tops)];
        $style = intdiv($seed, 360) % 4;
    @endphp

    <span class="{{ $class ?? 'w-16 h-16 rounded-xl' }} overflow-hidden flex-shrink-0 block">
        <svg viewBox="0 0 64 64" class="w-full h-full" role="img"
             aria-label="{{ __('Placeholder portrait for :name', ['name' => $user->name]) }}">
            <rect width="64" height="64" fill="{{ $bg }}" />

            {{-- Shoulders before the head, so the neck tucks behind them. --}}
            <path d="M8 64c0-13 11-20 24-20s24 7 24 20z" fill="{{ $top }}" />
            <rect x="27" y="34" width="10" height="12" rx="5" fill="{{ $skin }}" />
            <circle cx="32" cy="26" r="13" fill="{{ $skin }}" />

            {{-- Every hair variant starts from the same half-circle cap, so it
                 sits flush on the head whatever is added to it. --}}
            @if($style === 2)
                <path d="M19 27v9a3.5 3.5 0 007 0v-9z" fill="{{ $hair }}" />
                <path d="M38 27v9a3.5 3.5 0 007 0v-9z" fill="{{ $hair }}" />
            @endif

            <path d="M19 26a13 13 0 0126 0z" fill="{{ $hair }}" />

            @if($style === 1)
                <circle cx="32" cy="10" r="5" fill="{{ $hair }}" />
            @elseif($style === 3)
                <path d="M21 24a11 11 0 0122 0z" fill="{{ $bg }}" opacity="0.18" />
            @endif

            <circle cx="27" cy="27" r="1.6" fill="#2B2118" />
            <circle cx="37" cy="27" r="1.6" fill="#2B2118" />
            <path d="M27.5 32.5q4.5 3.5 9 0" fill="none" stroke="#2B2118"
                  stroke-width="1.6" stroke-linecap="round" opacity="0.75" />
        </svg>
    </span>
@endif
