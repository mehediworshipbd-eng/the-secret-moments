<?php

/*
| Colours of the shop page filter. Left: name customers see. "words": any of these in an option
| (e.g. "Navy / 34B"), in "Colour: Navy", or in an Inner Garments product name puts it under that colour.
*/
return [
    'colors' => [
        'Black' => ['hex' => '#111111', 'words' => ['black', 'noir', 'jet']],
        'White' => ['hex' => '#FFFFFF', 'words' => ['white', 'ivory', 'off-white', 'cream']],
        'Red' => ['hex' => '#C1121F', 'words' => ['red', 'scarlet', 'crimson']],
        'Maroon' => ['hex' => '#6D1023', 'words' => ['maroon', 'burgundy', 'wine', 'plum', 'mulberry', 'sangria']],
        'Pink' => ['hex' => '#F2A0B9', 'words' => ['pink', 'rose', 'magenta', 'fuchsia', 'peach', 'coral']],
        'Purple' => ['hex' => '#9A7CC4', 'words' => ['purple', 'lilac', 'lavender', 'violet', 'mauve']],
        'Blue' => ['hex' => '#2F5FA8', 'words' => ['blue', 'navy', 'sky', 'indigo']],
        'Green' => ['hex' => '#2E7D4F', 'words' => ['green', 'teal', 'olive', 'mint', 'emerald', 'turquoise', 'aqua']],
        'Yellow' => ['hex' => '#F2C744', 'words' => ['yellow', 'mustard', 'lemon']],
        'Orange' => ['hex' => '#E8792B', 'words' => ['orange', 'rust']],
        'Brown' => ['hex' => '#6F4A2F', 'words' => ['brown', 'chocolate', 'coffee', 'mocha']],
        'Nude' => ['hex' => '#E3BFA0', 'words' => ['nude', 'nude-colour', 'beige', 'skin', 'tan']],
        'Grey' => ['hex' => '#9A9A9A', 'words' => ['grey', 'gray', 'charcoal', 'silver']],
        'Gold' => ['hex' => '#C6A15B', 'words' => ['gold', 'golden']],
    ],
    // main categories where a colour word in the product NAME is really its colour ("Black Seed Oil" is not black)
    'color_from_name' => ['inner-garments'],
];
