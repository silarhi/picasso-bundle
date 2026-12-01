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

/**
 * A transformer whose service can pick the output format from the request (its Accept header), like Imgix's
 * auto=format: an image then needs one srcset in no format rather than a <source> per format.
 */
interface FormatNegotiatingTransformerInterface extends ImageTransformerInterface
{
    /**
     * Whether url() leaves the output format to the service when the transformation has no format. When true, images
     * rendered with no formats of their own (option or preset) get a plain <img>, the configured formats being ignored.
     */
    public function negotiatesFormat(): bool;
}
