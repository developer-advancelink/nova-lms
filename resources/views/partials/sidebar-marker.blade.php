{{--
    The gold bar beside the current sidebar item.

    Expects: $on — whether this item is the current page.

    Pulled out to -left-3 against the nav's px-3, so it sits flush with the
    sidebar's own edge rather than floating inside the row. Rendered only when
    on, and absolutely positioned, so it costs the row no width either way and
    nothing shifts as you move between pages.

    Its own file because the row and the drawer button both need it, and a
    marker that drifts between the two would make one of them look like the
    current page when it is not.
--}}
@if($on ?? false)
    <span aria-hidden="true"
          class="absolute -left-3 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-[var(--accent)]"></span>
@endif
