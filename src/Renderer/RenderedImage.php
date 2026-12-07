<?php

declare(strict_types=1);

namespace Captcher\Renderer;

final class RenderedImage
{
    public function __construct(
        public readonly string $data,
        public readonly string $mimeType,
    ) {
    }

    public function toDataUri(): string
    {
        return 'data:' . $this->mimeType . ';base64,' . base64_encode($this->data);
    }
}
