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
            colors: {
                // Token warna UIN — sumber nilai ada di resources/css/app.css (:root)
                'uin-blue': 'rgb(var(--uin-blue) / <alpha-value>)',
                'uin-blue-dark': 'rgb(var(--uin-blue-dark) / <alpha-value>)',
                'uin-gold': 'rgb(var(--uin-gold) / <alpha-value>)',
                'uin-gold-hover': 'rgb(var(--uin-gold-hover) / <alpha-value>)',
                'uin-gold-ink': 'rgb(var(--uin-gold-ink) / <alpha-value>)',
                'uin-gold-soft': 'rgb(var(--uin-gold-soft) / <alpha-value>)',
                'uin-green': 'rgb(var(--uin-green) / <alpha-value>)',
                'uin-temuan': 'rgb(var(--uin-temuan) / <alpha-value>)',
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
