{{--
    LANGUAGE SWITCHER

    Expects:
      $variant  'light' on the white topbar, 'dark' on the shell-coloured
                brand panel of the sign-in screen. Only the trigger changes;
                the menu is a popover and stays white in both, so it reads
                the same way wherever it is opened from.

    Draws nothing at all when the institution offers one language. A control
    whose menu has a single item is furniture, not a choice, and the chrome
    of every screen is the last place to put furniture.

    Each option is its own POST form rather than a link: switching language
    changes what every later page renders as, and a GET that does that can be
    fired by a prefetcher without anyone clicking it.
--}}
@php
    $locales = config('tenant.locales', []);
    $current = app()->getLocale();
    $variant = $variant ?? 'light';

    // The two letters on the trigger, which are a label and nothing more.
    // Malay's ISO code is 'ms' and that is what stays in the session, in
    // the catalogue filenames and in <html lang> -- 'ml' is Malayalam, and
    // a screen reader would act on it. This map only changes what is drawn.
    $abbreviations = ['ms' => 'ML'];
    $short = $abbreviations[$current] ?? $current;

    $trigger = $variant === 'dark'
        ? 'text-shell-fg hover:text-white hover:bg-shell-hover'
        : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100';
@endphp

@if(count($locales) > 1)
    <div x-data="{ open: false }" class="relative">

        <button type="button"
                @click="open = !open"
                :aria-expanded="open ? 'true' : 'false'"
                aria-haspopup="true"
                aria-label="{{ __('Language') }}"
                class="flex items-center gap-1.5 rounded-lg px-2 py-2 text-sm font-medium transition-colors {{ $trigger }}">
            @include('partials.icon', ['name' => 'globe', 'class' => 'w-[18px] h-[18px]'])
            {{-- The code, not the full name: the trigger sits in a crowded
                 row and "Bahasa Melayu" would push the user's name off a
                 narrow screen. The menu spells both out in full. --}}
            <span class="uppercase tracking-wide text-xs">{{ $short }}</span>
            <span class="opacity-60">
                @include('partials.icon', ['name' => 'chevron', 'class' => 'w-3 h-3 rotate-90'])
            </span>
        </button>

        <div x-cloak
             x-show="open"
             @click.outside="open = false"
             @keydown.escape.window="open = false"
             x-transition
             class="absolute right-0 top-full mt-2 w-48 bg-white rounded-xl shadow-lg ring-1 ring-slate-200 z-50 overflow-hidden">

            @foreach($locales as $code => $label)
                <form method="POST" action="{{ route('locale.update') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $code }}">
                    <button type="submit"
                            @if($code === $current) aria-current="true" @endif
                            class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left text-sm transition-colors
                                   {{ $loop->first ? '' : 'border-t border-slate-100' }}
                                   {{ $code === $current
                                        ? 'bg-[var(--surface)] text-slate-900 font-medium'
                                        : 'text-slate-700 hover:bg-[#F0F4F8]' }}">
                        <span>{{ $label }}</span>
                        @if($code === $current)
                            <span class="text-[var(--brand)] flex-shrink-0">
                                @include('partials.icon', ['name' => 'check', 'class' => 'w-4 h-4'])
                            </span>
                        @endif
                    </button>
                </form>
            @endforeach

        </div>

    </div>
@endif
