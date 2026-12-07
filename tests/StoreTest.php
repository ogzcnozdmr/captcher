<?php

declare(strict_types=1);

namespace Captcher\Tests;

use Captcher\Store\Psr16Store;
use Captcher\Store\SessionStore;
use Captcher\Store\StoredChallenge;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

final class StoreTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testSessionStoreRoundTripAndEviction(): void
    {
        ini_set('session.use_cookies', '0');
        ini_set('session.save_path', sys_get_temp_dir());
        session_start();

        $store = new SessionStore(maxEntries: 3);
        $future = time() + 300;

        foreach (['a', 'b', 'c', 'd'] as $id) {
            $store->put($id, new StoredChallenge('hash-' . $id, $future), 300);
        }

        self::assertNull($store->get('a'), 'Oldest entry should be evicted.');
        self::assertSame('hash-d', $store->get('d')?->hash);

        $store->forget('d');
        self::assertNull($store->get('d'));
    }

    #[RunInSeparateProcess]
    public function testSessionStorePrunesExpiredEntries(): void
    {
        ini_set('session.use_cookies', '0');
        ini_set('session.save_path', sys_get_temp_dir());
        session_start();

        $store = new SessionStore();
        $store->put('old', new StoredChallenge('h', time() - 1), 1);
        $store->put('new', new StoredChallenge('h', time() + 60), 60);

        $bucket = $_SESSION['_captcher'];
        self::assertIsArray($bucket);
        self::assertArrayNotHasKey('old', $bucket);
        self::assertArrayHasKey('new', $bucket);
    }

    public function testPsr16Store(): void
    {
        $cache = new class () implements CacheInterface {
            /** @var array<string, mixed> */
            public array $data = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->data[$key] ?? $default;
            }

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                $this->data[$key] = $value;

                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->data[$key]);

                return true;
            }

            public function clear(): bool
            {
                $this->data = [];

                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                return [];
            }

            /** @param iterable<mixed> $values */
            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                return true;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                return true;
            }

            public function has(string $key): bool
            {
                return isset($this->data[$key]);
            }
        };

        $store = new Psr16Store($cache, 'cp_');
        $store->put('abc123', new StoredChallenge('h', 10, 2), 60);

        self::assertArrayHasKey('cp_abc123', $cache->data);
        self::assertSame(2, $store->get('abc123')?->attempts);

        $store->forget('abc123');
        self::assertNull($store->get('abc123'));
    }

    public function testStoredChallengeRejectsMalformedData(): void
    {
        self::assertNull(StoredChallenge::fromArray('garbage'));
        self::assertNull(StoredChallenge::fromArray(['h' => 1, 'e' => 'x']));
    }
}
