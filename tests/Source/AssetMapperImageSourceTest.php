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

namespace Silarhi\PicassoBundle\Tests\Source;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Exception\ImageNotFoundException;
use Silarhi\PicassoBundle\Source\AssetMapperImageSource;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\MappedAsset;
use Symfony\Component\Filesystem\Filesystem;

class AssetMapperImageSourceTest extends TestCase
{
    private const PHOTO = __DIR__ . '/../Fixtures/photo.jpg';

    private const PIXEL = __DIR__ . '/../Fixtures/pixel.gif';

    private ?string $public = null;

    protected function tearDown(): void
    {
        if (null !== $this->public) {
            (new Filesystem())->remove($this->public);
        }
    }

    public function testFindsAMappedAssetByItsLogicalPath(): void
    {
        $source = new AssetMapperImageSource($this->assetMapper());

        self::assertTrue($source->exists('images/photo.jpg'));
        self::assertTrue($source->exists('/images/photo.jpg'));
        self::assertFalse($source->exists('images/missing.jpg'));
    }

    public function testReadsTheAssetSourceFile(): void
    {
        $stream = (new AssetMapperImageSource($this->assetMapper()))->readStream('images/photo.jpg');

        self::assertSame(file_get_contents(self::PHOTO), stream_get_contents($stream));
        fclose($stream);
    }

    public function testReadingAMissingAssetThrows(): void
    {
        $this->expectException(ImageNotFoundException::class);
        $this->expectExceptionMessage('Image "images/missing.jpg" not found.');

        (new AssetMapperImageSource($this->assetMapper()))->readStream('images/missing.jpg');
    }

    public function testReadingAnAssetWhoseSourceFileIsGoneThrows(): void
    {
        // The asset is still mapped (e.g. a stale compiled manifest), but its source file was removed
        $assetMapper = self::createStub(AssetMapperInterface::class);
        $assetMapper->method('getAsset')->willReturn(new MappedAsset('images/gone.jpg', __DIR__ . '/../Fixtures/gone.jpg'));

        $this->expectException(ImageNotFoundException::class);
        $this->expectExceptionMessage('Image "images/gone.jpg" could not be opened.');

        (new AssetMapperImageSource($assetMapper))->readStream('images/gone.jpg');
    }

    public function testReadsTheCompiledCopyWhenTheSourcesAreNotDeployed(): void
    {
        $assetMapper = $this->createMock(AssetMapperInterface::class);
        $assetMapper->method('getPublicPath')->willReturnMap([['images/hero.gif', '/assets/images/hero-7d9e1b2c.gif']]);
        $assetMapper->expects(self::never())->method('getAsset');
        $source = new AssetMapperImageSource($assetMapper, $this->publicDirectory());

        self::assertTrue($source->exists('images/hero.gif'));
        $stream = $source->readStream('images/hero.gif');
        self::assertSame(file_get_contents(self::PIXEL), stream_get_contents($stream));
        fclose($stream);
    }

    public function testReadsTheSourceFileWhenTheAssetsAreNotCompiled(): void
    {
        // Without a compiled manifest, AssetMapper gives the public path of the asset, which is not written yet
        $assetMapper = self::createStub(AssetMapperInterface::class);
        $assetMapper->method('getPublicPath')->willReturn('/assets/images/photo-3f2a1c.jpg');
        $assetMapper->method('getAsset')->willReturn(new MappedAsset('images/photo.jpg', self::PHOTO));
        $source = new AssetMapperImageSource($assetMapper, $this->publicDirectory());

        self::assertTrue($source->exists('images/photo.jpg'));
        $stream = $source->readStream('images/photo.jpg');
        self::assertSame(file_get_contents(self::PHOTO), stream_get_contents($stream));
        fclose($stream);
    }

    public function testAnAssetNeitherCompiledNorMappedIsMissing(): void
    {
        $source = new AssetMapperImageSource(self::createStub(AssetMapperInterface::class), $this->publicDirectory());

        self::assertFalse($source->exists('images/missing.gif'));
        $this->expectException(ImageNotFoundException::class);
        $source->readStream('images/missing.gif');
    }

    public function testTheVersionIsAHashOfThePublicPath(): void
    {
        $assetMapper = self::createStub(AssetMapperInterface::class);
        $assetMapper->method('getPublicPath')->willReturnMap([['images/hero.gif', '/assets/images/hero-7d9e1b2c.gif']]);
        $source = new AssetMapperImageSource($assetMapper);

        self::assertSame(hash('xxh3', '/assets/images/hero-7d9e1b2c.gif'), $source->version('/images/hero.gif'));
        self::assertNull($source->version('images/missing.gif'));
    }

    #[DataProvider('unsafePaths')]
    public function testUnsafePathsAreMissingWithoutAskingAssetMapper(string $path): void
    {
        $assetMapper = $this->createMock(AssetMapperInterface::class);
        $assetMapper->expects(self::never())->method('getAsset');
        $assetMapper->expects(self::never())->method('getPublicPath');

        $source = new AssetMapperImageSource($assetMapper, $this->publicDirectory());

        self::assertFalse($source->exists($path));
        self::assertNull($source->version($path));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafePaths(): iterable
    {
        yield 'empty' => [''];
        yield 'root' => ['/'];
        yield 'parent directory' => ['images/../../.env'];
        yield 'leading parent directory' => ['../.env'];
        yield 'backslashes' => ['images\\..\\..\\.env'];
        yield 'null byte' => ["images/photo.jpg\0.png"];
    }

    /**
     * A public directory holding the compiled copy of "images/hero.gif".
     */
    private function publicDirectory(): string
    {
        $this->public ??= sys_get_temp_dir() . '/picasso-asset-mapper-' . bin2hex(random_bytes(4));
        (new Filesystem())->copy(self::PIXEL, $this->public . '/assets/images/hero-7d9e1b2c.gif');

        return $this->public;
    }

    private function assetMapper(): AssetMapperInterface
    {
        $assetMapper = self::createStub(AssetMapperInterface::class);
        $assetMapper->method('getAsset')->willReturnCallback(
            static fn (string $logicalPath): ?MappedAsset => 'images/photo.jpg' === $logicalPath
                ? new MappedAsset($logicalPath, self::PHOTO)
                : null,
        );

        return $assetMapper;
    }
}
