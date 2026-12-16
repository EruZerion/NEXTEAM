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
                sans: ['Plus Jakarta Sans', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50:  '#F5F8FF', 100: '#E8EEFF', 200: '#C9D8FF',
                    300: '#9CB8FF', 400: '#6690FB', 500: '#3B6FF0',
                    600: '#155EEF', 700: '#0F4BC7', 800: '#123E9E',
                    900: '#102B69', 950: '#0A1C46',
                },
                accent: {
                    300: '#7DD3FC', 400: '#38BDF8', 500: '#28A9F5', 600: '#0284C7',
                },
                grape: {
                    400: '#9B87F5', 500: '#7657E8', 600: '#6541D6',
                },
                ink: {
                    DEFAULT: '#172B4D', soft: '#4A5A75', muted: '#7A889E',
                },
                surface: { DEFAULT: '#FFFFFF', sunken: '#F5F8FF' },
            },
            borderRadius: { '4xl': '2rem', '5xl': '2.5rem' },
            boxShadow: {
                card: '0 1px 2px rgba(16,43,105,0.04), 0 4px 16px -4px rgba(16,43,105,0.08)',
                'card-hover': '0 2px 4px rgba(16,43,105,0.06), 0 12px 32px -8px rgba(16,43,105,0.16)',
                pop: '0 8px 40px -8px rgba(16,43,105,0.24)',
                glow: '0 0 0 1px rgba(21,94,239,0.08), 0 8px 32px -6px rgba(21,94,239,0.28)',
            },
            backgroundImage: {
                'brand-gradient': 'linear-gradient(135deg, #102B69 0%, #155EEF 55%, #7657E8 100%)',
                'brand-gradient-soft': 'linear-gradient(135deg, #F5F8FF 0%, #E8EEFF 60%, #F1ECFE 100%)',
                'hero-mesh': 'radial-gradient(1200px 500px at 10% -10%, rgba(40,169,245,0.16), transparent 60%), radial-gradient(900px 500px at 100% 0%, rgba(118,87,232,0.14), transparent 55%)',
            },
            transitionTimingFunction: { snap: 'cubic-bezier(0.2, 0, 0, 1)' },
            keyframes: {
                'fade-up': { '0%': { opacity: '0', transform: 'translateY(8px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
                'fade-in': { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
            },
            animation: {
                'fade-up': 'fade-up 0.4s cubic-bezier(0.2,0,0,1) backwards',
                'fade-in': 'fade-in 0.3s ease-out backwards',
            },
        },
    },

    plugins: [forms],
};
