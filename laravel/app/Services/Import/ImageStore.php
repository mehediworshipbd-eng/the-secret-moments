<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Saves product photos as WebP. Square-ish photos: 800px and 420px "-sm", on a white square.
 * Tall photos keep their shape: the name ends in "_p" and there are three widths, 480px "-sm",
 * 800px and up to 1400px "-lg". A tall photo is never enlarged, so it does not turn soft.
 * Returns the base path without extension, the format Product::img() expects.
 */
class ImageStore
{
    public function fromFile(string $path, ?string $ext = null): ?string
    {
        $bytes = @file_get_contents($path);
        return $bytes === false ? null : $this->fromBytes($bytes, $ext);
    }

    /** Download a photo (used by bulk import). Returns null when the URL fails or is not an image. */
    public function fromUrl(string $url): ?string
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) return null;
        try {
            $res = Http::timeout(30)->retry(2, 500, throw: false)->withHeaders(['User-Agent' => 'Mozilla/5.0 (product import)'])->get($url);
        } catch (\Throwable $e) {
            return null;
        }
        if (! $res->successful() || strlen($res->body()) < 20) return null;
        return $this->fromBytes($res->body(), null, false);
    }

    public function fromBytes(string $bytes, ?string $ext = null, bool $keepNonImage = true): ?string
    {
        $dir = 'uploads/products/'.date('Y/m');
        @mkdir(public_path($dir), 0775, true);
        $base = $dir.'/'.Str::lower(Str::random(16));
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            if (! $keepNonImage || ! $ext) return null;
            file_put_contents(public_path($base.'.'.$ext), $bytes);
            return $base.'.'.$ext;
        }
        $w = imagesx($src); $h = imagesy($src);
        if ($w / $h <= 0.9) return $this->tall($src, $base.'_p', $w, $h);
        foreach (['' => 800, '-sm' => 420] as $suffix => $size) {
            // fit the whole photo inside a white square (no cropping of product shots)
            $dst = imagecreatetruecolor($size, $size);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            $scale = min($size / $w, $size / $h);
            $nw = (int) round($w * $scale); $nh = (int) round($h * $scale);
            imagecopyresampled($dst, $src, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
            imagewebp($dst, public_path($base.$suffix.'.webp'), 80);
            imagedestroy($dst);
        }
        imagedestroy($src);
        return $base;
    }

    private function tall(\GdImage $src, string $base, int $w, int $h): string
    {
        foreach (['-sm' => [480, 82], '' => [800, 84], '-lg' => [1400, 86]] as $suffix => [$width, $quality]) {
            $nw = min($width, $w); $nh = (int) round($h * $nw / $w);
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // see-through PNGs get a white back
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagewebp($dst, public_path($base.$suffix.'.webp'), $quality);
            imagedestroy($dst);
        }
        imagedestroy($src);
        return $base;
    }
}
