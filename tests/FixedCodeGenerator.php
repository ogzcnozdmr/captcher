<?php

declare(strict_types=1);

namespace Captcher\Tests;

use Captcher\Generator\CodeGeneratorInterface;

final class FixedCodeGenerator implements CodeGeneratorInterface
{
    public function __construct(private readonly string $code)
    {
    }

    public function generate(int $length, string $charset): string
    {
        return $this->code;
    }
}
