<?php

namespace App\Services;

/**
 * Looks at a product photo (our saved 800px WebP) and measures what a person would notice:
 * is it sharp, is it a clean product shot on a plain background, is it only a colour swatch
 * or texture close-up, does it carry a promo badge, is it a copy of another photo.
 * Pure GD, so it runs on shared hosting too.
 */
class PhotoAudit
{
    private const S = 160; // analysis size

    /** @return array<string, mixed>|null null when the file cannot be read */
    public function measure(string $file): ?array
    {
        $src = @imagecreatefromstring((string) @file_get_contents($file));
        if (! $src) return null;
        $w = imagesx($src); $h = imagesy($src);

        // the photo inside our white square (we pad non-square photos with white)
        [$bx, $by, $bw, $bh] = $this->contentBox($src, $w, $h);
        $S = self::S;
        $im = imagecreatetruecolor($S, $S);
        imagecopyresampled($im, $src, 0, 0, $bx, $by, $S, $S, $bw, $bh);

        $gray = []; $white = 0; $sat = 0; $n = $S * $S; $colors = [];
        for ($y = 0; $y < $S; $y++) {
            for ($x = 0; $x < $S; $x++) {
                $c = imagecolorat($im, $x, $y);
                $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
                $gray[$y][$x] = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                $mx = max($r, $g, $b); $mn = min($r, $g, $b);
                if ($mn > 232) $white++;
                $sat += $mx ? ($mx - $mn) / $mx : 0;
                $colors[(($r >> 5) << 6) | (($g >> 5) << 3) | ($b >> 5)] = true;
            }
        }

        // sharpness: variance of the Laplacian; detail: mean gradient on the non-white part
        $lap = []; $grad = 0; $gradN = 0; $sum = 0; $sum2 = 0;
        for ($y = 1; $y < $S - 1; $y++) {
            for ($x = 1; $x < $S - 1; $x++) {
                $v = 4 * $gray[$y][$x] - $gray[$y - 1][$x] - $gray[$y + 1][$x] - $gray[$y][$x - 1] - $gray[$y][$x + 1];
                $lap[] = $v; $sum += $v; $sum2 += $v * $v;
                if ($gray[$y][$x] < 232) { $grad += abs($gray[$y][$x + 1] - $gray[$y][$x - 1]) + abs($gray[$y + 1][$x] - $gray[$y - 1][$x]); $gradN++; }
            }
        }
        $m = count($lap);
        $sharp = $sum2 / $m - ($sum / $m) ** 2;

        // plain background: how uniform the outer ring of the photo is
        $ring = [];
        for ($i = 0; $i < $S; $i++) { $ring[] = $gray[0][$i]; $ring[] = $gray[$S - 1][$i]; $ring[] = $gray[$i][0]; $ring[] = $gray[$i][$S - 1]; $ring[] = $gray[3][$i]; $ring[] = $gray[$S - 4][$i]; $ring[] = $gray[$i][3]; $ring[] = $gray[$i][$S - 4]; }
        $mean = array_sum($ring) / count($ring);
        $ringStd = sqrt(array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $ring)) / count($ring));

        // object size: share of the photo that is not background-coloured
        $obj = 0;
        foreach ($gray as $row) foreach ($row as $v) if (abs($v - $mean) > 18) $obj++;

        $badge = $this->promoBadge($src, $bx, $by, $bw, $bh);

        imagedestroy($im);
        imagedestroy($src);

        return [
            'sharp' => round($sharp, 1),
            'detail' => $gradN ? round($grad / $gradN, 1) : 0,
            'white' => round($white / $n, 3),
            'sat' => round($sat / $n, 3),
            'colors' => count($colors),
            'ring_std' => round($ringStd, 1),
            'object' => round($obj / $n, 3),
            'badge' => $badge,
            'aspect' => round($bw / max(1, $bh), 2),
            'hash' => $this->dhash($file),
        ];
    }

    /** Box of the real photo inside the white padding. */
    private function contentBox($src, int $w, int $h): array
    {
        $isPad = function (int $x, int $y) use ($src) { $c = imagecolorat($src, $x, $y); return (($c >> 16) & 255) > 250 && (($c >> 8) & 255) > 250 && ($c & 255) > 250; };
        $colWhite = function (int $x) use ($h, $isPad) { for ($y = 0; $y < $h; $y += 8) if (! $isPad($x, $y)) return false; return true; };
        $rowWhite = function (int $y) use ($w, $isPad) { for ($x = 0; $x < $w; $x += 8) if (! $isPad($x, $y)) return false; return true; };
        $l = 0; while ($l < $w / 2 && $colWhite($l)) $l += 2;
        $r = $w - 1; while ($r > $w / 2 && $colWhite($r)) $r -= 2;
        $t = 0; while ($t < $h / 2 && $rowWhite($t)) $t += 2;
        $b = $h - 1; while ($b > $h / 2 && $rowWhite($b)) $b -= 2;
        // a white-background product shot has no visible edge: keep the whole square then
        if ($r - $l < $w * 0.3 || $b - $t < $h * 0.3) return [0, 0, $w, $h];
        return [$l, $t, $r - $l + 1, $b - $t + 1];
    }

    /** Clovia-style pink heart "30K" badge in the top-right corner of the photo. */
    private function promoBadge($src, int $bx, int $by, int $bw, int $bh): bool
    {
        $x0 = $bx + (int) ($bw * 0.72); $x1 = $bx + (int) ($bw * 0.97);
        $y0 = $by + (int) ($bh * 0.09); $y1 = $by + (int) ($bh * 0.25);
        $pink = 0; $white = 0; $n = 0;
        for ($y = $y0; $y < $y1; $y += 2) for ($x = $x0; $x < $x1; $x += 2) {
            $c = imagecolorat($src, $x, $y); $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
            if ($r > 215 && $g < 110 && $b > 90 && $b < 200) $pink++;
            if ($r > 235 && $g > 235 && $b > 235) $white++;
            $n++;
        }
        if (! $n) return false;
        // the corner beside it: a badge is a pink patch that the rest of the top edge does not have
        $px0 = $bx + (int) ($bw * 0.40); $px1 = $bx + (int) ($bw * 0.62); $p2 = 0; $n2 = 0;
        for ($y = $y0; $y < $y1; $y += 2) for ($x = $px0; $x < $px1; $x += 2) {
            $c = imagecolorat($src, $x, $y); $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
            if ($r > 215 && $g < 110 && $b > 90 && $b < 200) $p2++;
            $n2++;
        }
        return $pink / $n > 0.18 && $white / $n > 0.01 && $p2 / max(1, $n2) < 0.5 * $pink / $n;
    }

    /** 256-bit difference hash as hex: near-identical photos have hashes a few bits apart. */
    public function dhash(string $file): string
    {
        $src = @imagecreatefromstring((string) @file_get_contents($file));
        if (! $src) return '';
        $im = imagecreatetruecolor(17, 16);
        imagecopyresampled($im, $src, 0, 0, 0, 0, 17, 16, imagesx($src), imagesy($src));
        $bits = '';
        for ($y = 0; $y < 16; $y++) for ($x = 0; $x < 16; $x++) {
            $a = imagecolorat($im, $x, $y); $b = imagecolorat($im, $x + 1, $y);
            $ga = (($a >> 16) & 255) + (($a >> 8) & 255) + ($a & 255);
            $gb = (($b >> 16) & 255) + (($b >> 8) & 255) + ($b & 255);
            $bits .= $ga > $gb ? '1' : '0';
        }
        imagedestroy($im); imagedestroy($src);
        return implode('', array_map(fn ($c) => dechex(bindec($c)), str_split($bits, 4)));
    }

    public static function distance(string $a, string $b): int
    {
        if ($a === '' || $b === '' || strlen($a) !== strlen($b)) return 256;
        $d = 0;
        for ($i = 0; $i < strlen($a); $i++) $d += substr_count(decbin(hexdec($a[$i]) ^ hexdec($b[$i])), '1');
        return $d;
    }
}
