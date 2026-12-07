<?php

declare(strict_types=1);

namespace Captcher\Tests;

use Captcher\CaptchaConfig;
use Captcher\Generator\RandomCodeGenerator;
use PHPUnit\Framework\TestCase;

final class RandomCodeGeneratorTest extends TestCase
{
    public function testLengthAndCharset(): void
    {
        $generator = new RandomCodeGenerator();

        for ($i = 0; $i < 200; $i++) {
            $code = $generator->generate(6, CaptchaConfig::DEFAULT_CHARSET);
            self::assertSame(6, \strlen($code));
            self::assertMatchesRegularExpression('/^[' . CaptchaConfig::DEFAULT_CHARSET . ']+$/', $code);
        }
    }

    public function testMultibyteCharset(): void
    {
        $code = (new RandomCodeGenerator())->generate(5, 'ÇĞİÖŞÜçğöşü');

        self::assertSame(5, mb_strlen($code));
    }

    public function testCodesAreNotRepeated(): void
    {
        $generator = new RandomCodeGenerator();
        $codes = [];
        for ($i = 0; $i < 500; $i++) {
            $codes[] = $generator->generate(6, CaptchaConfig::DEFAULT_CHARSET);
        }

        self::assertGreaterThan(495, \count(array_unique($codes)));
    }
}
