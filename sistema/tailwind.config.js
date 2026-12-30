import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    // El nombre de estas clases se arma al dibujar la página y Tailwind no lo encuentra solo.
    safelist: [{ pattern: /^sig-ventana-(sm|md|lg|xl)$/ }],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Inter Variable"', '"Segoe UI Variable"', '"Segoe UI"', ...defaultTheme.fontFamily.sans],
                mono: ['"Cascadia Code"', 'Consolas', ...defaultTheme.fontFamily.mono],
            },
            fontSize: {
                '2xs': ['12px', '17px'],
                xs: ['13px', '19px'],
                sm: ['14px', '21px'],
            },
            colors: {
                slate: {
                    400: '#8494a8',
                    500: '#5a6b80', // Contraste 4.5:1 o más sobre blanco y sobre el fondo
                },
                brand: {
                    50: '#eef5fc',
                    100: '#d8e9f8',
                    200: '#b3d4f1',
                    300: '#7eb7e6',
                    400: '#3f91d6',
                    500: '#1672c2',
                    600: '#0057a8', // Azul eléctrico Electrocentro
                    700: '#004182',
                    800: '#003266',
                    900: '#00244d', // Navy institucional
                    950: '#001836', // Sidebar profundo
                },
                energy: {
                    50: '#effaf0',
                    100: '#dcf4de',
                    500: '#3ba62d', // Verde señal del emblema Electrocentro
                    600: '#2d8821',
                    700: '#236b1a',
                },
                canvas: '#f3f6fa',
            },
            boxShadow: {
                panel: '0 1px 2px rgba(0, 24, 54, 0.05), 0 1px 1px rgba(0, 24, 54, 0.03)',
                elevated: '0 8px 24px -6px rgba(0, 24, 54, 0.08), 0 2px 6px -2px rgba(0, 24, 54, 0.04)',
            },
        },
    },

    plugins: [forms],
};
