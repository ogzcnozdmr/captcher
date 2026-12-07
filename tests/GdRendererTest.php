<?php

declare(strict_types=1);

namespace Captcher\Tests;

use Captcher\Exception\InvalidConfigurationException;
use Captcher\Exception\RenderingException;
use Captcher\Renderer\Color;
use Captcher\Renderer\GdRenderer;
use Captcher\Renderer\ImageFormat;
use Captcher\Renderer\ImageOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GdRendererTest extends TestCase
{
    /**
     * @return iterable<string, array{ImageFormat}>
     */
    public static function formats(): iterable
    {
        foreach (ImageFormat::cases() as $format) {
            yield $format->name => [$format];
        }
    }

    #[DataProvider('formats')]
    public function testRendersEachFormatWithRequestedSize(ImageFormat $format): void
    {
        if (!$format->isSupported()) {
            self::markTestSkipped($format->name . ' is not supported by this GD build.');
        }

        $image = (new GdRenderer(new ImageOptions(width: 300, height: 90, format: $format)))->render('XK7P2M');

        self::assertSame($format->mimeType(), $image->mimeType);
        $info = getimagesizefromstring($image->data);
        self::assertIsArray($info);
        self::assertSame([300, 90], [$info[0], $info[1]]);
        self::assertSame($format->mimeType(), $info['mime']);
    }

    public function testRendersMultibyteAndTransparentImage(): void
    {
        $image = (new GdRenderer(new ImageOptions(transparent: true)))->render('ĞÜŞİÖÇ');

        self::assertNotFalse(imagecreatefromstring($image->data));
    }

    public function testOutputIsRandomized(): void
    {
        $renderer = new GdRenderer();

        self::assertNotSame($renderer->render('ABCDEF')->data, $renderer->render('ABCDEF')->data);
    }

    public function testRejectsEmptyCode(): void
    {
        $this->expectException(RenderingException::class);
        (new GdRenderer())->render('');
    }

    public function testRejectsMissingFont(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        new ImageOptions(fonts: ['/does/not/exist.ttf']);
    }

    public function testRejectsTransparentJpeg(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        new ImageOptions(format: ImageFormat::Jpeg, transparent: true);
    }

    public function testColorParsing(): void
    {
        self::assertSame('#ffaa00', Color::fromHex('#fa0')->toHex());
        self::assertSame('#123456', Color::fromHex('123456')->toHex());

        $this->expectException(InvalidConfigurationException::class);
        Color::fromHex('#zzzzzz');
    }
}
