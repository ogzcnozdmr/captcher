<?php

declare(strict_types=1);

namespace Captcher;

use Captcher\Generator\CodeGeneratorInterface;
use Captcher\Generator\RandomCodeGenerator;
use Captcher\Renderer\GdRenderer;
use Captcher\Renderer\RendererInterface;
use Captcher\Store\SessionStore;
use Captcher\Store\StoredChallenge;
use Captcher\Store\StoreInterface;
use Psr\Clock\ClockInterface;

/**
 * Entry point: issues challenges and verifies answers.
 *
 * Security properties:
 *  - codes come from a CSPRNG;
 *  - only an HMAC of the answer is stored, bound to the challenge id (and an optional app secret);
 *  - comparison is constant-time;
 *  - challenges expire and are destroyed on success, expiry or when attempts are exhausted,
 *    so a solved image can never be replayed.
 */
final class Captcha
{
    private const ID_BYTES = 16;

    private readonly RendererInterface $renderer;
    private readonly CodeGeneratorInterface $generator;
    private readonly ClockInterface $clock;

    /**
     * @param string|null $secret Application secret mixed into stored hashes. Strongly recommended when
     *                            the store is shared (Redis, Memcached...) so that read access to the
     *                            store does not reveal answers.
     */
    public function __construct(
        private readonly StoreInterface $store = new SessionStore(),
        private readonly CaptchaConfig $config = new CaptchaConfig(),
        ?RendererInterface $renderer = null,
        ?CodeGeneratorInterface $generator = null,
        ?ClockInterface $clock = null,
        #[\SensitiveParameter] private readonly ?string $secret = null,
    ) {
        $this->renderer = $renderer ?? new GdRenderer();
        $this->generator = $generator ?? new RandomCodeGenerator();
        $this->clock = $clock ?? new SystemClock();
    }

    public function config(): CaptchaConfig
    {
        return $this->config;
    }

    /**
     * Creates, stores and renders a new challenge.
     */
    public function generate(): Challenge
    {
        $id = bin2hex(random_bytes(self::ID_BYTES));
        $code = $this->generator->generate($this->config->length, $this->config->charset);
        $expiresAt = $this->clock->now()->modify(sprintf('+%d seconds', $this->config->ttl));

        $image = $this->renderer->render($code);

        $this->store->put(
            $id,
            new StoredChallenge($this->hash($id, $code), $expiresAt->getTimestamp()),
            $this->config->ttl,
        );

        return new Challenge($id, $image, $expiresAt);
    }

    /**
     * Discards a previous challenge (if any) and issues a new one — use for "reload image" buttons.
     */
    public function refresh(?string $previousId = null): Challenge
    {
        if ($previousId !== null && $this->isWellFormedId($previousId)) {
            $this->store->forget($previousId);
        }

        return $this->generate();
    }

    /**
     * Checks an answer and returns a detailed result.
     */
    public function verify(?string $id, ?string $answer): VerificationResult
    {
        if ($id === null || !$this->isWellFormedId($id)) {
            return new VerificationResult(VerificationStatus::Missing);
        }

        $answer = $this->normalize($answer ?? '');
        if ($answer === '' || mb_strlen($answer) > 64) {
            return new VerificationResult(VerificationStatus::Missing);
        }

        $stored = $this->store->get($id);
        if ($stored === null) {
            return new VerificationResult(VerificationStatus::NotFound);
        }

        if ($stored->isExpired($this->clock->now()->getTimestamp())) {
            $this->store->forget($id);

            return new VerificationResult(VerificationStatus::Expired);
        }

        if (hash_equals($stored->hash, $this->hash($id, $answer))) {
            $this->store->forget($id);

            return new VerificationResult(VerificationStatus::Valid);
        }

        $stored = $stored->withAttempt();
        $remaining = max(0, $this->config->maxAttempts - $stored->attempts);

        if ($remaining === 0) {
            $this->store->forget($id);
        } else {
            $ttl = max(1, $stored->expiresAt - $this->clock->now()->getTimestamp());
            $this->store->put($id, $stored, $ttl);
        }

        return new VerificationResult(VerificationStatus::Invalid, $remaining);
    }

    /**
     * Convenience wrapper around {@see verify()}.
     */
    public function validate(?string $id, ?string $answer): bool
    {
        return $this->verify($id, $answer)->isValid();
    }

    /**
     * Removes a challenge without verifying it.
     */
    public function invalidate(string $id): void
    {
        if ($this->isWellFormedId($id)) {
            $this->store->forget($id);
        }
    }

    private function hash(string $id, string $code): string
    {
        return hash_hmac('sha256', $this->normalize($code), $id . "\0" . ($this->secret ?? ''));
    }

    private function normalize(string $value): string
    {
        if ($this->config->ignoreWhitespace) {
            $value = (string) preg_replace('/\s+/u', '', $value);
        } else {
            $value = trim($value);
        }

        return $this->config->caseSensitive ? $value : mb_strtoupper($value, 'UTF-8');
    }

    private function isWellFormedId(string $id): bool
    {
        return \strlen($id) === self::ID_BYTES * 2 && ctype_xdigit($id);
    }
}
