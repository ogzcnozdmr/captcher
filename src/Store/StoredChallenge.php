<?php

declare(strict_types=1);

namespace Captcher\Store;

/**
 * What is persisted server-side for a challenge. The plain code is never stored, only a keyed hash.
 */
final class StoredChallenge
{
    public function __construct(
        public readonly string $hash,
        public readonly int $expiresAt,
        public readonly int $attempts = 0,
    ) {
    }

    public function isExpired(int $now): bool
    {
        return $now >= $this->expiresAt;
    }

    public function withAttempt(): self
    {
        return new self($this->hash, $this->expiresAt, $this->attempts + 1);
    }

    /**
     * @return array{h: string, e: int, a: int}
     */
    public function toArray(): array
    {
        return ['h' => $this->hash, 'e' => $this->expiresAt, 'a' => $this->attempts];
    }

    /**
     * Rebuilds an instance from {@see toArray()} output; returns null on malformed data.
     */
    public static function fromArray(mixed $data): ?self
    {
        if (
            !\is_array($data)
            || !isset($data['h'], $data['e'])
            || !\is_string($data['h'])
            || !\is_int($data['e'])
        ) {
            return null;
        }

        $attempts = $data['a'] ?? 0;

        return new self($data['h'], $data['e'], \is_int($attempts) ? $attempts : 0);
    }
}
