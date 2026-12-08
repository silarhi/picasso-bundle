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

use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Exception\TransformerNotFoundException;
use Silarhi\PicassoBundle\Service\TransformerRegistry;
use Silarhi\PicassoBundle\Tests\Fixtures\ServiceLocator;
use Silarhi\PicassoBundle\Transformer\ImageTransformerInterface;

class TransformerRegistryTest extends TestCase
{
    public function testGetReturnsTransformer(): void
    {
        $transformer = self::createStub(ImageTransformerInterface::class);
        $container = new ServiceLocator(['glide' => static fn (): ImageTransformerInterface => $transformer]);

        $registry = new TransformerRegistry($container);

        self::assertSame($transformer, $registry->get('glide'));
    }

    public function testHasReturnsTrueForKnownTransformer(): void
    {
        $container = new ServiceLocator(['glide' => static fn (): ImageTransformerInterface => self::createStub(ImageTransformerInterface::class)]);

        $registry = new TransformerRegistry($container);

        self::assertTrue($registry->has('glide'));
    }

    public function testHasReturnsFalseForUnknownTransformer(): void
    {
        $container = new ServiceLocator([]);

        $registry = new TransformerRegistry($container);

        self::assertFalse($registry->has('unknown'));
    }

    public function testGetThrowsForUnknownTransformer(): void
    {
        $container = new ServiceLocator([]);

        $registry = new TransformerRegistry($container);

        $this->expectException(TransformerNotFoundException::class);
        $this->expectExceptionMessage('Transformer "unknown" not found.');
        $registry->get('unknown');
    }
}
