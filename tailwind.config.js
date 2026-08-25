import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Data/body text — optimized for Arabic numbers and names
                sans: ['Tajawal', 'Instrument Sans', ...defaultTheme.fontFamily.sans],
                // Display/heading font
                heading: ['Cairo', 'Tajawal', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Warm copper/amber — main brand color
                amber: {
                    50:  '#fffbeb',
                    100: '#fef3c7',
                    200: '#fde68a',
                    300: '#fcd34d',
                    400: '#fbbf24',
                    500: '#f59e0b',
                    600: '#d97706',
                    700: '#b45309',  // ← primary brand
                    800: '#92400e',
                    900: '#78350f',
                    950: '#451a03',
                },
                // Warm cream background
                cream: {
                    50:  '#fdf8f0',
                    100: '#faf0e0',
                },
            },
            backgroundColor: {
                'page': '#fdf8f0',
            },
        },
    },

    plugins: [forms],
};
