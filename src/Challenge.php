<?php

declare(strict_types=1);

namespace Captcher;

use Captcher\Renderer\RenderedImage;

/**
 * A freshly generated challenge: its public id and the image to show the user.
 *
 * The solution is intentionally not exposed.
 */
final class Challenge implements \JsonSerializable
{
    public function __construct(
        public readonly string $id,
        public readonly RenderedImage $image,
        public readonly \DateTimeImmutable $expiresAt,
    ) {
    }

    public function mimeType(): string
    {
        return $this->image->mimeType;
    }

    /**
     * Raw binary image data, e.g. to stream from an image endpoint.
     */
    public function imageData(): string
    {
        return $this->image->data;
    }

    /**
     * "data:image/png;base64,..." — ready for an <img src>.
     */
    public function dataUri(): string
    {
        return $this->image->toDataUri();
    }

    /**
     * HTTP headers that should accompany {@see imageData()} when served directly.
     *
     * @return array<string, string>
     */
    public function headers(): array
    {
        return [
            'Content-Type' => $this->image->mimeType,
            'Content-Length' => (string) \strlen($this->image->data),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    /**
     * @return array{id: string, image: string, expires_at: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'image' => $this->dataUri(),
            'expires_at' => $this->expiresAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
