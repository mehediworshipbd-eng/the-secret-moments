/** Storefront theme: true black, flat logo gold, white. Square-cut corners like the gift box. */
module.exports = {
  content: ['./resources/views/layouts/store.blade.php', './resources/views/store/**/*.blade.php', './resources/views/components/*.blade.php', './resources/js/store.js'],
  safelist: ['pb-petal', 'pb-care', 'pb-lace', 'pb-gem', 'pb-paw'], // chosen in config/page_banners.php
  theme: {
    extend: {
      colors: {
        ink: '#000000', gold: '#C6A15B', goldd: '#7D5C22', goldl: '#E6CD98',
        cream: '#F8F6F3', sand: '#F5F3EF', line: '#E3DED6', txt: '#191512', mute: '#6A625A', tile: '#F5F3EF',
        wine: '#7A1F30', leaf: '#2F6B3A'
      },
      fontFamily: {
        display: ['Marcellus', 'Taka', 'Georgia', 'serif'],
        sans: ['Jost', 'Taka', 'system-ui', 'sans-serif'],
      },
      borderRadius: { DEFAULT: '2px', md: '2px', lg: '2px', xl: '2px', '2xl': '2px' },
      boxShadow: { lift: '0 24px 60px rgba(0,0,0,.18)' },
    },
  },
  plugins: [],
};
