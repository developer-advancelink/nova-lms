{{-- LIST SORT CONTROL

     Expects:
       $options   [value => label]
       $current   the selected value
       $section   the course tab to stay on (e.g. 'grades')
       $name      optional query parameter, default 'sort'
       $label     optional control label, default 'Sort by'
       $hidden    optional [name => value] carried through the submit

     Two lists on the course page use this and they are on different tabs, so
     they can hold different parameters without colliding: grades reads `sort`
     and assignments reads `order`.

     A GET form rather than Alpine state: the gradebook is server-rendered and
     the lecturer's table is full of per-row forms, so reordering client-side
     would mean rebuilding those in JS. This way the order is also in the URL,
     which makes it shareable and survives a refresh after saving a mark.
--}}
@php
    $name = $name ?? 'sort';
    $label = $label ?? 'Sort by';
    // Whatever else the screen is holding in the URL. The gradebook drills
    // into one assignment, and reordering the cohort must not throw that away
    // and drop the marker back to the list.
    $hidden = $hidden ?? [];
@endphp
<form method="GET" class="flex items-center gap-2">
    <input type="hidden" name="section" value="{{ $section }}">
    @foreach($hidden as $hiddenName => $hiddenValue)
        <input type="hidden" name="{{ $hiddenName }}" value="{{ $hiddenValue }}">
    @endforeach

    <label for="{{ $name }}-{{ $section }}" class="text-xs font-medium text-slate-500 flex-shrink-0">{{ __($label) }}</label>

    <select id="{{ $name }}-{{ $section }}" name="{{ $name }}"
            {{-- Submitting on change keeps it to one interaction; the button
                 below is the no-JS fallback. --}}
            x-on:change="$el.form.requestSubmit()"
            class="rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-1.5 text-xs text-slate-900
                   outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
        @foreach($options as $value => $label)
            <option value="{{ $value }}" @selected($current === $value)>{{ __($label) }}</option>
        @endforeach
    </select>

    <noscript>
        <button type="submit"
                class="rounded-lg bg-[var(--brand)] text-white text-xs font-medium px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
            {{ __('Apply') }}
        </button>
    </noscript>
</form>
