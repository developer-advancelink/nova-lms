{{--
    One place for the line icons the admin screens draw.

    Expects:
      $name   which glyph; an unknown name draws nothing rather than a box
      $class  optional sizing and colour, defaulting to a 5x5 currentColor glyph

    Outline paths at 24x24 with stroke-width 2 — the same drawing the topbar
    and sidebar already use, so a glyph added here sits beside them without
    looking imported from somewhere else. Colour comes from the parent through
    currentColor, which is why each caller wraps this in its own tinted square
    rather than passing a fill.
--}}
@php
    $paths = [
        'students' => ['M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],

        'lecturers' => ['M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222'],

        'modules' => ['M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],

        // A shield rather than a bare tick: the tick on its own is the
        // all-clear glyph below, and the two must not read alike.
        'admins' => ['M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],

        'announcements' => ['M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],

        'alert' => ['M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],

        'check' => ['M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],

        'arrow' => ['M14 5l7 7m0 0l-7 7m7-7H3'],
    ];
@endphp

@if(isset($paths[$name]))
    <svg class="{{ $class ?? 'w-5 h-5' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
        @foreach($paths[$name] as $d)
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $d }}" />
        @endforeach
    </svg>
@endif
