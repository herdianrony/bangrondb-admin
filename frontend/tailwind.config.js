/** @type {import('tailwindcss').Config} */
import daisyui from 'daisyui'

export default {
  content: [
    "./index.html",
    "./src/**/*.{vue,js,ts}",
    "../backend/public/index.php",
    "../backend/src/**/*.php"
  ],
  theme: {
    extend: {
      fontFamily: { sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'] },
      colors: {
        bangron: {
          500: '#6c8cff',
          600: '#5b74ff',
        }
      }
    },
  },
  plugins: [daisyui],
  daisyui: {
    darkTheme: 'bangron',
    themes: [
      {
        bangron: {
          "primary": "#6366f1",
          "primary-content": "#ffffff",
          "secondary": "#a855f7",
          "secondary-content": "#ffffff",
          "accent": "#22d3ee",
          "accent-content": "#0f1117",
          "neutral": "#1c1f2e",
          "neutral-content": "#e2e8f0",
          "base-100": "#0f1117",
          "base-200": "#161922",
          "base-300": "#242836",
          "base-content": "#e2e8f0",
          "info": "#38bdf8",
          "info-content": "#0f1117",
          "success": "#34d399",
          "success-content": "#06251c",
          "warning": "#fbbf24",
          "warning-content": "#2a1a00",
          "error": "#f87171",
          "error-content": "#2a0b0b",
          "--rounded-btn": "0.75rem",
          "--rounded-box": "1rem",
          "--rounded-badge": "1rem",
        },
      },
      'light',
    ],
  },
}
