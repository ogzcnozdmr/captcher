<?php

declare(strict_types=1);

namespace Captcher\Store;

/**
 * Persists challenges between the request that renders them and the request that verifies them.
 */
interface StoreInterface
{
    /**
     * @param int $ttl Seconds until the entry may be discarded by the backend.
     */
    public function put(string $id, StoredChallenge $challenge, int $ttl): void;

    public function get(string $id): ?StoredChallenge;

    public function forget(string $id): void;
}
