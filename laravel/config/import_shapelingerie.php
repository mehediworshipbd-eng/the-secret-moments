<?php

/*
| shapelingerie.com products (tsm:fetch-shape): product address => [our category, our short line].
| A product that is not listed goes to Inner Garments without a short line.
| 'adult' ones are imported with a discreet name on the parcel and SMS.
*/

$bra = 'Inner Garments > Bras > ';
$panty = 'Inner Garments > Panties > ';
$night = 'Inner Garments > Nightwear > ';
$shape = 'Inner Garments > Shape > ';

return [
    'adult' => ['leather-handcuffs', 'noir-wrist-ankle-cuff-set'],
    'products' => [
        // bras
        'the-no-slip-strapless-bra' => [$bra.'Strapless / Convertible', 'Padded strapless bra with a silicone grip line that keeps it in place.'],
        'sculpting-minimizer-bra' => [$bra.'Full Cover', 'Wireless full cover bra with side panels for a smoother, smaller look.'],
        'softline-bra' => [$bra.'Wireless', 'Soft wireless bra with a scalloped lace neckline and light padding.'],
        't-shirt-push-up-bra' => [$bra.'Push Up', 'Smooth padded push up bra that stays hidden under a T-shirt.'],
        'power-sculpt-sports-bra' => [$bra.'Wireless', 'High support sports bra with a criss-cross back, for running and gym.'],
        'easy-fit-sports-bra' => [$bra.'Wireless', 'Light cotton sports bra for walking, yoga and everyday wear.'],
        'plunge-bra' => [$bra.'Wireless', 'Seamless deep V bra, lightly padded and wireless.'],
        'signature-seamless-bra' => [$bra.'Wireless', 'Seamless wireless bra with soft padded cups for daily wear.'],
        'longwear-bra' => [$bra.'Full Cover', 'Wireless full cover bra with a firm band, up to size 5XL.'],
        'seamless-t-shirt-bra' => [$bra.'T-Shirt', 'Seamless moulded cups for a smooth, rounded shape under any top.'],
        'bare-skin-strapless-bra' => [$bra.'Strapless / Convertible', 'Wireless strapless bra with grip lining and removable straps.'],
        'sure-cover-bra' => [$bra.'Full Cover', 'Wireless bra with a wide underband that lifts without a wire.'],
        'glowcut-seamless-bra' => [$bra.'Wireless', 'Stretchy seamless bra with a sheer mesh neckline, up to size 5XL.'],
        'vlite-seamless-bra' => [$bra.'Wireless', 'Light, breathable seamless bra for soft everyday support.'],
        'seamless-un-lined-bra' => [$bra.'Wireless', 'Unpadded seamless bra for a natural shape.'],
        'mesh-minimizer-bra' => [$bra.'Full Cover', 'High cut wireless minimizer bra with breathable mesh.'],
        'seamless-air-bra' => [$bra.'Wireless', 'Very light wireless bra with bonded edges and no stitching.'],
        'comfort-curve-bra' => [$bra.'Push Up', 'Wired full cover push up bra for a fuller bust, sizes 38 to 44.'],
        'plus-size-sculpting-bra' => [$bra.'Full Cover', 'Wireless bra with deep cups and a wide 4-hook band, for DD and up.'],
        'seamless-contour-bra' => [$bra.'Full Cover', 'Wireless contour bra with wide straps and a 4-hook band.'],
        'the-ember-bralette' => [$bra.'Lace', 'Longline bralette in soft floral lace, lightly padded and wireless.'],
        'mesh-bralette' => [$bra.'Lace', 'Soft padded mesh bralette in one easy size.'],

        // bra and panty sets
        'the-daisy-lace-set' => [$bra.'Lace', 'Wireless floral lace bra with a matching brief.'],
        'the-blair-set' => [$bra.'Wireless', 'Lightly padded wireless bra with a matching seamless panty.'],
        'the-olsen' => [$bra.'Push Up', 'Wireless push up bra in fine floral lace with a matching panty.'],
        'scarlet-bra-panty-set' => [$bra.'Push Up', 'Padded push up bra and panty set in black lace over a bold colour.'],
        'flora-bra-set' => [$bra.'Lace', 'Bra set with delicate floral embroidery.'],

        // panties
        'lace-muse-brief' => [$panty.'Lace', 'Stretchy everyday brief with a smooth fit.'],
        'softline-brief' => [$panty.'Brief / Hipster', 'Soft full cover brief for everyday wear.'],
        'lace-cotton-bottoms' => [$panty.'Lace', 'High rise cotton panty with floral lace sides.'],
        'cotton-panties-1' => [$panty.'Brief / Hipster', 'Plain cotton brief with full coverage.'],
        'seamless-boyshorts' => [$panty.'Boy Shorts', 'Seamless boyshorts that stop chafing under dresses and kameez.'],
        'seamless-bottoms' => [$panty.'Seamless', 'Laser-cut seamless panty with a cotton gusset.'],

        // nightwear
        'the-soiree-camisole' => [$night.'Camis / Tanks / Tops', 'Padded wireless camisole trimmed with eyelash lace.'],
        'the-olsen-camisole' => [$night.'Camis / Tanks / Tops', 'Padded wireless camisole with a scalloped lace edge.'],
        'roselle-nightdress' => [$night.'Short Nightdress', 'Stretch lace and sheer mesh nightdress with floral embroidery.'],
        'mini-lace-night-dress' => [$night.'Short Nightdress', 'Short lace and mesh nightdress with a deep V neckline.'],
        'fleur-lace-nightdress' => [$night.'Short Nightdress', 'Sheer lace nightdress with embroidered adjustable straps.'],
        'classic-satin-slip-dress' => [$night.'Short Nightdress', 'Light, fluid slip dress in smooth satin.'],
        'lace-dream-night-dress-designed-for-curvy-figures' => [$night.'Short Nightdress', 'Soft lace nightdress with a matching panty, for bust 38 to 48.'],
        'sheer-lace-night-dress' => [$night.'Short Nightdress', 'Lace and mesh nightdress with a matching thong.'],
        'lace-night-dress' => [$night.'Short Nightdress', 'Deep V lace nightdress with a matching panty.'],
        'corset-night-dress-long' => [$night.'Long Nightdress', 'Long lace nightdress with a corset style top and matching panty.'],
        'flareup' => [$night.'Long Nightdress', 'Long, flowing night gown in lace and mesh.'],
        'bridal-lingerie-set-slip-dress-robe-camisole-shorts' => [$night.'Nightwear Sets', 'Four piece bridal set: slip dress, sheer robe, camisole and shorts.'],
        'sheer-lace-robe' => [$night.'Wraps / Gowns', 'Sheer lace robe with feather cuffs and a satin tie.'],
        'seamless-workout-leggings' => [$night.'Leggings', 'High waist seamless leggings for gym, yoga and every day.'],
        'mesh-body-suit' => [$night.'Lace', 'Stretch mesh bodysuit with garter straps and chain details.'],
        'corset-bodysuit-1' => [$night.'Lace', 'Lace bodysuit with lace-up sides and garter straps.'],
        'floral-lace-stockings' => [$night.'Lace', 'Sheer thigh-high stockings with a lace top.'],
        'lace-play-eye-mask' => [$night.'Lace', 'Soft lace eye mask, one size.'],

        // shapewear
        'corset-divine-fit' => [$shape.'Corset', 'Waist-defining mesh corset dress with ruffle sleeves.'],
        'backless-sculpt-bodyshaper' => [$shape.'Tummy Tucker', 'Open back bodyshaper with lace-trimmed cups.'],
        'full-sculpt-bodyshaper' => [$shape.'Tummy Tucker', 'Firm full body shaper, from bust to thigh.'],
        'tummy-tucking-bodyshaper' => [$shape.'Tummy Tucker', 'Firm tummy and waist shaper that does not roll.'],

        // accessories
        'pasties' => ['Inner Garments > Bras', 'Reusable adhesive covers for backless and strapless outfits.'],
        'clear-bra-straps' => ['Inner Garments > Bras', 'Transparent replacement bra straps.'],
        'bra-extenders' => ['Inner Garments > Bras', '3-hook extender that makes a bra band wider.'],
        'leather-handcuffs' => ['Health Care > Personal Toy', 'Adjustable leather cuffs with a soft lining.'],
        'noir-wrist-ankle-cuff-set' => ['Health Care > Personal Toy', 'Padded wrist and ankle cuff set with soft lining.'],
    ],
];
