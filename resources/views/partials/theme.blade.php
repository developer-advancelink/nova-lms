{{--
    The institution's palette, as CSS custom properties.

    Brand colours used to be hex literals written into the markup — 272 of
    them — so the Ministry's navy was compiled into the stylesheet and no
    other institution could be shown the product in its own colours. They are
    variables now, emitted here from the tenant profile, which is what lets
    two builds of the same code look different at runtime.

    Only the brand sits here. The light greys the cards and inputs are built
    from are surfaces rather than identity: they read correctly under any
    brand, and leaving them alone kept this change to a third of the size.

    Belongs in <head> of every page that renders chrome — including the
    sign-in screens, which do not extend the main layout.
--}}
@php
    $theme = config('tenant.theme');
@endphp

<style>
    :root {
        --brand: {{ $theme['brand'] }};
        --brand-hover: {{ $theme['brand_hover'] }};
        --accent: {{ $theme['accent'] }};
        --accent-hover: {{ $theme['accent_hover'] }};

        /* Dark enough to carry small text on an accent-coloured tile. */
        --ink: {{ $theme['ink'] }};

        /* The page behind the cards; the two stops are its gradient. */
        --canvas: {{ $theme['canvas'] }};
        --canvas-from: {{ $theme['canvas_from'] }};
        --canvas-to: {{ $theme['canvas_to'] }};

        /* The sidebar and footer. Read through the `shell` colours in
           tailwind.config.js, so bg-shell and friends resolve to these. */
        --shell: {{ $theme['shell'] }};
        --shell-hover: {{ $theme['shell_hover'] }};
        --shell-active: {{ $theme['shell_active'] }};
        --shell-line: {{ $theme['shell_line'] }};
        --shell-fg: {{ $theme['shell_fg'] }};
        --shell-dim: {{ $theme['shell_dim'] }};
    }
</style>
