<?php

declare(strict_types=1);

namespace Captcher\Generator;

interface CodeGeneratorInterface
{
    /**
     * Produces a new random code of exactly $length characters drawn from $charset.
     */
    public function generate(int $length, string $charset): string;
}
