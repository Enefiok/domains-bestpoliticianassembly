<?php
declare(strict_types=1);

/* flyer.php - builds the delegate profile flyer (deep blue and white) with PHP GD.
   Used by send-email.php. On any failure it returns null, so a registration is never blocked. */

const BP_FLYER_W = 1080;
const BP_FLYER_H = 1440;

function bpFlyerAvailable(): bool
{
    return extension_loaded('gd') && function_exists('imagettftext')
        && is_file(__DIR__ . '/assets/fonts/Lato-Bold.ttf');
}

/** Checks an uploaded photo. Returns an error message, '' when fine, or 'no-file'. */
function bpCheckPhoto(array $file, int $maxBytes = 8000000): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'no-file';
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) return 'The photo could not be uploaded. Please try a smaller photo.';
    if (!is_uploaded_file((string)$file['tmp_name'])) return 'Invalid upload.';
    if (($file['size'] ?? 0) > $maxBytes) return 'The photo is too big. Please use a photo under 8 MB.';
    $info = @getimagesize((string)$file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return 'Please upload a JPG, PNG or WebP photo.';
    }
    if ($info[0] > 9000 || $info[1] > 9000) return 'The photo is too large in pixels. Please use a smaller photo.';
    return '';
}

function bpLoadPhoto(string $path)
{
    $data = @file_get_contents($path);
    if ($data === false) return null;
    $im = @imagecreatefromstring($data);
    if (!$im) return null;
    if (function_exists('exif_read_data') && @getimagesize($path)[2] === IMAGETYPE_JPEG) {
        $exif = @exif_read_data($path);
        $o = (int)($exif['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle !== 0) {
            $r = imagerotate($im, $angle, 0);
            if ($r) { imagedestroy($im); $im = $r; }
        }
    }
    return $im;
}

function bpCircle($dst, int $cx, int $cy, int $r, array $rgb): void
{
    $k = 3;
    $d = $r * 2 + 4;
    $t = imagecreatetruecolor($d * $k, $d * $k);
    imagealphablending($t, false);
    imagesavealpha($t, true);
    imagefill($t, 0, 0, imagecolorallocatealpha($t, 0, 0, 0, 127));
    imagefilledellipse($t, (int)($d * $k / 2), (int)($d * $k / 2), $r * 2 * $k, $r * 2 * $k, imagecolorallocate($t, $rgb[0], $rgb[1], $rgb[2]));
    imagealphablending($dst, true);
    imagecopyresampled($dst, $t, $cx - (int)($d / 2), $cy - (int)($d / 2), 0, 0, $d, $d, $d * $k, $d * $k);
    imagedestroy($t);
}

function bpRoundRect($im, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
{
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $color);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $color);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $color);
    }
}

function bpTextWidth(string $text, float $size, string $font): int
{
    $b = imagettfbbox($size, 0, $font, $text);
    return (int)abs($b[2] - $b[0]);
}

function bpFit(string $text, float $max, float $min, int $width, string $font): float
{
    for ($s = $max; $s > $min; $s -= 1) {
        if (bpTextWidth($text, $s, $font) <= $width) return $s;
    }
    return $min;
}

function bpText($im, string $text, float $size, int $x, int $y, int $color, string $font, string $align = 'l'): int
{
    $w = bpTextWidth($text, $size, $font);
    $px = $align === 'c' ? $x - (int)($w / 2) : ($align === 'r' ? $x - $w : $x);
    imagettftext($im, $size, 0, $px, $y, $color, $font, $text);
    return $w;
}

