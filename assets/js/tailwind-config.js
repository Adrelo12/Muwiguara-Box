/**
 * Design system tokens for Mugiwara Box.
 * Loaded via Tailwind Play CDN (see index.html <head>).
 *
 * Nota de rendimiento: el CDN de Tailwind compila en el navegador, ideal para
 * arrancar rápido sin toolchain. Para producción, se puede sustituir por un
 * build estático con Tailwind CLI reutilizando este mismo objeto de config
 * (mover a tailwind.config.js) sin tocar el HTML.
 */
tailwind.config = {
  theme: {
    extend: {
      colors: {
        ink: {
          DEFAULT: '#0B0B0C',
          soft: '#17171A',
          line: '#232320',
        },
        paper: {
          DEFAULT: '#F6F5F1',
          muted: '#EDEBE4',
        },
        brand: {
          50: '#FFF3ED',
          100: '#FFE3D4',
          200: '#FFC4A3',
          300: '#FF9D6B',
          400: '#FF7A3D',
          500: '#FF5A1F',
          600: '#E8440B',
          700: '#C13407',
          800: '#9A2A08',
          900: '#7A230C',
        },
        hyrox: {
          DEFAULT: '#CFFF04',
          dark: '#9FCB00',
        },
      },
      fontFamily: {
        display: ['Anton', 'sans-serif'],
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      letterSpacing: {
        tightest: '-0.03em',
        widish: '0.08em',
      },
      boxShadow: {
        brand: '0 8px 30px -8px rgba(255, 90, 31, 0.55)',
      },
      keyframes: {
        'bounce-slow': {
          '0%, 100%': { transform: 'translateY(0)' },
          '50%': { transform: 'translateY(6px)' },
        },
      },
      animation: {
        'bounce-slow': 'bounce-slow 2s ease-in-out infinite',
      },
    },
  },
};
