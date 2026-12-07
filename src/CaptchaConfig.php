<?php

declare(strict_types=1);

namespace Captcher;

use Captcher\Exception\InvalidConfigurationException;

/**
 * Behavioural settings for challenge generation and verification.
 *
 * Image appearance is configured separately through {@see Renderer\ImageOptions}.
 */
final class CaptchaConfig
{
    /**
     * Characters that are hard to confuse with one another (no 0/O, 1/I/L, etc.).
     */
    public const DEFAULT_CHARSET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @param int    $length        Number of characters in the generated code.
     * @param string $charset       Pool of characters the code is drawn from (multibyte safe).
     * @param int    $ttl           Lifetime of a challenge in seconds.
     * @param int    $maxAttempts   Wrong answers allowed before the challenge is discarded.
     *                              1 means strictly single-use (recommended).
     * @param bool   $caseSensitive Whether "abc" and "ABC" are treated as different answers.
     * @param bool   $ignoreWhitespace Strip any whitespace the user typed before comparing.
     */
    public function __construct(
        public readonly int $length = 6,
        public readonly string $charset = self::DEFAULT_CHARSET,
        public readonly int $ttl = 300,
        public readonly int $maxAttempts = 1,
        public readonly bool $caseSensitive = false,
        public readonly bool $ignoreWhitespace = true,
    ) {
        if ($length < 3 || $length > 32) {
            throw new InvalidConfigurationException('Code length must be between 3 and 32.');
        }

        $unique = array_unique(mb_str_split($charset));
        if (\count($unique) < 10) {
            throw new InvalidConfigurationException('Charset must contain at least 10 distinct characters.');
        }

        foreach ($unique as $char) {
            if (trim($char) === '') {
                throw new InvalidConfigurationException('Charset must not contain whitespace.');
            }
        }

        if ($ttl < 1) {
            throw new InvalidConfigurationException('TTL must be at least 1 second.');
        }

        if ($maxAttempts < 1) {
            throw new InvalidConfigurationException('Max attempts must be at least 1.');
        }
    }

    /**
     * Returns a copy with the given values replaced.
     */
    public function with(
        ?int $length = null,
        ?string $charset = null,
        ?int $ttl = null,
        ?int $maxAttempts = null,
        ?bool $caseSensitive = null,
        ?bool $ignoreWhitespace = null,
    ): self {
        return new self(
            $length ?? $this->length,
            $charset ?? $this->charset,
            $ttl ?? $this->ttl,
            $maxAttempts ?? $this->maxAttempts,
            $caseSensitive ?? $this->caseSensitive,
            $ignoreWhitespace ?? $this->ignoreWhitespace,
        );
    }
}
