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

namespace Silarhi\PicassoBundle\Dto;

use Closure;
use Throwable;

final readonly class Image
{
    /**
     * @param string|null $loader  Name of the loader that loaded the image, set when another loader (e.g. a chain)
     *                             delegated to it. Generated URLs name this loader instead of the requested one.
     * @param string|null $version Version of the original, set by its loader (the digest of an AssetMapper asset,
     *                             the query string of a build manifest's public path): a token safe in URLs and file
     *                             names. Variant URLs and caches include it, so a new version gets new variants under
     *                             the same path.
     */
    public function __construct(
        public ?string $path = null,
        /** @var (Closure(): (resource|null))|resource|null */
        public mixed $stream = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $mimeType = null,
        public ?string $loader = null,
        public ?string $version = null,
    ) {
    }

    /**
     * Resolves the stream: invokes lazy closures and catches errors gracefully.
     *
     * @return resource|null
     */
    public function resolveStream()
    {
        try {
            return $this->stream instanceof Closure ? ($this->stream)() : $this->stream;
        } catch (Throwable) {
            return null;
        }
    }
}
