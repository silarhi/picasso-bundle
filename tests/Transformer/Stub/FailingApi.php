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

use League\Glide\Api\ApiInterface;
use Throwable;

/**
 * A Glide API whose every render throws the given failure, as an image driver
 * failing on the source bytes would.
 */
final readonly class FailingApi implements ApiInterface
{
    public function __construct(private Throwable $failure)
    {
    }

    /**
     * @param array<mixed> $params
     */
    // mixed: Glide 2's interface leaves $source untyped, Glide 3 and 4 type it string
    public function run(mixed $source, array $params): string
    {
        throw $this->failure;
    }

    /**
     * Glide 3 and 4 only.
     *
     * @return list<string>
     */
    public function getApiParams(): array
    {
        return [];
    }
}
