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

namespace Silarhi\PicassoBundle\Tests\Transformer\Stub;

use Exception;

/**
 * Stands in for php-vips' Jcupitt\Vips\Exception, aliased to that name, where
 * php-vips is not installed (it needs ext-ffi and libvips, absent from CI).
 */
final class VipsException extends Exception
{
}
