<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        if (Banner::exists()) return;
        $rows = [
            ['Durex condoms, premium protection', 'hb-durex', '/c/health-care'],
            ['Premium nightwear', 'hb-night', '/c/inner-garments'],
            ['Personal lubricant', 'hb-lube', '/c/health-care'],
        ];
        foreach ($rows as $i => [$t, $img, $url]) {
            Banner::create(['position' => 'hero', 'title' => $t, 'image_desktop' => "assets/img/{$img}.webp", 'image_mobile' => "assets/img/{$img}-sm.webp", 'link_url' => $url, 'sort_order' => $i]);
        }
    }
}
