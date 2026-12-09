<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class BookingQr
{
    /**
     * Hasilkan QR code sebagai SVG inline (bukan file) agar bisa dipakai
     * di halaman bukti booking sekaligus ikut tersimpan saat ekspor PNG.
     */
    public static function svg(string $data, int $size = 320, int $margin = 1): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd,
        );

        $svg = (new Writer($renderer))->writeString($data, ecLevel: ErrorCorrectionLevel::M());

        // Hapus deklarasi XML supaya SVG bisa ditanam langsung di HTML.
        $svg = preg_replace('/<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg;

        return ltrim($svg);
    }
}
