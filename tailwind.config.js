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
                // WeGo Design System official tokens (Pen.dev: 01 · Design System)
                wego: {
                    primary: '#5B2D8E',
                    'primary-deep': '#3E1F66',
                    'primary-tint': '#F4F0FA',
                    accent: '#3FAE49',
                    'accent-deep': '#2E7D32',
                    'accent-tint': '#E9F6EA',
                    warn: '#B45309',
                    'warn-tint': '#FEF3C7',
                    danger: '#B3261E',
                    'danger-tint': '#FDECEA',
                    bg: '#FFFFFF',
                    surface: '#F7F5FB',
                    line: '#E7E2F0',
                    text: '#241A38',
                    'text-soft': '#6E6584',
                    star: '#F59E0B',
                },
                // Concise semantic aliases matching the prototype spec
                primary: {
                    DEFAULT: '#5B2D8E',
                    deep: '#3E1F66',
                    tint: '#F4F0FA',
                },
                accent: {
                    DEFAULT: '#3FAE49',
                    deep: '#2E7D32',
                    tint: '#E9F6EA',
                },
                warn: {
                    DEFAULT: '#B45309',
                    tint: '#FEF3C7',
                },
                danger: {
                    DEFAULT: '#B3261E',
                    tint: '#FDECEA',
                },
                surface: '#F7F5FB',
                line: '#E7E2F0',
                ink: {
                    DEFAULT: '#241A38',
                    soft: '#6E6584',
                },
            },

            fontFamily: {
                display: ['Nunito', ...defaultTheme.fontFamily.sans],
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                body: ['Inter', ...defaultTheme.fontFamily.sans],
            },

            fontSize: {
                'wego-display': ['1.5rem', { lineHeight: '1.25', fontWeight: '800' }], // 24px Nunito 800
                'wego-title': ['1.125rem', { lineHeight: '1.3', fontWeight: '800' }], // 18px Nunito 800
                'wego-button': ['0.9375rem', { lineHeight: '1.2', fontWeight: '600' }], // 15px Inter 600
                'wego-body': ['0.875rem', { lineHeight: '1.45', fontWeight: '400' }], // 14px Inter 400
                'wego-support': ['0.75rem', { lineHeight: '1.4', fontWeight: '400' }], // 12px Inter 400
                'wego-label': ['0.75rem', { lineHeight: '1.3', fontWeight: '600' }], // 12px Inter 600
            },

            borderRadius: {
                'wego-input': '12px',
                'wego-btn': '14px',
                'wego-card': '16px',
                'wego-showcase': '20px',
                'wego-dock': '30px',
            },

            boxShadow: {
                'wego-dock': '0 4px 16px rgba(36, 26, 56, 0.08)',
                'wego-card': '0 2px 8px rgba(36, 26, 56, 0.04)',
                'wego-hero': '0 10px 24px rgba(62, 31, 102, 0.22)',
            },

            spacing: {
                'safe-bottom': 'env(safe-area-inset-bottom, 0px)',
            },
        },
    },

    plugins: [forms],
};
