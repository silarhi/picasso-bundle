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
use Silarhi\PicassoBundle\Exception\PlaceholderNotFoundException;
use Silarhi\PicassoBundle\Placeholder\PlaceholderInterface;
use Silarhi\PicassoBundle\Service\PlaceholderRegistry;
use Silarhi\PicassoBundle\Tests\Fixtures\ServiceLocator;

class PlaceholderRegistryTest extends TestCase
{
    public function testGetReturnsPlaceholder(): void
    {
        $placeholder = self::createStub(PlaceholderInterface::class);
        $container = new ServiceLocator(['blur' => static fn (): PlaceholderInterface => $placeholder]);

        $registry = new PlaceholderRegistry($container);

        self::assertSame($placeholder, $registry->get('blur'));
    }

    public function testHasReturnsTrueForKnownPlaceholder(): void
    {
        $container = new ServiceLocator(['blur' => static fn (): PlaceholderInterface => self::createStub(PlaceholderInterface::class)]);

        $registry = new PlaceholderRegistry($container);

        self::assertTrue($registry->has('blur'));
    }

    public function testHasReturnsFalseForUnknownPlaceholder(): void
    {
        $container = new ServiceLocator([]);

        $registry = new PlaceholderRegistry($container);

        self::assertFalse($registry->has('unknown'));
    }

    public function testGetThrowsForUnknownPlaceholder(): void
    {
        $container = new ServiceLocator([]);

        $registry = new PlaceholderRegistry($container);

        $this->expectException(PlaceholderNotFoundException::class);
        $this->expectExceptionMessage('Placeholder "unknown" not found.');
        $registry->get('unknown');
    }
}
