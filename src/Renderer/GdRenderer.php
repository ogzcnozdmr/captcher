<?php

declare(strict_types=1);

namespace Captcher\Renderer;

use Captcher\Exception\RenderingException;

/**
 * Renders codes with the GD extension using TrueType fonts, per-glyph rotation,
 * wave distortion and layered noise.
 */
final class GdRenderer implements RendererInterface
{
    public function __construct(
        private readonly ImageOptions $options = new ImageOptions(),
    ) {
        if (!\extension_loaded('gd')) {
            throw new RenderingException('The GD extension is required by ' . self::class . '.');
        }

        if (!\function_exists('imagettftext')) {
            throw new RenderingException('GD must be compiled with FreeType support (imagettftext() is missing).');
        }

        if (!$options->format->isSupported()) {
            throw new RenderingException(sprintf('This GD build cannot encode %s images.', $options->format->name));
        }
    }

    public function options(): ImageOptions
    {
        return $this->options;
    }

    public function render(string $code): RenderedImage
    {
        if ($code === '') {
            throw new RenderingException('Cannot render an empty code.');
        }

        $o = $this->options;
        $image = $this->createCanvas($o->width, $o->height);

        // GdImage objects are released automatically; imagedestroy() is a no-op since PHP 8.0.
        $this->drawBackgroundNoise($image);
        $this->drawText($image, $code);

        if ($o->distortion > 0.0) {
            $image = $this->applyWave($image);
        }

        $this->drawNoiseLines($image);
        $this->drawNoiseDots($image);

        return new RenderedImage($this->encode($image), $o->format->mimeType());
    }

    /**
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    private function createCanvas(int $width, int $height): \GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new RenderingException('Unable to allocate the image canvas.');
        }

        if ($this->options->transparent) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, $this->allocate($image, $this->options->background, 127));
            imagealphablending($image, true);
        } else {
            imagefill($image, 0, 0, $this->allocate($image, $this->options->background));
        }

        return $image;
    }

    /**
     * Faint, low-contrast shapes behind the text that confuse segmentation without hurting legibility.
     */
    private function drawBackgroundNoise(\GdImage $image): void
    {
        $o = $this->options;
        $shapes = (int) round(($o->width * $o->height) / 1500);

        for ($i = 0; $i < $shapes; $i++) {
            imageellipse(
                $image,
                random_int(0, $o->width),
                random_int(0, $o->height),
                random_int(10, max(11, $o->height)),
                random_int(10, max(11, $o->height)),
                $this->allocate($image, $this->pickTextColor(), 110),
            );
        }
    }

    private function drawText(\GdImage $image, string $code): void
    {
        $o = $this->options;
        $chars = mb_str_split($code);
        $count = \count($chars);

        $usableWidth = $o->width * 0.88;
        $cell = $usableWidth / $count;
        $fontSize = min($o->height * 0.55, $cell * 1.05);
        $x = ($o->width - $usableWidth) / 2;

        foreach ($chars as $char) {
            $font = $o->fonts[random_int(0, \count($o->fonts) - 1)];
            $size = $fontSize * (random_int(88, 112) / 100);
            $angle = $o->maxRotation > 0 ? random_int(-$o->maxRotation, $o->maxRotation) : 0;

            $box = imagettfbbox($size, 0, $font, $char);
            $left = $box[0] ?? null;
            $bottom = $box[1] ?? null;
            $right = $box[2] ?? null;
            $top = $box[7] ?? null;
            if (!\is_int($left) || !\is_int($bottom) || !\is_int($right) || !\is_int($top)) {
                throw new RenderingException(sprintf('Unable to measure glyph with font "%s".', $font));
            }

            $glyphWidth = $right - $left;
            $glyphHeight = $bottom - $top;

            $gx = (int) round($x + ($cell - $glyphWidth) / 2 + random_int(-2, 2));
            $gy = (int) round(($o->height + $glyphHeight) / 2 + random_int(-(int) ($o->height * 0.08), (int) ($o->height * 0.08)));

            $color = $this->allocate($image, $this->pickTextColor());
            if (imagettftext($image, $size, $angle, $gx, $gy, $color, $font, $char) === false) {
                throw new RenderingException(sprintf('Unable to draw glyph with font "%s".', $font));
            }

            $x += $cell;
        }
    }

