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
                'teal': '#0284C7',
                'teal-subtle': '#E0F2FE',
                'teal-text': '#0369A1',
                'success': '#15803D',
                'success-subtle': '#DCFCE7',
                'warning': '#CA8A04',
                'warning-subtle': '#FEF9C3',
                'warning-text': '#854D0E',
                'danger': '#DC2626',
                'danger-subtle': '#FEE2E2',
                'danger-text': '#B91C1C',
                'neutral-text': '#4B5563',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
        },
    },

    plugins: [forms],
};
