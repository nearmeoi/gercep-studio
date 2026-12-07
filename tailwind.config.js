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
                    50: '#E9F2FF',
                    100: '#CCE0FF',
                    200: '#85B8FF',
                    300: '#579DFF',
                    400: '#388BFF',
                    500: '#0C66E4',
                    600: '#0055CC',
                    700: '#09326C',
                },
                ink: '#172B4D',
                subtle: '#44546F',
                muted: '#626F86',
                faint: '#8590A2',
                canvas: '#F7F8F9',
                line: '#DFE1E6',
                'line-soft': '#EBECF0',
                success: '#22A06B',
                'success-soft': '#DCFFF1',
                warning: '#E2B203',
                'warning-soft': '#FFF7D6',
                danger: '#E34935',
                'danger-soft': '#FFEDEB',
                'info-soft': '#E9F2FF',
                purple: '#8270DB',
                'purple-soft': '#F3F0FF',
                teal: '#1D7F8C',
                'teal-soft': '#E6FCFF',
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
            },
            boxShadow: {
                card: '0 1px 2px rgba(9, 30, 66, 0.06), 0 0 0 1px rgba(9, 30, 66, 0.03)',
                pop: '0 12px 32px rgba(9, 30, 66, 0.16), 0 0 0 1px rgba(9, 30, 66, 0.05)',
                focus: '0 0 0 3px rgba(12, 102, 228, 0.18)',
            },
            borderRadius: {
                xl: '10px',
                '2xl': '14px',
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
