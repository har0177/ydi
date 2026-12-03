/**
 * Tailwind build for the public site (ydi.edu.pk).
 * Output: public_html/content/css/site.css (npm run build:css). Rebuild after changing classes in a template.
 * The admin pages still load Tailwind from the CDN (inc/tailwind-config.php) and are not scanned here.
 */

// Colours that contact.php and quiz.php build into class names at run time
const dynamicColors = ['primary', 'green', 'blue', 'purple', 'pink', 'amber'];
const dynamicClasses = dynamicColors.flatMap((c) => [
    `bg-${c}-50`, `bg-${c}-100`, `dark:bg-${c}-900/30`,
    `text-${c}-500`, `text-${c}-600`,
    `from-${c}-500`, `to-${c}-600`,
    `hover:bg-${c}-50`, `hover:text-${c}-600`, `dark:hover:bg-${c}-900/20`,
]);

/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './public_html/*.php',
        './public_html/inc/*.php',
    ],
    safelist: dynamicClasses,
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: {
                    50: '#f5f3ff', 100: '#ede9fe', 200: '#ddd6fe', 300: '#c4b5fd',
                    400: '#a78bfa', 500: '#7c3aed', 600: '#6d28d9', 700: '#5b21b6',
                    800: '#4c1d95', 900: '#3b0764',
                },
                secondary: {
                    50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd',
                    400: '#60a5fa', 500: '#3b82f6', 600: '#1e40af', 700: '#1e3a8a',
                    800: '#1e3a8a', 900: '#172554',
                },
            },
            fontFamily: {
                sans: ['Inter', 'system-ui', 'sans-serif'],
                display: ['Poppins', 'system-ui', 'sans-serif'],
            },
        },
    },
};
