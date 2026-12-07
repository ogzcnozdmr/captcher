<?php

declare(strict_types=1);

namespace Captcher\Store;

use Captcher\Exception\StorageException;

/**
 * Stores challenges in the native PHP session ($_SESSION).
 *
 * Several challenges may coexist (e.g. multiple tabs or forms). The number kept per session is capped
 * and expired entries are pruned on every write, so the session never grows unbounded.
 */
final class SessionStore implements StoreInterface
{
    /**
     * @param string $namespace   Key under $_SESSION that holds all challenges.
     * @param int    $maxEntries  Oldest challenges are evicted beyond this number.
     * @param bool   $autoStart   Start the session automatically if it is not active yet.
     */
    public function __construct(
        private readonly string $namespace = '_captcher',
        private readonly int $maxEntries = 10,
        private readonly bool $autoStart = true,
    ) {
        if ($maxEntries < 1) {
            throw new StorageException('Max entries must be at least 1.');
        }
    }

    public function put(string $id, StoredChallenge $challenge, int $ttl): void
    {
        $this->ensureSession();

        $bucket = $this->bucket();
        $now = time();

        foreach ($bucket as $key => $raw) {
            $item = StoredChallenge::fromArray($raw);
            if ($item === null || $item->isExpired($now)) {
                unset($bucket[$key]);
            }
        }

        unset($bucket[$id]);
        $bucket[$id] = $challenge->toArray();

        if (\count($bucket) > $this->maxEntries) {
            $bucket = \array_slice($bucket, -$this->maxEntries, null, true);
        }

        $_SESSION[$this->namespace] = $bucket;
    }

    public function get(string $id): ?StoredChallenge
    {
        $this->ensureSession();

        return StoredChallenge::fromArray($this->bucket()[$id] ?? null);
    }

    public function forget(string $id): void
    {
        $this->ensureSession();

        $bucket = $this->bucket();
        unset($bucket[$id]);
        $_SESSION[$this->namespace] = $bucket;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function bucket(): array
    {
        $bucket = $_SESSION[$this->namespace] ?? [];

        return \is_array($bucket) ? $bucket : [];
    }

    private function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (session_status() === PHP_SESSION_DISABLED) {
            throw new StorageException('PHP sessions are disabled.');
        }

        if (!$this->autoStart) {
            throw new StorageException('No active session. Call session_start() before using SessionStore.');
        }

        if (headers_sent($file, $line)) {
            throw new StorageException(sprintf('Cannot start session, headers already sent in %s:%d.', $file, $line));
        }

        if (!session_start()) {
            throw new StorageException('Unable to start the PHP session.');
        }
    }
}
