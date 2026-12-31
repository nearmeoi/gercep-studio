/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './app/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                navy: {
                    950: '#07162C',
                    900: '#0B1B3A',
                    850: '#102445',
                    800: '#152C52',
                    700: '#1D3A66',
                },
                brand: {
                    50: 'rgb(var(--brand-50) / <alpha-value>)',
                    100: 'rgb(var(--brand-100) / <alpha-value>)',
                    200: 'rgb(var(--brand-200) / <alpha-value>)',
                    300: 'rgb(var(--brand-300) / <alpha-value>)',
                    400: 'rgb(var(--brand-400) / <alpha-value>)',
                    500: 'rgb(var(--brand-500) / <alpha-value>)',
                    600: 'rgb(var(--brand-600) / <alpha-value>)',
                    700: 'rgb(var(--brand-700) / <alpha-value>)',
                },
                ink: 'rgb(var(--ink) / <alpha-value>)',
                subtle: 'rgb(var(--subtle) / <alpha-value>)',
                muted: 'rgb(var(--muted) / <alpha-value>)',
                faint: 'rgb(var(--faint) / <alpha-value>)',
                canvas: 'rgb(var(--canvas) / <alpha-value>)',
                surface: 'rgb(var(--surface) / <alpha-value>)',
                'surface-muted': 'rgb(var(--surface-muted) / <alpha-value>)',
                'surface-hover': 'rgb(var(--surface-hover) / <alpha-value>)',
                line: 'rgb(var(--line) / <alpha-value>)',
                'line-soft': 'rgb(var(--line-soft) / <alpha-value>)',
                'line-strong': 'rgb(var(--line-strong) / <alpha-value>)',
                success: '#22A06B',
                'success-soft': 'rgb(var(--success-soft) / <alpha-value>)',
                warning: '#E2B203',
                'warning-soft': 'rgb(var(--warning-soft) / <alpha-value>)',
                danger: '#E34935',
                'danger-soft': 'rgb(var(--danger-soft) / <alpha-value>)',
                'info-soft': 'rgb(var(--info-soft) / <alpha-value>)',
                purple: '#8270DB',
                'purple-soft': 'rgb(var(--purple-soft) / <alpha-value>)',
                teal: '#1D7F8C',
                'teal-soft': 'rgb(var(--teal-soft) / <alpha-value>)',
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
            },
            boxShadow: {
                card: 'var(--card-shadow)',
                pop: 'var(--pop-shadow)',
                focus: '0 0 0 3px var(--focus-ring)',
            },
            borderRadius: {
                xl: '12px',
                '2xl': '18px',
            },
            transitionTimingFunction: {
                spring: 'cubic-bezier(.3, 1.4, .5, 1)',
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(6px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'toast-in': {
                    '0%': { opacity: '0', transform: 'translateY(-8px) scale(0.98)' },
                    '100%': { opacity: '1', transform: 'translateY(0) scale(1)' },
                },
            },
            animation: {
                'fade-up': 'fade-up 180ms ease-out both',
                'toast-in': 'toast-in 160ms ease-out both',
            },
        },
    },
    plugins: [],
};
