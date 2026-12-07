<?php

declare(strict_types=1);

namespace Captcher\Renderer;

use Captcher\Exception\InvalidConfigurationException;

/**
 * Immutable RGB colour value.
 */
final class Color
{
    /** @var int<0, 255> */
    public readonly int $red;

    /** @var int<0, 255> */
    public readonly int $green;

    /** @var int<0, 255> */
    public readonly int $blue;

    public function __construct(int $red, int $green, int $blue)
    {
        $this->red = self::channel($red);
        $this->green = self::channel($green);
        $this->blue = self::channel($blue);
    }

    /**
     * Accepts "#rgb", "#rrggbb", "rgb" or "rrggbb".
     */
    public static function fromHex(string $hex): self
    {
        $hex = ltrim(trim($hex), '#');

        if (\strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (\strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            throw new InvalidConfigurationException(sprintf('Invalid hex colour "%s".', $hex));
        }

        return new self(
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        );
    }

    /**
     * Perceived brightness in the range 0 (black) - 255 (white).
     */
    public function luminance(): float
    {
        return 0.299 * $this->red + 0.587 * $this->green + 0.114 * $this->blue;
    }

    /**
     * Returns a copy with each channel shifted by a random amount in [-$amount, $amount].
     */
    public function jitter(int $amount): self
    {
        $shift = static fn (int $c): int => max(0, min(255, $c + random_int(-$amount, $amount)));

        return new self($shift($this->red), $shift($this->green), $shift($this->blue));
    }

    /**
     * @return int<0, 255>
     */
    private static function channel(int $value): int
    {
        if ($value < 0 || $value > 255) {
            throw new InvalidConfigurationException('Colour channels must be between 0 and 255.');
        }

        return $value;
    }

    public function toHex(): string
    {
        return sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
    }
}
