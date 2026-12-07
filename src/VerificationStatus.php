<?php

declare(strict_types=1);

namespace Captcher;

enum VerificationStatus: string
{
    /** The answer matched. */
    case Valid = 'valid';

    /** The answer did not match. See {@see VerificationResult::$remainingAttempts}. */
    case Invalid = 'invalid';

    /** The answer or challenge id was empty / malformed. */
    case Missing = 'missing';

    /** No challenge exists for the id (never issued, already used, or evicted). */
    case NotFound = 'not_found';

    /** The challenge existed but its TTL has passed. */
    case Expired = 'expired';

    public function isValid(): bool
    {
        return $this === self::Valid;
    }
}