    /**
     * Shifts columns vertically and rows horizontally along two random sine waves.
     */
    private function applyWave(\GdImage $source): \GdImage
    {
        $o = $this->options;
        $w = $o->width;
        $h = $o->height;

        $amplitudeY = $h * 0.06 * $o->distortion;
        $amplitudeX = $w * 0.012 * $o->distortion;
        $periodY = $w * (random_int(45, 75) / 100);
        $periodX = $h * (random_int(60, 110) / 100);
        $phaseY = random_int(0, 628) / 100;
        $phaseX = random_int(0, 628) / 100;

        $stage = $this->createCanvas($w, $h);
        imagealphablending($stage, false);
        for ($x = 0; $x < $w; $x++) {
            $dy = (int) round($amplitudeY * sin(2 * M_PI * $x / $periodY + $phaseY));
            imagecopy($stage, $source, $x, $dy, $x, 0, 1, $h);
        }
        imagealphablending($stage, true);

        $result = $this->createCanvas($w, $h);
        imagealphablending($result, false);
        for ($y = 0; $y < $h; $y++) {
            $dx = (int) round($amplitudeX * sin(2 * M_PI * $y / $periodX + $phaseX));
            imagecopy($result, $stage, $dx, $y, 0, $y, $w, 1);
        }
        imagealphablending($result, true);

        return $result;
    }

    /**
     * Smooth random curves crossing the text, in text colours so they cannot be filtered by colour.
     */
    private function drawNoiseLines(\GdImage $image): void
    {
        $o = $this->options;

        for ($i = 0; $i < $o->noiseLines; $i++) {
            $color = $this->allocate($image, $this->pickTextColor(), random_int(0, 40));
            imagesetthickness($image, random_int(1, max(1, (int) round($o->height / 35))));

            $baseY = $o->height * self::fraction(0.25, 0.75);
            $amplitude = $o->height * self::fraction(0.05, 0.25);
            $period = $o->width * self::fraction(0.5, 1.5);
            $phase = self::fraction(0.0, 2 * M_PI);
            $startX = (int) round($o->width * self::fraction(0.0, 0.3));
            $endX = (int) round($o->width * self::fraction(0.7, 1.0));

            $prevX = $startX;
            $prevY = (int) round($baseY + $amplitude * sin(2 * M_PI * $startX / $period + $phase));
            for ($x = $startX + 4; $x <= $endX; $x += 4) {
                $y = (int) round($baseY + $amplitude * sin(2 * M_PI * $x / $period + $phase));
                imageline($image, $prevX, $prevY, $x, $y, $color);
                $prevX = $x;
                $prevY = $y;
            }
        }

        imagesetthickness($image, 1);
    }

    /**
     * Uniform random float in [$min, $max] from the CSPRNG.
     */
    private static function fraction(float $min, float $max): float
    {
        return $min + ($max - $min) * (random_int(0, 1_000_000) / 1_000_000);
    }

    private function drawNoiseDots(\GdImage $image): void
    {
        $o = $this->options;
        $dots = (int) round($o->width * $o->height * $o->noiseDots / 100);

        for ($i = 0; $i < $dots; $i++) {
            $color = $this->allocate($image, $this->pickTextColor(), random_int(20, 90));
            imagesetpixel($image, random_int(0, $o->width - 1), random_int(0, $o->height - 1), $color);
        }
    }

    private function encode(\GdImage $image): string
    {
        $o = $this->options;

        ob_start();
        try {
            $ok = match ($o->format) {
                ImageFormat::Png => imagepng($image, null, 6),
                ImageFormat::Jpeg => imagejpeg($image, null, $o->quality),
                ImageFormat::Webp => imagewebp($image, null, $o->quality),
            };
            $data = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (!$ok || $data === '') {
            throw new RenderingException(sprintf('Unable to encode %s image.', $o->format->name));
        }

        return $data;
    }

    private function pickTextColor(): Color
    {
        $colors = $this->options->textColors;

        return $colors[random_int(0, \count($colors) - 1)]->jitter(18);
    }

    /**
     * @param int<0, 127> $alpha
     */
    private function allocate(\GdImage $image, Color $color, int $alpha = 0): int
    {
        $index = imagecolorallocatealpha($image, $color->red, $color->green, $color->blue, $alpha);
        if ($index === false) {
            throw new RenderingException('Unable to allocate colour.');
        }

        return $index;
    }
}
