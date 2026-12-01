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

namespace Silarhi\PicassoBundle\Tests\Transformer;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Transformer\ImgixTransformer;

class ImgixTransformerTest extends TestCase
{
    public function testUrlGeneratesBasicUrl(): void
    {
        $transformer = new ImgixTransformer('https://my-source.imgix.net');
        $image = new Image(path: 'photos/photo.jpg');
        $transformation = new ImageTransformation(width: 300, format: 'webp');

        $url = $transformer->url($image, $transformation);

        self::assertStringStartsWith('https://my-source.imgix.net/photos/photo.jpg?', $url);
        self::assertStringContainsString('w=300', $url);
        self::assertStringContainsString('fm=webp', $url);
    }

    public function testAutoFormatLeavesTheFormatToImgix(): void
    {
        $transformer = new ImgixTransformer('https://my-source.imgix.net', autoFormat: true);

        self::assertTrue($transformer->negotiatesFormat());
        self::assertSame('https://my-source.imgix.net/photo.jpg?w=300&auto=format', $transformer->url(new Image(path: 'photo.jpg'), new ImageTransformation(width: 300)));
        self::assertSame('https://my-source.imgix.net/photo.jpg?w=300&fm=png', $transformer->url(new Image(path: 'photo.jpg'), new ImageTransformation(width: 300, format: 'png')), 'a format given wins');
    }

    public function testAutoFormatIsJoinedToAnAutoModifier(): void
    {
        $transformer = new ImgixTransformer('https://my-source.imgix.net', autoFormat: true);

        self::assertSame('https://my-source.imgix.net/photo.jpg?auto=format%2Ccompress', $transformer->url(new Image(path: 'photo.jpg'), new ImageTransformation(modifiers: ['auto' => 'compress'])));
    }

    public function testFormatIsNotNegotiatedByDefault(): void
    {
        $transformer = new ImgixTransformer('https://my-source.imgix.net');

        self::assertFalse($transformer->negotiatesFormat());
        self::assertSame('https://my-source.imgix.net/photo.jpg?w=300', $transformer->url(new Image(path: 'photo.jpg'), new ImageTransformation(width: 300)));
    }

    public function testUrlGeneratesSignedUrl(): void
    {
        $transformer = new ImgixTransformer('https://my-source.imgix.net', 'my-sign-key');
        $image = new Image(path: 'photo.jpg');
        $transformation = new ImageTransformation(width: 300);

        $url = $transformer->url($image, $transformation);

        self::assertStringContainsString('s=', $url);
    }

    public function testUrlSupportsHttpBaseUrl(): void
    {
        $transformer = new ImgixTransformer('http://my-source.imgix.net');
        $image = new Image(path: 'photo.jpg');
        $transformation = new ImageTransformation();

        $url = $transformer->url($image, $transformation);

        self::assertStringStartsWith('http://my-source.imgix.net/', $url);
    }

    public function testUrlMapsContainFitToClip(): void
    {
        $transformer = new ImgixTransformer('https://cdn.imgix.net');
        $image = new Image(path: 'photo.jpg');
        $transformation = new ImageTransformation(fit: 'contain');

        $url = $transformer->url($image, $transformation);

        self::assertStringContainsString('fit=clip', $url);
    }

    public function testUrlMapsCoverFitToCrop(): void
    {
        $transformer = new ImgixTransformer('https://cdn.imgix.net');
        $image = new Image(path: 'photo.jpg');
        $transformation = new ImageTransformation(fit: 'cover');

        $url = $transformer->url($image, $transformation);

        self::assertStringContainsString('fit=crop', $url);
    }

    /**
     * @param array<string, string> $expected
     */
    #[DataProvider('cropFits')]
    public function testUrlMapsGlideCropPositionsAndFocalPoints(string $fit, array $expected): void
    {
        $transformer = new ImgixTransformer('https://example.imgix.net');

        $url = $transformer->url(new Image(path: 'photo.jpg'), new ImageTransformation(width: 300, height: 300, fit: $fit));

        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);
        self::assertSame(['w' => '300', 'h' => '300', ...$expected], $query);
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function cropFits(): iterable
    {
        yield 'focal point' => ['crop-25-75', ['fit' => 'crop', 'crop' => 'focalpoint', 'fp-x' => '0.25', 'fp-y' => '0.75']];
        yield 'focal point on the edges' => ['crop-0-100', ['fit' => 'crop', 'crop' => 'focalpoint', 'fp-x' => '0', 'fp-y' => '1']];
        yield 'focal point with zoom' => ['crop-50-30-1.5', ['fit' => 'crop', 'crop' => 'focalpoint', 'fp-x' => '0.5', 'fp-y' => '0.3', 'fp-z' => '1.5']];
        yield 'corner' => ['crop-top-left', ['fit' => 'crop', 'crop' => 'top,left']];
        yield 'edge' => ['cover-bottom', ['fit' => 'crop', 'crop' => 'bottom']];
        yield 'center' => ['crop-center', ['fit' => 'crop']];
        yield 'unknown value' => ['crop-somewhere', ['fit' => 'crop-somewhere']];
    }

    public function testUrlMapsAllParams(): void
    {
        $transformer = new ImgixTransformer('https://cdn.imgix.net');
        $image = new Image(path: 'photo.jpg');
        $transformation = new ImageTransformation(
            width: 300,
            height: 200,
            format: 'avif',
            quality: 85,
            fit: 'fill',
            blur: 10,
            dpr: 2,
        );

        $url = $transformer->url($image, $transformation);

        self::assertStringContainsString('w=300', $url);
        self::assertStringContainsString('h=200', $url);
        self::assertStringContainsString('fm=avif', $url);
        self::assertStringContainsString('q=85', $url);
        self::assertStringContainsString('fit=fill', $url);
        self::assertStringContainsString('blur=10', $url);
        self::assertStringContainsString('dpr=2', $url);
    }

    public function testUrlStripsTrailingSlashFromBaseUrl(): void
    {
        $transformer = new ImgixTransformer('https://cdn.imgix.net/');
        $image = new Image(path: 'photo.jpg');
        $transformation = new ImageTransformation();

        $url = $transformer->url($image, $transformation);

        self::assertStringStartsWith('https://cdn.imgix.net/photo.jpg', $url);
    }
}
