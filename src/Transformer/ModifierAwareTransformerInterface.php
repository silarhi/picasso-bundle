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

namespace Silarhi\PicassoBundle\Transformer;

use Silarhi\PicassoBundle\Exception\InvalidTransformationException;

/**
 * A transformer able to check modifiers without being built: the bundle checks those of each preset when the container
 * is compiled, rather than on the first page rendering the preset. url() should apply the same checks.
 */
interface ModifierAwareTransformerInterface extends ImageTransformerInterface
{
    /**
     * @param array<string, int|string> $modifiers Modifiers in Glide's vocabulary
     * @param array<string, mixed>      $options   Attributes of the transformer's "picasso.transformer" tag, e.g. Glide's
     *                                             "watermarks" and "public_cache" flags
     *
     * @throws InvalidTransformationException When the transformer cannot apply a modifier
     */
    public static function checkModifiers(array $modifiers, array $options = []): void;
}
