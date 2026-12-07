<?php

declare(strict_types=1);

namespace Captcher\Renderer;

enum ImageFormat: string
{
    case Png = 'png';
    case Jpeg = 'jpeg';
    case Webp = 'webp';

    public function mimeType(): string
    {
        return 'image/' . $this->value;
    }

    public function isSupported(): bool
    {
        if (!\function_exists('imagetypes')) {
            return false;
        }

        return (bool) (imagetypes() & match ($this) {
            self::Png => IMG_PNG,
            self::Jpeg => IMG_JPG,
            self::Webp => IMG_WEBP,
        });
    }
}
