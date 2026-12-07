<?php

declare(strict_types=1);

namespace Captcher\Store;

use Psr\SimpleCache\CacheInterface;

/**
 * Stores challenges in any PSR-16 cache (Redis, Memcached, APCu, filesystem...).
 *
 * Suitable for stateless APIs and horizontally scaled apps. Requires "psr/simple-cache".
 */
final class Psr16Store implements StoreInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly string $prefix = 'captcher_',
    ) {
    }

    public function put(string $id, StoredChallenge $challenge, int $ttl): void
    {
        $this->cache->set($this->key($id), $challenge->toArray(), max(1, $ttl));
    }

    public function get(string $id): ?StoredChallenge
    {
        return StoredChallenge::fromArray($this->cache->get($this->key($id)));
    }

    public function forget(string $id): void
    {
        $this->cache->delete($this->key($id));
    }

    private function key(string $id): string
    {
        // PSR-16 reserves {}()/\@: — ids are hex, but stay defensive.
        return $this->prefix . preg_replace('/[^A-Za-z0-9_.]/', '', $id);
    }
}
