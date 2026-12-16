<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Seeds main > group > sub categories from the client's category document (categories.json). */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if (Category::exists()) return;
        $tree = json_decode(file_get_contents(__DIR__.'/categories.json'), true);
        $used = [];
        $slug = function (string $name, string $prefix = '') use (&$used) {
            $s = Str::slug(str_replace(['&', '/'], [' and ', ' '], $name)) ?: 'category';
            if (isset($used[$s])) $s = Str::slug($prefix.' '.$s);
            $base = $s; $i = 2;
            while (isset($used[$s])) $s = $base.'-'.$i++;
            $used[$s] = true;
            return $s;
        };
        foreach ($tree as $i => $main) {
            $m = Category::create(['name_en' => $main['name'], 'name_bn' => $main['name_bn'] ?? null, 'slug' => $slug($main['name']), 'depth' => 0,
                'sort_order' => $i, 'show_on_home' => 1, 'image' => 'assets/img/cat-'.$main['slug'].'.webp']);
            $m->update(['path' => (string) $m->id, 'slug' => $main['slug']]);
            $used[$main['slug']] = true;
            $single = count($main['groups']) === 1 && $main['groups'][0]['name'] === $main['name'] || count($main['groups']) === 1;
            foreach ($main['groups'] as $gi => $g) {
                $parent = $m;
                if (! $single) {
                    $parent = Category::create(['parent_id' => $m->id, 'depth' => 1, 'name_en' => $g['name'], 'slug' => $slug($g['name'], $main['slug']), 'sort_order' => $gi]);
                    $parent->update(['path' => $m->id.'/'.$parent->id]);
                }
                foreach ($g['children'] as $ci => $c) {
                    $sub = Category::create(['parent_id' => $parent->id, 'depth' => $parent->depth + 1, 'name_en' => $c, 'slug' => $slug($c, $g['name']), 'sort_order' => $ci]);
                    $sub->update(['path' => $parent->path.'/'.$sub->id]);
                }
            }
        }
    }
}
