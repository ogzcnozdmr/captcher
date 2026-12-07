<?php

declare(strict_types=1);

namespace Captcher\Renderer;

interface RendererInterface
{
    /**
     * Turns a plain-text code into an image that is hard for machines to read.
     *
     * @throws \Captcher\Exception\RenderingException
     */
    public function render(string $code): RenderedImage;
}
