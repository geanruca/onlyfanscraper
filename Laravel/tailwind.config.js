/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
        "./app/Filament/**/*.php",
        "./app/Modules/**/*.php",
    ],
    darkMode: 'class', // Enable dark mode
    theme: {
        extend: {
            colors: {
                // OnlyFans API Color Palette (extracted from website)
                'of-primary': {
                    50: '#f8fafc',   // rgb(248, 250, 252) - Most used background
                    100: '#e1e4e8',  // rgb(225, 228, 232)
                    200: '#abafba',  // rgb(171, 175, 186)
                    300: '#6a737d',  // rgb(106, 115, 125)
                    400: '#737373',  // rgb(115, 115, 115)
                    500: '#b392f0',  // rgb(179, 146, 240) - Purple accent
                    600: '#42a1ff',  // rgb(66, 161, 255) - Blue accent
                    700: '#22c55e',  // rgb(34, 197, 94) - Green accent
                    800: '#f97583',  // rgb(249, 117, 131) - Pink accent
                    900: '#0d0e12',  // rgb(13, 14, 18) - Dark background
                    950: '#1c1d22',  // rgb(28, 29, 34) - Darker background
                },
                'of-dark': {
                    50: '#f8fafc',   // Light text on dark
                    100: '#e1e4e8',  // Light borders
                    200: '#abafba',  // Medium text
                    300: '#6a737d',  // Secondary text
                    400: '#737373',  // Muted text
                    500: '#1c1d22',  // Dark surface
                    600: '#18181b',  // Darker surface
                    700: '#0d0e12',  // Darkest surface
                    800: '#030712',  // Almost black
                    900: '#000000',  // Pure black
                },
                'of-accent': {
                    purple: '#b392f0',  // rgb(179, 146, 240)
                    blue: '#42a1ff',    // rgb(66, 161, 255)
                    green: '#22c55e',   // rgb(34, 197, 94)
                    pink: '#f97583',    // rgb(249, 117, 131)
                    lightblue: '#9ecbff', // rgb(158, 203, 255)
                    teal: '#2eb88a',    // rgb(46, 184, 138)
                }
            },
            backgroundColor: {
                'of-bg': '#f8fafc',     // Primary background
                'of-bg-dark': '#0d0e12', // Dark background
                'of-surface': '#ffffff', // Surface color
                'of-surface-dark': '#1c1d22', // Dark surface
            },
            textColor: {
                'of-text': '#0d0e12',   // Primary text
                'of-text-light': '#6a737d', // Secondary text
                'of-text-dark': '#f8fafc', // Light text on dark
            },
            borderColor: {
                'of-border': '#e1e4e8', // Primary border
                'of-border-dark': '#1c1d22', // Dark border
            }
        },
    },
    plugins: [
        require('@tailwindcss/forms'),
    ],
}
