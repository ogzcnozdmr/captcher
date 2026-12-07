<?php

declare(strict_types=1);

namespace Captcher;

use Psr\Clock\ClockInterface;

/**
 * @internal Default PSR-20 clock used when none is injected.
 */
final class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
