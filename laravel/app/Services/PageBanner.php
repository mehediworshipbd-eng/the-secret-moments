<?php

namespace App\Services;

use App\Models\Category;

/** The slim (130px) banner under the header: which picture and which colours a page gets. */
class PageBanner
{
    private const DIR = 'assets/img/banners/';

    public static function forCategory(Category $category, iterable $crumbs = []): array
    {
        if ($category->banner && is_file(public_path($category->banner))) {
            return ['own' => asset($category->banner), 'img' => null, 'sm' => null, 'colors' => self::colors([])];
        }
        $slugs = [$category->slug];
        foreach (collect($crumbs)->reverse() as $c) $slugs[] = $c->slug;

        return self::build($slugs);
    }

    public static function forPage(string $name): array
    {
        return self::build(['page-'.$name]);
    }

    private static function build(array $slugs): array
    {
        $img = $sm = null;
        foreach ($slugs as $s) {
            if ($img = self::picture($s)) { $sm = self::picture($s.'-sm') ?? $img; break; }
        }

        return ['own' => null, 'img' => $img, 'sm' => $sm, 'colors' => self::colors($slugs)];
    }

    /** [address, width at 1x]; the files are twice the shown size so they stay sharp. */
    private static function picture(string $name): ?array
    {
        $file = public_path(self::DIR.$name.'.webp');
        if (! is_file($file) || ! ($size = @getimagesize($file))) return null;

        return [asset(self::DIR.$name.'.webp').'?v='.filemtime($file), (int) round($size[0] / 2)];
    }

    private static function colors(array $slugs): array
    {
        $all = config('page_banners');
        foreach ($slugs as $s) if (isset($all[$s])) return $all[$s];

        return $all['default'];
    }
}
