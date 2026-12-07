<?php

declare(strict_types=1);

namespace Captcher;

final class VerificationResult
{
    public function __construct(
        public readonly VerificationStatus $status,
        public readonly int $remainingAttempts = 0,
    ) {
    }

    public function isValid(): bool
    {
        return $this->status->isValid();
    }

    /**
     * Whether the client must fetch a new challenge before answering again
     * (the old one is gone: used, expired, unknown or out of attempts).
     */
    public function requiresNewChallenge(): bool
    {
        return match ($this->status) {
            VerificationStatus::Valid => false,
            VerificationStatus::Invalid => $this->remainingAttempts === 0,
            default => true,
        };
    }
}
