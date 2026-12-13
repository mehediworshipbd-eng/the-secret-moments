/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./*.html', './assets/js/*.js', './tools/*.py'],
  theme: {
    extend: {
      colors: {
        ink: '#16110C', gold: '#C9A24A', goldd: '#8A6420', goldl: '#E9C979',
        cream: '#FBF6EC', sand: '#F7F0E3', line: '#E9DCC2', txt: '#2A1A0E', mute: '#6B5640', tile: '#F1E6D0'
      },
      fontFamily: {
        serif: ['Jost', '"Hind Siliguri"', 'system-ui', 'sans-serif'],
        display: ['"Playfair Display"', 'Georgia', 'serif'],
        sans: ['Jost', '"Hind Siliguri"', 'system-ui', 'sans-serif'],
      },
      boxShadow: { soft: '0 14px 30px rgba(120,90,40,.10)', lift: '0 18px 40px rgba(90,60,20,.20)' },
    },
  },
  plugins: [],
};
