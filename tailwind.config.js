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
            colors: {
                'bg-page': '#F9FAFB',
                'surface': '#FFFFFF',
                'surface-subtle': '#F3F4F6',
                'border': '#E5E7EB',
                'border-strong': '#D1D5DB',
                'text-primary': '#111827',
                'text-secondary': '#6B7280',
                'text-muted': '#9CA3AF',
                'primary': '#2563EB',
                'primary-hover': '#1D4ED8',
                'primary-subtle': '#EFF6FF',
                'on-primary': '#FFFFFF',
                'teal': '#0284C7',
                'teal-subtle': '#E0F2FE',
                'teal-text': '#0369A1',
                'success': '#15803D',
                'success-subtle': '#DCFCE7',
                'on-success': '#FFFFFF',
                'warning': '#CA8A04',
                'warning-subtle': '#FEF9C3',
                'warning-text': '#854D0E',
                'danger': '#DC2626',
                'danger-subtle': '#FEE2E2',
                'danger-text': '#B91C1C',
                'on-danger': '#FFFFFF',
                'neutral-text': '#4B5563',
            },
            borderRadius: {
                'chip': '4px',
                'control': '6px',
                'card': '8px',
                'pill': '9999px',
            },
            spacing: {
                'xs': '4px',
                'sm': '8px',
                'md': '16px',
                'lg': '24px',
                'xl': '32px',
                '2xl': '48px',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
                'title': ['"Inter"', 'sans-serif'],
                'section': ['"Inter"', 'sans-serif'],
                'body': ['"Inter"', 'sans-serif'],
                'metadata': ['"Inter"', 'sans-serif'],
                'task': ['"JetBrains Mono"', 'sans-serif'],
            },
            fontSize: {
                'page-title': ['24px', { lineHeight: '32px', letterSpacing: '-0.02em', fontWeight: '600' }],
                'section': ['16px', { lineHeight: '24px', letterSpacing: '-0.01em', fontWeight: '600' }],
                'body': ['14px', { lineHeight: '20px', letterSpacing: '0em', fontWeight: '400' }],
                'body-medium': ['14px', { lineHeight: '20px', letterSpacing: '0em', fontWeight: '500' }],
                'metadata': ['12px', { lineHeight: '16px', letterSpacing: '0.04em', fontWeight: '500' }],
                'task-key': ['12px', { lineHeight: '16px', letterSpacing: '0em', fontWeight: '500' }],
            },
            transitionDuration: {
                'state-change': '120ms',
                'surface-enter': '200ms',
            },
            transitionDelay: {
                'state-change': '0ms',
                'surface-enter': '0ms',
            },
            transitionTimingFunction: {
                'state-change': 'ease-out',
                'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
            },
        },
    },

    plugins: [forms],
};
