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

namespace Silarhi\PicassoBundle\Tests\Loader;

use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Exception\InvalidMetadataException;
use Silarhi\PicassoBundle\Loader\FlysystemRegistry;
use Silarhi\PicassoBundle\Tests\Fixtures\ServiceLocator;

class FlysystemRegistryTest extends TestCase
{
    public function testGetReturnsStorage(): void
    {
        $storage = self::createStub(FilesystemOperator::class);
        $container = new ServiceLocator(['default' => static fn (): FilesystemOperator => $storage]);

        $registry = new FlysystemRegistry($container);

        self::assertSame($storage, $registry->get('default'));
    }

    public function testGetThrowsForUnknownStorage(): void
    {
        $container = new ServiceLocator([]);

        $registry = new FlysystemRegistry($container);

        $this->expectException(InvalidMetadataException::class);
        $this->expectExceptionMessage('Flysystem storage "unknown" is not registered.');
        $registry->get('unknown');
    }

    public function testHasReturnsTrueForKnownStorage(): void
    {
        $container = new ServiceLocator(['default' => static fn (): FilesystemOperator => self::createStub(FilesystemOperator::class)]);

        $registry = new FlysystemRegistry($container);

        self::assertTrue($registry->has('default'));
    }

    public function testHasReturnsFalseForUnknownStorage(): void
    {
        $container = new ServiceLocator([]);

        $registry = new FlysystemRegistry($container);

        self::assertFalse($registry->has('unknown'));
    }
}
