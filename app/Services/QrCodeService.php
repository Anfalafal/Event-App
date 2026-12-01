<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    /**
     * SVG markup for the on-screen QR. Pure PHP, no image extension needed.
     */
    public function svg(string $token, int $size = 220): string
    {
        return (string) QrCode::format('svg')->size($size)->margin(1)->errorCorrection('M')->generate($token);
    }

    /**
     * PNG bytes for the e-mail. simple-qrcode's PNG format needs imagick, so we
     * build the raster from the QR matrix with GD instead: same library, no
     * imagick, and no fragile parsing of rendered SVG.
     */
    public function png(string $token, int $size = 320): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi GD dibutuhkan untuk membuat gambar QR.');
        }

        $matrix = Encoder::encode($token, ErrorCorrectionLevel::M())->getMatrix();
        $modules = $matrix->getWidth();

        $scale = max(2, intdiv($size, $modules + 4));
        $margin = $scale * 2;
        $dimension = $modules * $scale + $margin * 2;

        $image = imagecreatetruecolor($dimension, $dimension);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        $black = imagecolorallocate($image, 0, 0, 0);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = $margin + $x * $scale;
                $top = $margin + $y * $scale;

                imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
            }
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }
}
