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

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Loader\FilesystemLoader;

class FilesystemLoaderTest extends TestCase
{
    private static string $fixturesDir;

    public static function setUpBeforeClass(): void
    {
        self::$fixturesDir = __DIR__ . '/../Fixtures';
    }

    public function testLoadStripsLeadingSlash(): void
    {
        $loader = new FilesystemLoader('/tmp/nonexistent');
        $image = $loader->load(new ImageReference('/uploads/photo.jpg'));

        self::assertSame('uploads/photo.jpg', $image->path);
    }

    #[DataProvider('provideAssetUrlPaths')]
    public function testLoadIgnoresTheQueryStringAndFragmentOfAnAssetUrl(string $path): void
    {
        $loader = new FilesystemLoader(self::$fixturesDir);
        $image = $loader->load(new ImageReference($path));

        self::assertSame('pixel.gif', $image->path);
        self::assertInstanceOf(Closure::class, $image->stream);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAssetUrlPaths(): iterable
    {
        yield 'manifest version' => ['/pixel.gif?d12f1ae5'];
        yield 'static version' => ['/pixel.gif?v=3'];
        yield 'fragment' => ['/pixel.gif#top'];
        yield 'query and fragment' => ['pixel.gif?v=3#top'];
        yield 'empty query' => ['pixel.gif?'];
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideVersions(): iterable
    {
        yield 'no query' => ['pixel.gif', null];
        yield 'manifest hash' => ['/pixel.gif?d12f1ae5', 'd12f1ae5'];
        yield 'dotted token' => ['pixel.gif?1.2.3', '1.2.3'];
        yield 'lone v param' => ['pixel.gif?v=3', '3'];
        yield 'lone v param that is not a token, hashed' => ['pixel.gif?v=.3', hash('xxh3', 'v=.3')];
        yield 'other lone param, hashed' => ['pixel.gif?version=3', hash('xxh3', 'version=3')];
        yield 'v among other params, hashed sorted' => ['pixel.gif?v=3&lang=fr', hash('xxh3', 'lang=fr&v=3')];
        yield 'params, hashed sorted' => ['pixel.gif?b=2&a=1', hash('xxh3', 'a=1&b=2')];
        yield 'empty params dropped' => ['pixel.gif?b=2&&a=1&', hash('xxh3', 'a=1&b=2')];
        yield 'only empty params' => ['pixel.gif?&&', null];
        yield 'leading dot, hashed' => ['pixel.gif?.hidden', hash('xxh3', '.hidden')];
        yield 'fragment only' => ['pixel.gif#top', null];
        yield 'fragment after the query' => ['pixel.gif?d12f1ae5#top', 'd12f1ae5'];
        yield 'empty query' => ['pixel.gif?', null];
        yield 'empty query and fragment' => ['pixel.gif?#top', null];
    }

    #[DataProvider('provideVersions')]
    public function testLoadTakesTheVersionFromTheQueryString(string $path, ?string $version): void
    {
        $image = (new FilesystemLoader(self::$fixturesDir))->load(new ImageReference($path));

        self::assertSame($version, $image->version);
    }

    public function testTheOrderOfTheParamsDoesNotChangeTheVersion(): void
    {
        $loader = new FilesystemLoader(self::$fixturesDir);

        self::assertSame(
            $loader->load(new ImageReference('pixel.gif?a=1&b=2'))->version,
            $loader->load(new ImageReference('pixel.gif?b=2&a=1'))->version,
        );
    }

    public function testLoadNonExistentFileHasNullStream(): void
    {
        $loader = new FilesystemLoader('/tmp/nonexistent');
        $image = $loader->load(new ImageReference('missing.jpg'));

        self::assertSame('missing.jpg', $image->path);
        self::assertNull($image->stream);
    }

    public function testLoadDoesNotResolvePathsOutsideTheBaseDirectory(): void
    {
        $loader = new FilesystemLoader(self::$fixturesDir . '/Entity');
        $image = $loader->load(new ImageReference('../photo.jpg'));

        self::assertNull($image->stream);
    }

    public function testGetSourceReadsTheConfiguredDirectory(): void
    {
        $source = (new FilesystemLoader('/var/www/uploads/'))->getSource();

        self::assertSame('/var/www/uploads', $source->getRoot());
    }

    public function testLoadWithNullPath(): void
    {
        $loader = new FilesystemLoader('/tmp');
        $image = $loader->load(new ImageReference());

        self::assertSame('', $image->path);
    }

    public function testLoadExistingFileHasLazyStream(): void
    {
        $loader = new FilesystemLoader(self::$fixturesDir);
        $image = $loader->load(new ImageReference('test.txt'));

        self::assertSame('test.txt', $image->path);
        self::assertInstanceOf(Closure::class, $image->stream);
        $stream = ($image->stream)();
        self::assertIsResource($stream);
    }

    public function testLoadDoesNotReturnDimensionsDirectly(): void
    {
        $loader = new FilesystemLoader(self::$fixturesDir);
        $image = $loader->load(new ImageReference('pixel.gif'), withMetadata: true);

        // Loaders no longer detect dimensions — MetadataGuesser in ImageComponent handles that
        self::assertNull($image->width);
        self::assertNull($image->height);
        self::assertNull($image->mimeType);
        self::assertInstanceOf(Closure::class, $image->stream);
    }
}
