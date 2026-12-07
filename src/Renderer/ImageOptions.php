<?php

declare(strict_types=1);

namespace Captcher\Renderer;

use Captcher\Exception\InvalidConfigurationException;

/**
 * Visual settings for {@see GdRenderer}.
 */
final class ImageOptions
{
    /** @var int<60, 2000> */
    public readonly int $width;

    /** @var int<20, 1000> */
    public readonly int $height;

    /** @var list<string> */
    public readonly array $fonts;

    /** @var list<Color> */
    public readonly array $textColors;

    public readonly Color $background;

    /**
     * @param int               $width        Image width in pixels.
     * @param int               $height       Image height in pixels.
     * @param ImageFormat       $format       Output format.
     * @param int               $quality      0-100, used by JPEG and WebP.
     * @param list<string>|null $fonts        Absolute paths to TTF/OTF fonts; null uses the bundled fonts.
     * @param Color|string|null $background   Background colour (hex string or {@see Color}).
     * @param list<Color|string>|null $textColors Pool of text colours; one is picked per character.
     * @param int               $noiseDots    Amount of random dots, as a percentage of the image area (0-20).
     * @param int               $noiseLines   Number of random curves drawn over the image.
     * @param float             $distortion   Wave distortion strength (0 disables it, ~1.0 is a good default).
     * @param int               $maxRotation  Maximum per-character rotation in degrees.
     * @param bool              $transparent  Transparent background (PNG/WebP only).
     */
    public function __construct(
        int $width = 220,
        int $height = 70,
        public readonly ImageFormat $format = ImageFormat::Png,
        public readonly int $quality = 90,
        ?array $fonts = null,
        Color|string|null $background = null,
        ?array $textColors = null,
        public readonly int $noiseDots = 4,
        public readonly int $noiseLines = 3,
        public readonly float $distortion = 1.0,
        public readonly int $maxRotation = 22,
        public readonly bool $transparent = false,
    ) {
        if ($width < 60 || $width > 2000 || $height < 20 || $height > 1000) {
            throw new InvalidConfigurationException('Image size must be between 60x20 and 2000x1000.');
        }
        $this->width = $width;
        $this->height = $height;

        if ($quality < 0 || $quality > 100) {
            throw new InvalidConfigurationException('Quality must be between 0 and 100.');
        }

        if ($noiseDots < 0 || $noiseDots > 20) {
            throw new InvalidConfigurationException('Noise dots must be between 0 and 20.');
        }

        if ($noiseLines < 0 || $noiseLines > 50) {
            throw new InvalidConfigurationException('Noise lines must be between 0 and 50.');
        }

        if ($distortion < 0.0 || $distortion > 5.0) {
            throw new InvalidConfigurationException('Distortion must be between 0 and 5.');
        }

        if ($maxRotation < 0 || $maxRotation > 60) {
            throw new InvalidConfigurationException('Max rotation must be between 0 and 60 degrees.');
        }

        if ($transparent && $format === ImageFormat::Jpeg) {
            throw new InvalidConfigurationException('JPEG does not support transparency.');
        }

        $fonts ??= self::bundledFonts();
        if ($fonts === []) {
            throw new InvalidConfigurationException('At least one font must be provided.');
        }
        foreach ($fonts as $font) {
            if (!is_file($font) || !is_readable($font)) {
                throw new InvalidConfigurationException(sprintf('Font file "%s" is not readable.', $font));
            }
        }
        $this->fonts = $fonts;

        $this->background = self::toColor($background ?? '#f5f7fa');

        $textColors ??= ['#1e3a8a', '#7c2d12', '#14532d', '#581c87', '#1f2937', '#9f1239'];
        if ($textColors === []) {
            throw new InvalidConfigurationException('At least one text colour must be provided.');
        }
        $this->textColors = array_map(self::toColor(...), $textColors);
    }

    /**
     * @return list<string>
     */
    public static function bundledFonts(): array
    {
        $dir = \dirname(__DIR__, 2) . '/resources/fonts';

        return [
            $dir . '/DejaVuSans-Bold.ttf',
            $dir . '/DejaVuSansMono-Bold.ttf',
        ];
    }

    private static function toColor(mixed $value): Color
    {
        if ($value instanceof Color) {
            return $value;
        }

        if (\is_string($value)) {
            return Color::fromHex($value);
        }

        throw new InvalidConfigurationException('Colours must be hex strings or Color instances.');
    }
}
