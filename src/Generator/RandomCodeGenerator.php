<?php

declare(strict_types=1);

namespace Captcher\Generator;

use Captcher\Exception\InvalidConfigurationException;

/**
 * Generates codes using a CSPRNG ({@see random_int()}), without modulo bias.
 */
final class RandomCodeGenerator implements CodeGeneratorInterface
{
    public function generate(int $length, string $charset): string
    {
        $pool = array_values(array_unique(mb_str_split($charset)));
        $max = \count($pool) - 1;

        if ($length < 1 || $max < 1) {
            throw new InvalidConfigurationException('Cannot generate a code with the given length/charset.');
        }

        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $pool[random_int(0, $max)];
        }

        return $code;
    }
}
