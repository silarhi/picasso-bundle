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

use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Loader\AssetMapperLoader;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\MappedAsset;
use Symfony\Component\AssetMapper\Path\PublicAssetsFilesystemInterface;

class AssetMapperLoaderTest extends TestCase
{
    public function testLoadsAMappedAsset(): void
    {
        $image = $this->loader()->load(new ImageReference('/images/photo.jpg'));

        self::assertSame('images/photo.jpg', $image->path);
        $stream = $image->resolveStream();
        self::assertIsResource($stream);
        self::assertSame(file_get_contents(__DIR__ . '/../Fixtures/photo.jpg'), stream_get_contents($stream));
    }

    public function testTheVersionChangesWithTheDigestOfTheAsset(): void
    {
        $image = $this->loader()->load(new ImageReference('images/photo.jpg'));

        self::assertSame(hash('xxh3', '/assets/images/photo-3f2a1c.jpg'), $image->version);
    }

    public function testReadsCompiledAssetsFromThePublicDirectory(): void
    {
        $assetMapper = self::createStub(AssetMapperInterface::class);
        $assetMapper->method('getPublicPath')->willReturnMap([['pixel.gif', '/pixel.gif']]);
        $publicAssets = self::createStub(PublicAssetsFilesystemInterface::class);
        $publicAssets->method('getDestinationPath')->willReturn(__DIR__ . '/../Fixtures');

        $image = (new AssetMapperLoader($assetMapper, $publicAssets))->load(new ImageReference('pixel.gif'));

        $stream = $image->resolveStream();
        self::assertIsResource($stream);
        self::assertSame(file_get_contents(__DIR__ . '/../Fixtures/pixel.gif'), stream_get_contents($stream));
        self::assertSame(hash('xxh3', '/pixel.gif'), $image->version);
    }

    public function testAMissingAssetHasNoStream(): void
    {
        $image = $this->loader()->load(new ImageReference('images/missing.jpg'));

        self::assertSame('images/missing.jpg', $image->path);
        self::assertNull($image->resolveStream());
        self::assertNull($image->version);
    }

    public function testServesFromItsSource(): void
    {
        self::assertTrue($this->loader()->getSource()->exists('images/photo.jpg'));
    }

    private function loader(): AssetMapperLoader
    {
        $assetMapper = self::createStub(AssetMapperInterface::class);
        $assetMapper->method('getAsset')->willReturnCallback(
            static fn (string $logicalPath): ?MappedAsset => 'images/photo.jpg' === $logicalPath
                ? new MappedAsset($logicalPath, __DIR__ . '/../Fixtures/photo.jpg')
                : null,
        );
        $assetMapper->method('getPublicPath')->willReturnCallback(
            static fn (string $logicalPath): ?string => 'images/photo.jpg' === $logicalPath ? '/assets/images/photo-3f2a1c.jpg' : null,
        );

        return new AssetMapperLoader($assetMapper);
    }
}
