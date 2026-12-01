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

namespace Silarhi\PicassoBundle\Tests\Fixtures;

use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Exception\InvalidTransformationException;
use Silarhi\PicassoBundle\Transformer\ModifierAwareTransformerInterface;

use function sprintf;

/**
 * A custom transformer only knowing the "sharp" modifier.
 */
final class StrictTransformer implements ModifierAwareTransformerInterface
{
    public static function checkModifiers(array $modifiers, array $options = []): void
    {
        foreach (array_keys($modifiers) as $key) {
            if ('sharp' !== $key) {
                throw new InvalidTransformationException(sprintf('Unknown modifier "%s".', $key));
            }
        }
    }

    public function url(Image $image, ImageTransformation $transformation, array $context = []): string
    {
        self::checkModifiers($transformation->modifiers);

        return '/' . $image->path;
    }
}
