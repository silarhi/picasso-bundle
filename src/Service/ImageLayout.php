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

namespace Silarhi\PicassoBundle\Service;

use function in_array;

use Silarhi\PicassoBundle\Exception\InvalidTransformationException;

use function sprintf;

/**
 * What a layout derives from the display dimensions: the sizes attribute, the widest srcset candidate and the inline
 * style of the <img>.
 *
 * - fixed: the image keeps its width and height (1x and 2x candidates, no sizes);
 * - constrained: the image shrinks with its container, never wider than its width;
 * - full-width: the image spans the viewport.
 *
 * @internal
 */
final class ImageLayout
{
    public const FIXED = 'fixed';
    public const CONSTRAINED = 'constrained';
    public const FULL_WIDTH = 'full-width';

    public const LAYOUTS = [self::FIXED, self::CONSTRAINED, self::FULL_WIDTH];

    /**
     * Fit values whose rendering keeps the source ratio inside the box, instead of filling it.
     */
    private const CONTAINED_FITS = ['contain', 'max'];

    /**
     * @throws InvalidTransformationException When the layout is unknown
     */
    public static function check(?string $layout): ?string
    {
        if (null !== $layout && !in_array($layout, self::LAYOUTS, true)) {
            throw new InvalidTransformationException(sprintf('Unknown layout "%s". Known layouts: "%s".', $layout, implode('", "', self::LAYOUTS)));
        }

        return $layout;
    }

    /**
     * The sizes attribute of the layout; null without a layout, for fixed images (1x and 2x candidates), or when the
     * width a constrained image needs is unknown.
     */
    public static function sizes(?string $layout, ?int $width): ?string
    {
        return match ($layout) {
            self::CONSTRAINED => null !== $width ? sprintf('(min-width: %1$dpx) %1$dpx, 100vw', $width) : null,
            self::FULL_WIDTH => '100vw',
            default => null,
        };
    }

    /**
     * The widest srcset candidate: twice the width of a constrained image, which never gets wider than its width.
     */
    public static function maxCandidateWidth(?string $layout, ?int $width): ?int
    {
        return self::CONSTRAINED === $layout && null !== $width ? $width * 2 : null;
    }

    /**
     * The inline style of the <img>. "height: auto" keeps the ratio of the width and height attributes when CSS
     * changes the width: browsers derive the aspect ratio from those attributes, and those of the <source> a <picture>
     * picks, so art direction keeps working.
     */
    public static function style(?string $layout, ?int $width, ?int $height, ?string $fit): ?string
    {
        return match ($layout) {
            self::FIXED => implode('', [
                null !== $width ? sprintf('width:%dpx;', $width) : '',
                null !== $height ? sprintf('height:%dpx;', $height) : '',
                // Only a box of both dimensions can differ from the image's own ratio
                null !== $width && null !== $height ? sprintf('object-fit:%s;', in_array($fit, self::CONTAINED_FITS, true) ? 'contain' : 'cover') : '',
            ]),
            self::CONSTRAINED => (null !== $width ? sprintf('max-width:%dpx;', $width) : '') . 'width:100%;height:auto;',
            self::FULL_WIDTH => 'width:100%;height:auto;',
            default => null,
        };
    }
}
