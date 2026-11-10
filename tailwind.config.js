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
                shell: {
                    DEFAULT: '#111827', // bg-shell          the rails themselves
                    hover:   '#1F2937', // hover:bg-shell-hover
                    active:  '#374151', // bg-shell-active   the current nav row
                    line:    '#1F2937', // border-shell-line dividers
                    fg:      '#9CA3AF', // text-shell-fg     anything meant to be read (7:1)
                    dim:     '#6B7280', // text-shell-dim    icons, separators, section labels
                },
            },
        },
    },

    plugins: [forms],
};
