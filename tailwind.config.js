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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Georgia', 'Times New Roman', 'serif'],
            },
            colors: {
                app: {
                    background: '#F4F1EB',
                    sidebar: '#E8E2D8',
                    primary: '#80664D',
                    card: '#FFFFFF',
                    text: '#332C25',
                    border: '#DDD5CA',
                },
            },
        },
    },

    plugins: [forms],
};
