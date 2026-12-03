import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',

        // Some Tailwind classes are returned from PHP, not written in Blade —
        // Department::pillClasses() and User::rolePillClasses(). Compiled Blade
        // holds the expression, not its result, so without this glob those
        // classes are never generated and the pills render unstyled.
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },

            // The app shell: the sidebar, the footer, and the scrim behind
            // the mobile nav. Named rather than written inline like the rest
            // of this app's colours, because "what colour is the shell" is
            // one decision that was spelled out in about forty places — so
            // changing it meant finding every one of them and missing any
            // meant a rail that half changed.
            //
            // The page canvas between the rails is a separate decision and
            // lives in resources/css/app.css (.nova-canvas).
            colors: {
                // Variables rather than fixed hex, so the rails follow the
                // institution like the rest of the palette. The class names
                // are unchanged, so no view moved.
                //
                // One consequence worth knowing: an opacity modifier cannot
                // be applied to a var(), so `bg-shell/50` silently renders
                // fully opaque. The one place that did this — the mobile nav
                // backdrop — is bg-black/60 now, which is what a scrim wants
                // to be anyway.
                shell: {
                    DEFAULT: 'var(--shell)',        // the rails themselves
                    hover:   'var(--shell-hover)',
                    active:  'var(--shell-active)', // the current nav row
                    line:    'var(--shell-line)',   // dividers
                    fg:      'var(--shell-fg)',     // anything meant to be read
                    dim:     'var(--shell-dim)',    // icons, separators, labels
                },
            },
        },
    },

    plugins: [forms],
};
