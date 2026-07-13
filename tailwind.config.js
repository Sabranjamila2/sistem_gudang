import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    safelist: [
        {
            pattern: /bg-(emerald|yellow|amber|sky|red|indigo|orange|teal|gray|slate)-(50|100|200|500|600|700)/,
        },
        {
            pattern: /text-(emerald|yellow|amber|sky|red|indigo|orange|teal|gray|slate|white)-(100|200|500|600|700|800|900|950)/,
        },
        {
            pattern: /border-(emerald|yellow|amber|sky|red|indigo|orange|teal|gray|slate)-(100|200|300|400|500|600|700|800|900)/,
        },
        {
            pattern: /ring-(emerald|yellow|amber|sky|red|indigo|orange|teal|gray|slate)-(100|200|300|400|500)/,
        },
        'text-white',
    ],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
