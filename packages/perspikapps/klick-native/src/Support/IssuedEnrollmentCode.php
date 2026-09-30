<?php

namespace Perspikapps\KlickNative\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Perspikapps\KlickNative\Models\EnrollmentCode;

/**
 * An enrollment code right after issuance: the only moment the plain code exists.
 */
final readonly class IssuedEnrollmentCode
{
    public function __construct(
        public EnrollmentCode $model,
        public string $code,
    ) {}

    /**
     * Code grouped for reading aloud / typing: "ABCDE-FGHJK".
     */
    public function formatted(): string
    {
        return implode('-', str_split($this->code, 5));
    }

    /**
     * Deep link the app opens when the QR code is scanned
     * (klick-native.enrollment.deep_link, "{scheme}" and "{code}" placeholders).
     */
    public function deepLink(): string
    {
        return strtr((string) config('klick-native.enrollment.deep_link', '{scheme}://app/klick-native/enroll?c={code}'), [
            '{scheme}' => (string) config('klick-native.enrollment.scheme', 'flekskit'),
            '{code}' => $this->code,
        ]);
    }

    /**
     * QR code of the deep link, as inline SVG.
     */
    public function qrSvg(int $size = 240): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        // Drop the XML declaration so the SVG can be inlined in HTML.
        return trim((string) preg_replace('/^<\?xml[^>]*>\s*/', '', $writer->writeString($this->deepLink())));
    }
}
