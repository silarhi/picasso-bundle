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

namespace Silarhi\PicassoBundle\Tests\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Exception\InvalidTransformationException;
use Silarhi\PicassoBundle\Service\ImageLayout;

class ImageLayoutTest extends TestCase
{
    public function testUnknownLayoutFails(): void
    {
        $this->expectException(InvalidTransformationException::class);
        $this->expectExceptionMessage('Unknown layout "fluid". Known layouts: "fixed", "constrained", "full-width".');

        ImageLayout::check('fluid');
    }

    /**
     * @return iterable<string, array{string|null, int|null, string|null}>
     */
    public static function provideSizes(): iterable
    {
        yield 'no layout' => [null, 400, null];
        yield 'fixed: 1x and 2x candidates' => ['fixed', 400, null];
        yield 'constrained' => ['constrained', 400, '(min-width: 400px) 400px, 100vw'];
        yield 'constrained without width' => ['constrained', null, null];
        yield 'full-width' => ['full-width', 400, '100vw'];
    }

    #[DataProvider('provideSizes')]
    public function testSizes(?string $layout, ?int $width, ?string $sizes): void
    {
        self::assertSame($sizes, ImageLayout::sizes($layout, $width));
    }

    public function testOnlyAConstrainedImageCapsItsCandidates(): void
    {
        self::assertSame(800, ImageLayout::maxCandidateWidth('constrained', 400));
        self::assertNull(ImageLayout::maxCandidateWidth('constrained', null));
        self::assertNull(ImageLayout::maxCandidateWidth('full-width', 400));
        self::assertNull(ImageLayout::maxCandidateWidth('fixed', 400));
        self::assertNull(ImageLayout::maxCandidateWidth(null, 400));
    }

    /**
     * @return iterable<string, array{string|null, int|null, int|null, string|null, string|null}>
     */
    public static function provideStyles(): iterable
    {
        yield 'no layout' => [null, 400, 300, 'cover', null];
        yield 'fixed, cropped' => ['fixed', 400, 300, 'crop-50-50', 'width:400px;height:300px;object-fit:cover;'];
        yield 'fixed, contained' => ['fixed', 400, 300, 'contain', 'width:400px;height:300px;object-fit:contain;'];
        yield 'fixed, width only' => ['fixed', 400, null, 'contain', 'width:400px;'];
        yield 'constrained' => ['constrained', 400, 300, 'cover', 'max-width:400px;width:100%;height:auto;'];
        yield 'constrained without width' => ['constrained', null, null, 'cover', 'width:100%;height:auto;'];
        yield 'full-width' => ['full-width', 400, 300, 'cover', 'width:100%;height:auto;'];
    }

    #[DataProvider('provideStyles')]
    public function testStyle(?string $layout, ?int $width, ?int $height, ?string $fit, ?string $style): void
    {
        self::assertSame($style, ImageLayout::style($layout, $width, $height, $fit));
    }
}
