/** Storefront theme: black + logo gold + cream (same as the approved preview design). */
module.exports = {
  content: ['./resources/views/layouts/store.blade.php', './resources/views/store/**/*.blade.php', './resources/views/components/*.blade.php', './resources/js/store.js'],
  theme: {
    extend: {
      colors: {
        ink: '#16110C', gold: '#C9A24A', goldd: '#8A6420', goldl: '#E9C979',
        cream: '#FBF6EC', sand: '#F7F0E3', line: '#E9DCC2', txt: '#2A1A0E', mute: '#6B5640', tile: '#F1E6D0'
      },
      fontFamily: {
        serif: ['Jost', 'system-ui', 'sans-serif'],
        display: ['"Playfair Display"', 'Georgia', 'serif'],
        sans: ['Jost', 'system-ui', 'sans-serif'],
      },
      boxShadow: { soft: '0 14px 30px rgba(120,90,40,.10)', lift: '0 18px 40px rgba(90,60,20,.20)' },
    },
  },
  plugins: [],
};
