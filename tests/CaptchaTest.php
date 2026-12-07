<?php

declare(strict_types=1);

namespace Captcher\Tests;

use Captcher\Captcha;
use Captcher\CaptchaConfig;
use Captcher\Store\ArrayStore;
use Captcher\VerificationStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CaptchaTest extends TestCase
{
    private ArrayStore $store;
    private FrozenClock $clock;

    protected function setUp(): void
    {
        $this->store = new ArrayStore();
        $this->clock = new FrozenClock();
    }

    private function captcha(?CaptchaConfig $config = null, string $code = 'AB3CD7', ?string $secret = null): Captcha
    {
        return new Captcha(
            store: $this->store,
            config: $config ?? new CaptchaConfig(),
            generator: new FixedCodeGenerator($code),
            clock: $this->clock,
            secret: $secret,
        );
    }

    public function testGenerateProducesImageAndStoresHashedChallenge(): void
    {
        $challenge = $this->captcha()->generate();

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $challenge->id);
        self::assertSame('image/png', $challenge->mimeType());
        self::assertStringStartsWith("\x89PNG", $challenge->imageData());
        self::assertStringStartsWith('data:image/png;base64,', $challenge->dataUri());
        self::assertSame(1, $this->store->count());

        $stored = $this->store->get($challenge->id);
        self::assertNotNull($stored);
        self::assertStringNotContainsString('AB3CD7', $stored->hash);
    }

    public function testCorrectAnswerIsValidAndSingleUse(): void
    {
        $captcha = $this->captcha();
        $challenge = $captcha->generate();

        self::assertSame(VerificationStatus::Valid, $captcha->verify($challenge->id, 'AB3CD7')->status);
        self::assertSame(VerificationStatus::NotFound, $captcha->verify($challenge->id, 'AB3CD7')->status);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function equivalentAnswers(): iterable
    {
        yield 'lowercase' => ['ab3cd7'];
        yield 'mixed case' => ['aB3Cd7'];
        yield 'surrounding whitespace' => ['  AB3CD7  '];
        yield 'inner whitespace' => ['AB3 CD7'];
    }

    #[DataProvider('equivalentAnswers')]
    public function testAnswerNormalization(string $answer): void
    {
        $captcha = $this->captcha();

        self::assertTrue($captcha->validate($captcha->generate()->id, $answer));
    }

    public function testCaseSensitiveMode(): void
    {
        $captcha = $this->captcha(new CaptchaConfig(charset: 'abcdefghijkABCDEFGHIJK', caseSensitive: true), 'aBcDeF');

        self::assertFalse($captcha->validate($captcha->generate()->id, 'ABCDEF'));
        self::assertTrue($captcha->validate($captcha->generate()->id, 'aBcDeF'));
    }

    public function testWrongAnswerConsumesSingleUseChallenge(): void
    {
        $captcha = $this->captcha();
        $id = $captcha->generate()->id;

        $result = $captcha->verify($id, 'WRONG1');
        self::assertSame(VerificationStatus::Invalid, $result->status);
        self::assertSame(0, $result->remainingAttempts);
        self::assertTrue($result->requiresNewChallenge());

        // Even the right answer must not work after a failed attempt (no brute forcing one image).
        self::assertSame(VerificationStatus::NotFound, $captcha->verify($id, 'AB3CD7')->status);
    }

    public function testMultipleAttempts(): void
    {
        $captcha = $this->captcha(new CaptchaConfig(maxAttempts: 3));
        $id = $captcha->generate()->id;

        $first = $captcha->verify($id, 'WRONG1');
        self::assertSame(2, $first->remainingAttempts);
        self::assertFalse($first->requiresNewChallenge());

        self::assertSame(1, $captcha->verify($id, 'WRONG2')->remainingAttempts);
        self::assertTrue($captcha->validate($id, 'AB3CD7'));
    }

    public function testAttemptsAreExhausted(): void
    {
        $captcha = $this->captcha(new CaptchaConfig(maxAttempts: 2));
        $id = $captcha->generate()->id;

        $captcha->verify($id, 'WRONG1');
        $last = $captcha->verify($id, 'WRONG2');

        self::assertSame(0, $last->remainingAttempts);
        self::assertSame(VerificationStatus::NotFound, $captcha->verify($id, 'AB3CD7')->status);
    }

    public function testExpiredChallenge(): void
    {
        $captcha = $this->captcha(new CaptchaConfig(ttl: 60));
        $id = $captcha->generate()->id;

        $this->clock->advance(60);

        self::assertSame(VerificationStatus::Expired, $captcha->verify($id, 'AB3CD7')->status);
        self::assertSame(0, $this->store->count());
    }

    public function testNotYetExpiredChallenge(): void
    {
        $captcha = $this->captcha(new CaptchaConfig(ttl: 60));
        $id = $captcha->generate()->id;

        $this->clock->advance(59);

        self::assertTrue($captcha->validate($id, 'AB3CD7'));
    }

    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function missingInput(): iterable
    {
        yield 'null id' => [null, 'AB3CD7'];
        yield 'empty id' => ['', 'AB3CD7'];
        yield 'malformed id' => ['../../etc/passwd', 'AB3CD7'];
        yield 'null answer' => ['0123456789abcdef0123456789abcdef', null];
        yield 'blank answer' => ['0123456789abcdef0123456789abcdef', '   '];
        yield 'oversized answer' => ['0123456789abcdef0123456789abcdef', str_repeat('A', 65)];
    }

    #[DataProvider('missingInput')]
    public function testMissingInput(?string $id, ?string $answer): void
    {
        self::assertSame(VerificationStatus::Missing, $this->captcha()->verify($id, $answer)->status);
    }

    public function testEmptyAnswerDoesNotConsumeChallenge(): void
    {
        $captcha = $this->captcha();
        $id = $captcha->generate()->id;

        $captcha->verify($id, '');

        self::assertTrue($captcha->validate($id, 'AB3CD7'));
    }

    public function testUnknownIdIsNotFound(): void
    {
        self::assertSame(
            VerificationStatus::NotFound,
            $this->captcha()->verify(str_repeat('a', 32), 'AB3CD7')->status,
        );
    }

    public function testRefreshDiscardsPreviousChallenge(): void
    {
        $captcha = $this->captcha();
        $old = $captcha->generate();
        $new = $captcha->refresh($old->id);

        self::assertNotSame($old->id, $new->id);
        self::assertNull($this->store->get($old->id));
        self::assertTrue($captcha->validate($new->id, 'AB3CD7'));
    }

    public function testInvalidate(): void
    {
        $captcha = $this->captcha();
        $id = $captcha->generate()->id;

        $captcha->invalidate($id);

        self::assertFalse($captcha->validate($id, 'AB3CD7'));
    }

    public function testSecretChangesStoredHash(): void
    {
        $a = $this->captcha(secret: 'secret-a');
        $id = $a->generate()->id;
        $hashA = $this->store->get($id)?->hash;

        $b = $this->captcha(secret: 'secret-b');

        self::assertFalse($b->validate($id, 'AB3CD7'), 'Challenge hashed with another secret must not validate.');
        self::assertNotNull($hashA);
    }

    public function testJsonSerialization(): void
    {
        $challenge = $this->captcha()->generate();
        $json = json_decode((string) json_encode($challenge), true);

        self::assertIsArray($json);
        self::assertIsString($json['expires_at']);
        self::assertIsString($json['image']);
        self::assertSame($challenge->id, $json['id']);
        self::assertSame('2026-01-01T00:05:00+00:00', (new \DateTimeImmutable($json['expires_at']))->setTimezone(new \DateTimeZone('UTC'))->format(\DateTimeInterface::ATOM));
        self::assertStringStartsWith('data:image/png;base64,', $json['image']);
    }

    public function testHeadersDisableCaching(): void
    {
        $headers = $this->captcha()->generate()->headers();

        self::assertSame('image/png', $headers['Content-Type']);
        self::assertStringContainsString('no-store', $headers['Cache-Control']);
    }
}
