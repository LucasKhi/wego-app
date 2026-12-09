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
                // WeGo Design System official tokens + Neurodivergent Pastel Evolution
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
                    canvas: '#F8F6FC',
                    surface: '#F7F5FB',
                    line: '#E7E2F0',
                    text: '#241A38',
                    'text-soft': '#5A5170',
                    star: '#F59E0B',
                    'sky-ink': '#1E5B94',
                },
                // Concise semantic aliases matching the WeGo Design System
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
                canvas: '#F8F6FC',
                surface: '#F7F5FB',
                line: '#E7E2F0',
                ink: {
                    DEFAULT: '#241A38',
                    soft: '#5A5170',
                },
                // Neurodivergent-friendly calm pastel accents (WCAG 2.2 AA paired with ink / deep tones)
                pastel: {
                    lavender: '#EFE8FA',
                    sage: '#E6F5E8',
                    sky: '#E8F2FC',
                    butter: '#FDF4D7',
                    rose: '#FCE8E6',
                },
                'sky-ink': '#1E5B94',
            },

            fontFamily: {
                display: ['Nunito', ...defaultTheme.fontFamily.sans],
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                body: ['Inter', ...defaultTheme.fontFamily.sans],
            },

            fontSize: {
                'wego-display': [
                    'clamp(1.375rem, 1.15rem + 1.1vw, 1.875rem)',
                    { lineHeight: '1.22', fontWeight: '800' },
                ],
                'wego-title': [
                    'clamp(1.0625rem, 0.98rem + 0.45vw, 1.25rem)',
                    { lineHeight: '1.3', fontWeight: '800' },
                ],
                'wego-button': ['0.9375rem', { lineHeight: '1.2', fontWeight: '600' }],
                'wego-body': ['0.9375rem', { lineHeight: '1.5', fontWeight: '400' }],
                'wego-support': ['0.8125rem', { lineHeight: '1.45', fontWeight: '400' }],
                'wego-label': ['0.8125rem', { lineHeight: '1.35', fontWeight: '600' }],
            },

            borderRadius: {
                'wego-input': '12px',
                'wego-btn': '12px',
                'wego-card': '12px',
                'wego-showcase': '14px',
                'wego-dock': '16px',
            },

            boxShadow: {
                'wego-dock':
                    '0 10px 30px -6px rgba(36, 26, 56, 0.14), 0 2px 8px rgba(91, 45, 142, 0.08)',
                'wego-glass':
                    '0 10px 30px -8px rgba(36, 26, 56, 0.10), 0 2px 8px -2px rgba(91, 45, 142, 0.06)',
                'wego-card': '0 2px 10px rgba(36, 26, 56, 0.045)',
                'wego-hero': '0 12px 28px rgba(62, 31, 102, 0.20)',
            },

            spacing: {
                'safe-top': 'env(safe-area-inset-top, 0px)',
                'safe-bottom': 'env(safe-area-inset-bottom, 0px)',
                'safe-left': 'env(safe-area-inset-left, 0px)',
                'safe-right': 'env(safe-area-inset-right, 0px)',
            },

            minHeight: {
                'screen-dvh': '100dvh',
            },
        },
    },

    plugins: [forms],
};
