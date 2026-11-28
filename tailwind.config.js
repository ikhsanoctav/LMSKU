import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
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
                ukri: {
                    50: '#fdf3f3',
                    100: '#fbe4e4',
                    200: '#f7cdcd',
                    300: '#f0a8a8',
                    400: '#e47373',
                    500: '#b51616',
                    600: '#971010', // Warna Resmi Merah UKRI
                    700: '#800c0c',
                    800: '#680a0a',
                    900: '#520808',
                    DEFAULT: '#971010',
                },
                red: {
                    50: '#fdf3f3',
                    100: '#fbe4e4',
                    200: '#f7cdcd',
                    300: '#f0a8a8',
                    400: '#e47373',
                    500: '#b51616',
                    600: '#971010', // Warna Resmi Merah UKRI
                    700: '#800c0c',
                    800: '#680a0a',
                    900: '#520808',
                },
            },
        },
    },

    plugins: [forms],
};
