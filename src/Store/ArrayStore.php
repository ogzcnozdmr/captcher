<?php

declare(strict_types=1);

namespace Captcher\Store;

/**
 * In-memory store. Lives only for the current process; intended for tests and long-running workers.
 */
final class ArrayStore implements StoreInterface
{
    /** @var array<string, StoredChallenge> */
    private array $items = [];

    public function put(string $id, StoredChallenge $challenge, int $ttl): void
    {
        $this->items[$id] = $challenge;
    }

    public function get(string $id): ?StoredChallenge
    {
        return $this->items[$id] ?? null;
    }

    public function forget(string $id): void
    {
        unset($this->items[$id]);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}
