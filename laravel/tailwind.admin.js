module.exports = {
  content: ['./resources/views/layouts/admin.blade.php', './resources/views/admin/**/*.blade.php', './resources/views/components/*.blade.php', './resources/js/admin.js', './resources/js/home-editor.js', './app/Http/Controllers/Admin/*.php'],
  theme: {
    extend: {
      colors: { ink: '#16110C', gold: '#C9A24A', goldd: '#8A6420', goldl: '#E9C979', cream: '#FBF6EC', sand: '#F7F0E3', line: '#E9DCC2', txt: '#2A1A0E', mute: '#6B5640' },
      fontFamily: { sans: ['Jost', 'system-ui', 'sans-serif'], display: ['"Playfair Display"', 'Georgia', 'serif'] },
    },
  },
  plugins: [],
};
