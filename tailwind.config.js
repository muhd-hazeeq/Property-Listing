import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // ProperLy's colours, taken from the logo. Components use
                // brand-600, accent-400 etc. instead of a named colour, so a
                // rebrand only changes these two scales.
                //
                // brand: the logo's navy, #0B3C5D, placed at 600 because
                // buttons and links use brand-600. Lighter shades are for
                // hovers, tints and text in dark mode.
                brand: {
                    50: '#eef5fa',
                    100: '#d7e7f2',
                    200: '#b2cfe5',
                    300: '#80afd1',
                    400: '#4a88b8',
                    500: '#1d5a85',
                    600: '#0b3c5d',
                    700: '#09314d',
                    800: '#07273d',
                    900: '#051d2e',
                    950: '#03131f',
                },
                // accent: the logo's amber, #F2A541 (at 400), for highlights
                // such as the active menu item and "For rent" badges.
                accent: {
                    50: '#fef8ec',
                    100: '#fcedcb',
                    200: '#f9d892',
                    300: '#f6c063',
                    400: '#f2a541',
                    500: '#e8891f',
                    600: '#cc6914',
                    700: '#a94d14',
                    800: '#893d17',
                    900: '#713316',
                    950: '#411908',
                },
            },
        },
    },

    plugins: [forms],
};
