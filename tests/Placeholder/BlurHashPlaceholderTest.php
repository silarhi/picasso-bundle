<?php

declare(strict_types=1);

/*
 * This file is part of the Picasso Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\PicassoBundle\Tests\Placeholder;

use Imagine\Gd\Imagine;
use kornrunner\Blurhash\Blurhash;
use PHPUnit\Framework\Attributes\RequiresPhpunit;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Exception\ImageProcessingException;
use Silarhi\PicassoBundle\Exception\InvalidConfigurationException;
use Silarhi\PicassoBundle\Placeholder\BlurHashPlaceholder;
use Silarhi\PicassoBundle\Tests\Fixtures\HidesFromAutoloadingTrait;

use function strlen;

use Symfony\Component\Cache\Adapter\ArrayAdapter;

class BlurHashPlaceholderTest extends TestCase
{
    use HidesFromAutoloadingTrait;

    private Imagine $imagine;

    protected function setUp(): void
    {
        $this->imagine = new Imagine();
    }

    #[RunInSeparateProcess]
    #[RequiresPhpunit('>=12.0.0')]
    public function testGenerateRequiresKornrunnerBlurhash(): void
    {
        self::hideFromAutoloading(Blurhash::class);
        $placeholder = new BlurHashPlaceholder($this->imagine);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The "kornrunner/blurhash" package is required for the BlurHash placeholder. Install it with: composer require kornrunner/blurhash');

        // Checked before the image is read: no stream is needed
        $placeholder->generate(new Image(path: 'photo.jpg'), new ImageTransformation(width: 100, height: 75));
    }

    public function testGenerateReturnsDataUri(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 4, componentsY: 3, size: 32);

        $stream = $this->createTestImageStream(100, 75);
        $image = new Image(path: 'photo.jpg', stream: $stream);

        $result = $placeholder->generate($image, new ImageTransformation(width: 100, height: 75));

        self::assertStringStartsWith('data:image/png;base64,', $result);
        self::assertNotSame('data:image/png;base64,', $result);
    }

    public function testGenerateWithCustomComponents(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 2, componentsY: 2, size: 16);

        $stream = $this->createTestImageStream(50, 50);
        $image = new Image(path: 'photo.jpg', stream: $stream);

        $result = $placeholder->generate($image, new ImageTransformation(width: 50, height: 50));

        self::assertStringStartsWith('data:image/png;base64,', $result);
    }

    public function testGenerateWithLazyStream(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 4, componentsY: 3, size: 32);

        $stream = $this->createTestImageStream(80, 60);
        $image = new Image(path: 'photo.jpg', stream: static fn () => $stream);

        $result = $placeholder->generate($image, new ImageTransformation(width: 80, height: 60));

        self::assertStringStartsWith('data:image/png;base64,', $result);
    }

    public function testGenerateThrowsWithNullStream(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 4, componentsY: 3, size: 32);
        $image = new Image(path: 'photo.jpg');

        $this->expectException(ImageProcessingException::class);
        $this->expectExceptionMessage('image stream is not available');
        $placeholder->generate($image, new ImageTransformation(width: 100, height: 100));
    }

    public function testGenerateThrowsWithEmptyStream(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 4, componentsY: 3, size: 32);

        $stream = fopen('php://memory', 'r+');
        self::assertNotFalse($stream);
        $image = new Image(path: 'empty.jpg', stream: $stream);

        $this->expectException(ImageProcessingException::class);
        $this->expectExceptionMessage('Cannot read image stream for BlurHash encoding.');
        $placeholder->generate($image, new ImageTransformation(width: 100, height: 100));
    }

    public function testGenerateProducesValidPng(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 4, componentsY: 3, size: 8);

        $stream = $this->createTestImageStream(200, 100);
        $image = new Image(path: 'photo.jpg', stream: $stream);

        $result = $placeholder->generate($image, new ImageTransformation(width: 200, height: 100));

        $base64 = substr($result, strlen('data:image/png;base64,'));
        $binary = base64_decode($base64, true);
        self::assertNotFalse($binary);

        $gd = @imagecreatefromstring($binary);
        self::assertNotFalse($gd);
        // size=8, aspect 2:1 → 8×4
        self::assertSame(8, imagesx($gd));
        self::assertSame(4, imagesy($gd));
        imagedestroy($gd);
    }

    public function testGenerateWithLargeSourceImage(): void
    {
        $placeholder = new BlurHashPlaceholder($this->imagine, componentsX: 4, componentsY: 3, size: 32);

        // Create a larger image (200x150) to trigger internal downscale
        $stream = $this->createTestImageStream(200, 150);
        $image = new Image(path: 'photo.jpg', stream: $stream);

        $result = $placeholder->generate($image, new ImageTransformation(width: 200, height: 150));

        self::assertStringStartsWith('data:image/png;base64,', $result);
    }

    public function testGenerateWithCacheStoresAndReturnsResult(): void
    {
        $cache = new ArrayAdapter();
        $placeholder = new BlurHashPlaceholder($this->imagine, cache: $cache);

        $stream = $this->createTestImageStream(100, 75);
        $image = new Image(path: 'photo.jpg', stream: $stream);
        $transformation = new ImageTransformation(width: 100, height: 75);

        // First call: generates and caches
        $result = $placeholder->generate($image, $transformation);
        self::assertStringStartsWith('data:image/png;base64,', $result);

        // Second call with null stream: should return cached result
        $cachedImage = new Image(path: 'photo.jpg');
        $cached = $placeholder->generate($cachedImage, $transformation);
        self::assertSame($result, $cached);
    }

    public function testGenerateWithCacheKeepsEachVersionApart(): void
    {
        $cache = new ArrayAdapter();
        $placeholder = new BlurHashPlaceholder($this->imagine, cache: $cache);
        $transformation = new ImageTransformation(width: 100, height: 75);

        $placeholder->generate(new Image(path: 'photo.jpg', stream: $this->createTestImageStream(100, 75), version: 'a1'), $transformation);

        // The cached string of one version is never the placeholder of another
        $this->expectException(ImageProcessingException::class);
        $placeholder->generate(new Image(path: 'photo.jpg', version: 'b2'), $transformation);
    }

    public function testGenerateWithCacheButNoPathSkipsCache(): void
    {
        $cache = new ArrayAdapter();
        $placeholder = new BlurHashPlaceholder($this->imagine, cache: $cache);

        $stream = $this->createTestImageStream(100, 75);
        $image = new Image(stream: $stream);
        $transformation = new ImageTransformation(width: 100, height: 75);

        $result = $placeholder->generate($image, $transformation);
        self::assertStringStartsWith('data:image/png;base64,', $result);

        // Without path, cache is not used, so null stream throws
        $noCacheImage = new Image();
        $this->expectException(ImageProcessingException::class);
        $placeholder->generate($noCacheImage, $transformation);
    }

    /**
     * @param int<1, max> $width
     * @param int<1, max> $height
     *
     * @return resource
     */
    private function createTestImageStream(int $width, int $height)
    {
        $gd = imagecreatetruecolor($width, $height);
        self::assertNotFalse($gd);

        // Fill with a gradient for non-trivial blurhash
        for ($y = 0; $y < $height; ++$y) {
            for ($x = 0; $x < $width; ++$x) {
                /** @var int<0, 255> $r */
                $r = (int) (255 * $x / max(1, $width - 1));
                /** @var int<0, 255> $g */
                $g = (int) (255 * $y / max(1, $height - 1));
                $color = imagecolorallocate($gd, $r, $g, 128);
                self::assertNotFalse($color);
                imagesetpixel($gd, $x, $y, $color);
            }
        }

        $stream = fopen('php://temp', 'r+');
        self::assertNotFalse($stream);
        imagepng($gd, $stream);
        imagedestroy($gd);
        rewind($stream);

        return $stream;
    }
}