function bpMakeFlyer(array $o): ?string
{
    try {
        if (!bpFlyerAvailable()) return null;
        $fontDir = __DIR__ . '/assets/fonts/';
        $bold  = $fontDir . 'Lato-Bold.ttf';
        $black = is_file($fontDir . 'Lato-Black.ttf') ? $fontDir . 'Lato-Black.ttf' : $bold;
        $reg   = is_file($fontDir . 'Lato-Regular.ttf') ? $fontDir . 'Lato-Regular.ttf' : $bold;

        $photo = bpLoadPhoto((string)$o['photo']);
        if (!$photo) return null;

        $W = BP_FLYER_W; $H = BP_FLYER_H;
        $im = imagecreatetruecolor($W, $H);
        imagealphablending($im, true);

        $top = [26, 58, 107]; $bot = [10, 31, 66];
        for ($y = 0; $y < $H; $y++) {
            $f = $y / $H;
            $c = imagecolorallocate($im,
                (int)($top[0] + ($bot[0] - $top[0]) * $f),
                (int)($top[1] + ($bot[1] - $top[1]) * $f),
                (int)($top[2] + ($bot[2] - $top[2]) * $f));
            imageline($im, 0, $y, $W, $y, $c);
        }

        $white = imagecolorallocate($im, 255, 255, 255);
        $blue  = imagecolorallocate($im, 26, 58, 107);
        $light = imagecolorallocate($im, 143, 184, 245);
        $soft  = imagecolorallocate($im, 214, 228, 250);

        bpCircle($im, 1010, 150, 330, [34, 72, 128]);
        bpCircle($im, 40, 1300, 260, [20, 48, 92]);
        $pcx = 700; $pcy = 560; $R = 330;
        bpCircle($im, $pcx, $pcy, $R + 78, [255, 255, 255]);
        bpCircle($im, $pcx, $pcy, $R + 24, [26, 58, 107]);

        $pw = imagesx($photo); $ph = imagesy($photo);
        $s = min($pw, $ph);
        $sx = (int)(($pw - $s) / 2);
        $sy = $ph > $pw ? (int)(($ph - $s) * 0.2) : 0;
        $k = 2; $D = $R * 2;
        $sq = imagecreatetruecolor($D * $k, $D * $k);
        imagecopyresampled($sq, $photo, 0, 0, $sx, $sy, $D * $k, $D * $k, $s, $s);
        $tmp = imagecreatetruecolor($D * $k, $D * $k);
        imagealphablending($tmp, false);
        imagesavealpha($tmp, true);
        imagefill($tmp, 0, 0, imagecolorallocatealpha($tmp, 0, 0, 0, 127));
        $RR = $R * $k;
        for ($y = 0; $y < $D * $k; $y++) {
            $dy = $y + 0.5 - $RR;
            $dx = sqrt(max(0.0, $RR * $RR - $dy * $dy));
            $x0 = (int)round($RR - $dx);
            $w = (int)round($dx * 2);
            if ($w > 0) imagecopy($tmp, $sq, $x0, $y, $x0, $y, $w, 1);
        }
        imagealphablending($im, true);
        imagecopyresampled($im, $tmp, $pcx - $R, $pcy - $R, 0, 0, $D, $D, $D * $k, $D * $k);
        imagedestroy($sq); imagedestroy($tmp); imagedestroy($photo);

        $logoPath = (string)($o['logo'] ?? '');
        if (is_file($logoPath) && ($logo = @imagecreatefrompng($logoPath))) {
            $lw = imagesx($logo); $lh = imagesy($logo); $ls = 190;
            imagecopyresampled($im, $logo, 56, 52, 0, 0, $ls, (int)($ls * $lh / $lw), $lw, $lh);
            imagedestroy($logo);
        }
        bpText($im, 'BEST POLITICIANS', 32, 270, 124, $white, $black);
        bpText($im, 'ASSEMBLY', 32, 270, 168, $light, $black);

        bpRoundRect($im, -40, 700, 520, 860, 40, $white);
        $tag = ['Political-Diplomacy', 'through parliamentary', 'Assembly'];
        $ty = 748;
        foreach ($tag as $line) { bpText($im, $line, 31, 56, $ty, $blue, $bold); $ty += 46; }

        $name = mb_strtoupper(trim((string)($o['name'] ?? '')));
        $fs = bpFit($name, 46, 24, 640, $black);
        bpRoundRect($im, 330, 905, 1070, 1005, 50, $white);
        bpText($im, $name, $fs, 700, 905 + 50 + (int)($fs * 0.36), $blue, $black, 'c');
        $where = trim(mb_strtoupper((string)($o['location'] ?? '')));
        $when  = trim(mb_strtoupper((string)($o['date'] ?? '')));
        $event = $where . ($when !== '' ? '  |  ' . $when : '');
        $efs = bpFit($event, 26, 16, 700, $bold);
        bpText($im, $event, $efs, 700, 1056, $soft, $bold, 'c');

        imagefilledrectangle($im, 56, 1100, 176, 1107, $light);
        bpText($im, 'RAISING THE NEXT', 68, 56, 1190, $white, $black);
        bpText($im, 'GENERATIONS OF', 68, 56, 1266, $white, $black);
        bpText($im, 'POLITICIANS', 68, 56, 1342, $light, $black);

        bpText($im, 'bestpoliticianassembly.org  |  Instagram: @bestpoliticians2026  |  TikTok: @user8540388832663', 15, 56, 1406, $soft, $reg);

        ob_start();
        imagejpeg($im, null, 90);
        $out = (string)ob_get_clean();
        imagedestroy($im);
        return $out !== '' ? $out : null;
    } catch (Throwable $e) {
        error_log('flyer.php: ' . $e->getMessage());
        return null;
    }
}