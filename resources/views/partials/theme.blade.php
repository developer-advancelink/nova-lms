{{--
    The institution's palette, as CSS custom properties.

    Brand colours used to be hex literals written into the markup — 272 of
    them — so the Ministry's navy was compiled into the stylesheet and no
    other institution could be shown the product in its own colours. They are
    variables now, emitted here from the tenant profile, which is what lets
    two builds of the same code look different at runtime.

    The cards and their dividers sit here too. They were left as hex literals
    the first time round, on the grounds that they were neutral greys that
    would read correctly under any brand. They are neither: both were the
    Ministry's navy mixed into white, which nothing gave away while navy was
    the only brand. A green build showed them for what they were.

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

        /* The cards, inputs and table fills, and the lines between them. */
        --surface: {{ $theme['surface'] }};
        --line: {{ $theme['line'] }};
    }
</style>
