<?php

namespace App\Services\Ocr;

class ImagePreprocessor
{
    public function isSupported(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefrompng');
    }

    /**
     * Preprocess a PNG/JPEG document image:
     * EXIF orient -> upscale -> grayscale -> denoise -> deskew -> Otsu threshold.
     * Returns path to a temporary preprocessed PNG (caller must unlink), or null if unsupported.
     */
    public function preprocess(string $sourcePath): ?string
    {
        if (! $this->isSupported() || ! is_file($sourcePath)) {
            return null;
        }

        $im = $this->loadImage($sourcePath);
        if (! $im) {
            return null;
        }

        // 1. Upscale only small/low-res images (< 1000px wide) to preserve crisp native edges
        $w = imagesx($im);
        $h = imagesy($im);
        if ($w > 0 && $w < 1000) {
            $scale = min(2.0, 1200 / $w);
            $newW = (int) round($w * $scale);
            $newH = (int) round($h * $scale);
            $scaled = imagescale($im, $newW, $newH, IMG_BICUBIC);
            if ($scaled !== false) {
                imagedestroy($im);
                $im = $scaled;
            }
        }

        // 2. Grayscale + subtle contrast enhancement (avoid blurring crisp edges)
        imagefilter($im, IMG_FILTER_GRAYSCALE);
        imagefilter($im, IMG_FILTER_CONTRAST, -10);

        // 3. Lightweight deskew (-4 to +4 degrees) using horizontal row-sum variance
        $im = $this->deskew($im);

        // 4. Otsu global thresholding to crisp black-on-white
        $this->applyOtsuThreshold($im);

        $outPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocr_prep_'.uniqid('', true).'.png';
        imagepng($im, $outPath);
        imagedestroy($im);

        return is_file($outPath) ? $outPath : null;
    }

    /**
     * Crop the bottom 32% of a preprocessed passport image (TD3 MRZ zone).
     */
    public function cropMrzZone(string $preprocessedPngPath): ?string
    {
        if (! $this->isSupported() || ! is_file($preprocessedPngPath)) {
            return null;
        }

        $im = @imagecreatefrompng($preprocessedPngPath);
        if (! $im) {
            return null;
        }

        $w = imagesx($im);
        $h = imagesy($im);
        $cropY = (int) floor($h * 0.65);
        $cropH = max(20, $h - $cropY);

        $cropped = imagecrop($im, ['x' => 0, 'y' => $cropY, 'width' => $w, 'height' => $cropH]);
        imagedestroy($im);

        if ($cropped === false) {
            return null;
        }

        // Add white quiet-zone padding around MRZ for cleaner Tesseract segmentation
        $pad = 24;
        $cw = imagesx($cropped);
        $ch = imagesy($cropped);
        $padded = imagecreatetruecolor($cw + $pad * 2, $ch + $pad * 2);
        $white = imagecolorallocate($padded, 255, 255, 255);
        imagefilledrectangle($padded, 0, 0, $cw + $pad * 2, $ch + $pad * 2, $white);
        imagecopy($padded, $cropped, $pad, $pad, 0, 0, $cw, $ch);
        imagedestroy($cropped);

        $outPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocr_mrz_'.uniqid('', true).'.png';
        imagepng($padded, $outPath);
        imagedestroy($padded);

        return is_file($outPath) ? $outPath : null;
    }

    private function loadImage(string $path): ?\GdImage
    {
        $mime = @mime_content_type($path);
        $im = match ($mime) {
            'image/png' => @imagecreatefrompng($path),
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            default => null,
        };

        if (! $im) {
            return null;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $orientation = $exif['Orientation'] ?? 1;
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0) {
                $white = imagecolorallocate($im, 255, 255, 255);
                $rot = imagerotate($im, $angle, $white);
                if ($rot !== false) {
                    imagedestroy($im);
                    $im = $rot;
                }
            }
        }

        return $im;
    }

    private function deskew(\GdImage $im): \GdImage
    {
        $w = imagesx($im);
        $h = imagesy($im);
        if ($w < 100 || $h < 100) {
            return $im;
        }

        // Downsample thumbnail for fast projection-profile angle search
        $thumbW = 320;
        $thumbH = max(40, (int) round($h * ($thumbW / $w)));
        $thumb = imagescale($im, $thumbW, $thumbH, IMG_BILINEAR_FIXED);
        if ($thumb === false) {
            return $im;
        }

        $bestAngle = 0;
        $bestVariance = $this->horizontalProjectionVariance($thumb);

        foreach ([-4, -3, -2, -1, 1, 2, 3, 4] as $angle) {
            $bg = imagecolorallocate($thumb, 255, 255, 255);
            $rot = imagerotate($thumb, $angle, $bg);
            if ($rot === false) {
                continue;
            }
            $var = $this->horizontalProjectionVariance($rot);
            imagedestroy($rot);
            if ($var > $bestVariance * 1.03) {
                $bestVariance = $var;
                $bestAngle = $angle;
            }
        }

        imagedestroy($thumb);

        if ($bestAngle === 0) {
            return $im;
        }

        $bg = imagecolorallocate($im, 255, 255, 255);
        $rotated = imagerotate($im, $bestAngle, $bg);
        if ($rotated !== false) {
            imagedestroy($im);

            return $rotated;
        }

        return $im;
    }

    private function horizontalProjectionVariance(\GdImage $im): float
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $rowSums = [];

        for ($y = 0; $y < $h; $y += 2) {
            $dark = 0;
            for ($x = 0; $x < $w; $x += 2) {
                $rgb = imagecolorat($im, $x, $y);
                $luma = $rgb & 0xFF;
                if ($luma < 140) {
                    $dark++;
                }
            }
            $rowSums[] = $dark;
        }

        $n = count($rowSums);
        if ($n === 0) {
            return 0.0;
        }
        $mean = array_sum($rowSums) / $n;
        $var = 0.0;
        foreach ($rowSums as $s) {
            $var += ($s - $mean) ** 2;
        }

        return $var / $n;
    }

    private function applyOtsuThreshold(\GdImage $im): void
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $hist = array_fill(0, 256, 0);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $luma = imagecolorat($im, $x, $y) & 0xFF;
                $hist[$luma]++;
            }
        }

        $total = $w * $h;
        $sum = 0;
        for ($i = 0; $i < 256; $i++) {
            $sum += $i * $hist[$i];
        }

        $sumB = 0;
        $wB = 0;
        $maxVar = 0.0;
        $threshold = 128;

        for ($t = 0; $t < 256; $t++) {
            $wB += $hist[$t];
            if ($wB === 0) {
                continue;
            }
            $wF = $total - $wB;
            if ($wF === 0) {
                break;
            }

            $sumB += $t * $hist[$t];
            $mB = $sumB / $wB;
            $mF = ($sum - $sumB) / $wF;
            $varBetween = $wB * $wF * (($mB - $mF) ** 2);

            if ($varBetween > $maxVar) {
                $maxVar = $varBetween;
                $threshold = $t;
            }
        }

        $black = imagecolorallocate($im, 0, 0, 0);
        $white = imagecolorallocate($im, 255, 255, 255);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $luma = imagecolorat($im, $x, $y) & 0xFF;
                imagesetpixel($im, $x, $y, $luma <= $threshold ? $black : $white);
            }
        }
    }
}
