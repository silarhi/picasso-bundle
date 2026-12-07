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

namespace Silarhi\PicassoBundle\Tests\Functional\Stub;

use Silarhi\PicassoBundle\Service\ImageHelper;
use Silarhi\PicassoBundle\Service\MetadataGuesser;

/**
 * An application service autowired by the concrete classes rather than their interfaces.
 */
final readonly class ConcreteServicesConsumer
{
    public function __construct(
        public ImageHelper $imageHelper,
        public MetadataGuesser $metadataGuesser,
    ) {
    }
}
