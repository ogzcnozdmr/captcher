<?php

declare(strict_types=1);

namespace Captcher\Exception;

final class InvalidConfigurationException extends \InvalidArgumentException implements CaptchaException
{
}
