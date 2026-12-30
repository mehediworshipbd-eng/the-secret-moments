<?php

/*
 * Colours of the slim banner under the header. Looked up by category slug, then its parent, then the main category.
 * [left colour, right colour, text colour, pattern]. The product picture is public/assets/img/banners/{slug}.webp
 * (and -sm.webp for phones); a category without its own picture uses its parent's.
 */
$lace = 'lace'; $care = 'care'; $petal = 'petal'; $gem = 'gem'; $paw = 'paw';

return [
    'default' => ['#FAF3E6', '#E9D3A6', '#4A3410', $petal],

    'health-care' => ['#E4F5F2', '#A5D9D2', '#0C4543', $care],
    'general' => ['#F1ECE4', '#D3BFA2', '#4A3219', $care],
    'slimming-product' => ['#E9F6E4', '#ACDCA0', '#1D4A17', $care],
    'personal-lubricant' => ['#E3EEFC', '#A4C6F2', '#123A70', $care],
    'secret-care' => ['#F1E6FA', '#CBA9E6', '#45196B', $care],
    'condom-contraceptive' => ['#E1F2FC', '#8FCBEE', '#0A3F63', $care],
    'breast-care' => ['#FDE8EF', '#F5B0C8', '#7A1440', $care],
    'emergency-pill' => ['#FCE6F1', '#EFA6CC', '#761049', $care],
    'pregnancy-strip' => ['#E5F3FB', '#B7C7F2', '#26356F', $care],
    'female-hygiene-care' => ['#E2F6F3', '#F3C3D3', '#6B1840', $care],
    'personal-toy' => ['#EFE7FB', '#C1AEEA', '#3B2273', $care],
    'tightening-gel' => ['#FDE9EE', '#F3AFC4', '#741538', $care],

    'inner-garments' => ['#FCE9E6', '#EFB4B6', '#6B1428', $lace],
    'bras' => ['#FCEBE7', '#F0BDB4', '#6E1D1D', $lace],
    'bra-and-panty-sets' => ['#FBE4E9', '#EB9FB2', '#6B0F2E', $lace],
    'panties' => ['#F3EAF8', '#D3B7E4', '#4B1F63', $lace],
    'nightwear' => ['#EAEAFA', '#B9B8E6', '#2B2A66', $lace],
    'swim' => ['#DFF6F7', '#8ED9DE', '#0A474F', $lace],
    'shape' => ['#F6EDE4', '#DCBE9F', '#523219', $lace],

    'cosmetic' => ['#FDEAE4', '#F2B7A8', '#6E2316', $petal],
    'eye-makeup' => ['#EFE8FA', '#C6B0EA', '#3D2170', $petal],
    'face-makeup' => ['#FBEEE2', '#EBC29C', '#5E3112', $petal],
    'lips' => ['#FEE3E8', '#F597AC', '#780C2C', $petal],
    'brushes' => ['#FBEDE6', '#E3B49F', '#5F2A17', $petal],
    'health-and-beauty' => ['#E9F6E6', '#B0DBA8', '#1F4A1D', $petal],
    'fragrance' => ['#FBF2DC', '#E3C47C', '#533A08', $petal],
    'skin-care' => ['#E4F3FC', '#9FD0EE', '#0D3F60', $petal],
    'bath-and-body' => ['#E0F6F4', '#94D8D2', '#0A4644', $petal],
    'hair-care' => ['#EEF6DF', '#BBD98B', '#304A0F', $petal],
    'grooming-tools' => ['#EBEFF3', '#ACBBC9', '#1C3042', $petal],

    'jewelry' => ['#0A0806', '#050403', '#E6CD98', $gem],

    'pets-food' => ['#FFF1D9', '#FFCB7D', '#653704', $paw],
    'birds' => ['#E6F5FC', '#A9DCF0', '#0E4259', $paw],
    'fish' => ['#E0F4FA', '#83CBE4', '#083F57', $paw],
    'small-animals' => ['#EFF6DF', '#C3DC8F', '#354A0E', $paw],
];
