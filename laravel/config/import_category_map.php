<?php

/*
| Bulk product import: which of OUR categories a supplier's category goes into.
| Key   = the other site's category name (any level, case and "&"/"and" ignored).
| Value = our category path "Main > Group > Sub" (as in Dashboard > Categories).
| A name that is not listed here is matched to our category with the same name
| inside the import's main category; if none, it goes to its parent's match.
| Written for lacefitawala.com > Colour Cosmetics. Edit freely.
*/

return [
    // top level
    'Colour Cosmetics' => 'Cosmetic',
    'Makeup' => 'Cosmetic > Eye Makeup',
    'Lip Makeup' => 'Cosmetic > Lips',
    'Makeup Accessories' => 'Cosmetic > Brushes',
    'Skin care' => 'Cosmetic > Skin Care',

    // face
    'Concealer & Corrector' => 'Cosmetic > Face Makeup > Concealers',
    'Face Primer' => 'Cosmetic > Face Makeup > Primer',

    // eyes
    'Eye Brows' => 'Cosmetic > Eye Makeup > Eyebrows',
    'Eye Liner' => 'Cosmetic > Eye Makeup > Eyeliner',
    'Eye Primer' => 'Cosmetic > Eye Makeup > Concealers & Primer',
    'Under Eye Concealer' => 'Cosmetic > Eye Makeup > Concealers & Primer',

    // lips
    'Lip Gloss' => 'Cosmetic > Lips > Lip Gloss & Lip Lacquer',
    'Liquid Lipstick' => 'Cosmetic > Lips > Lipstick',

    // hair
    'Hair Styling Gel & Spray' => 'Cosmetic > Hair Care > Hair Spray',
    'Shampoo & Conditioner' => 'Cosmetic > Bath & Body > Shampoo & Conditioner',

    // accessories
    'Makeup brush' => 'Cosmetic > Brushes',
    'Makeup Remover' => 'Cosmetic > Skin Care',
    'Nails' => 'Cosmetic',
    'Tools Accessories' => 'Cosmetic > Brushes',

    // skin, bath & body
    'Day & Night Cream' => 'Cosmetic > Skin Care > Day Cream',
    'Moisturizing Cream' => 'Cosmetic > Skin Care > Day Cream',
    'Face Wash' => 'Cosmetic > Bath & Body > Face Wash',
    'HandWash' => 'Cosmetic > Bath & Body',
    'Shower Gel & Soap' => 'Cosmetic > Bath & Body > Shower Gel',
    'Shower Gel & Cream' => 'Cosmetic > Bath & Body > Shower Gel',
    'Body & Fitness' => 'Cosmetic > Skin Care',

    // lacefitawala.com > Outfits > Women > Inner Garments
    'T-shirt Bras' => 'Inner Garments > Bras > T-Shirt',
    'Full Coverage' => 'Inner Garments > Bras > Full Cover',
    'Push-Up' => 'Inner Garments > Bras > Push Up',

    // nightgallerybd.com (whole shop, imported with --root=health-care --skip-unmatched)
    'Condoms' => 'Health Care > Condom / Contraceptive',
    'Condom Brands' => 'Health Care > Condom / Contraceptive',
    'Magic Condom' => 'Health Care > Condom / Contraceptive',
    'Female Condoms' => 'Health Care > Condom / Contraceptive',
    'Lube Gel' => 'Health Care > Personal Lubricant',
    'Lubricant Gel' => 'Health Care > Personal Lubricant',
    'Sexual Wellness' => 'Health Care > Secret Care',
    'Viga Spray' => 'Health Care > Secret Care',
    'Female Supplements' => 'Health Care > Secret Care',
    'Massage Cream & Oil' => 'Health Care > Secret Care',
    'Vibration Ring' => 'Health Care > Personal Toy',
    'Sex Toy' => 'Health Care > Personal Toy',
    'Pregnancy Test Kit' => 'Health Care > Pregnancy Strip',
    'Female Care' => 'Health Care > Female Hygiene Care',
    'Health Products' => 'Health Care > General',
    'Combo Pack' => 'Health Care', // mixed bundles (condom + lube + spray)
];
