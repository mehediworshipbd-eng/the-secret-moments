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
        'Maroon' => ['hex' => '#6D1023', 'words' => ['maroon', 'burgundy', 'wine', 'plum', 'mulberry', 'sangria', 'berry']],
        'Pink' => ['hex' => '#F2A0B9', 'words' => ['pink', 'rose', 'magenta', 'fuchsia', 'peach', 'coral']],
        'Purple' => ['hex' => '#9A7CC4', 'words' => ['purple', 'lilac', 'lavender', 'violet', 'mauve']],
        'Blue' => ['hex' => '#2F5FA8', 'words' => ['blue', 'navy', 'sky', 'indigo']],
        'Green' => ['hex' => '#2E7D4F', 'words' => ['green', 'teal', 'olive', 'mint', 'emerald', 'turquoise', 'aqua', 'thyme']],
        'Yellow' => ['hex' => '#F2C744', 'words' => ['yellow', 'mustard', 'lemon']],
        'Orange' => ['hex' => '#E8792B', 'words' => ['orange', 'rust', 'apricot']],
        'Brown' => ['hex' => '#6F4A2F', 'words' => ['brown', 'chocolate', 'coffee', 'mocha', 'cocoa', 'taupe']],
        'Nude' => ['hex' => '#E3BFA0', 'words' => ['nude', 'nude-colour', 'beige', 'skin', 'tan', 'latte', 'champagne']],
        'Grey' => ['hex' => '#9A9A9A', 'words' => ['grey', 'gray', 'charcoal', 'silver']],
        'Gold' => ['hex' => '#C6A15B', 'words' => ['gold', 'golden']],
    ],
    // exact shade of the colour circles on the product page; other names use their colour's shade above
    'shades' => [
        'ivory' => '#F6F0E2', 'peach' => '#F7C6A8', 'taupe' => '#9C8576', 'mauve' => '#B58A9B', 'metallic blue' => '#5B7391', 'mocha' => '#8A6550',
        'apricot' => '#F2B48A', 'cocoa' => '#5B3A2B', 'latte' => '#CDB094', 'burgundy' => '#6B1426', 'navy blue' => '#1F2A4D', 'sky blue' => '#A9CBE8',
        'baby pink' => '#F7CEDA', 'powder blue' => '#B9D3E6', 'mint' => '#B9DCCB', 'coffee' => '#7A5A46', 'space blue' => '#33435E', 'berry' => '#7C2745',
        'dark brown' => '#4A3024', 'midnight black' => '#15151A', 'champagne' => '#EAD9BD', 'thyme' => '#8C9A83', 'lilac' => '#C9B8E0', 'olive' => '#6F7046',
        'beige' => '#E3CDB2', 'blue' => '#3E5F96', 'brown' => '#7B5039',
    ],
    // main categories where a colour word in the product NAME is really its colour ("Black Seed Oil" is not black)
    'color_from_name' => ['inner-garments'],
];
