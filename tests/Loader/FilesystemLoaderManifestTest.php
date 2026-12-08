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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Exception\InvalidConfigurationException;
use Silarhi\PicassoBundle\Loader\FilesystemLoader;
use Symfony\Component\Filesystem\Filesystem;

class FilesystemLoaderManifestTest extends TestCase
{
    private const PIXEL = __DIR__ . '/../Fixtures/pixel.gif';

    private string $public;

    protected function setUp(): void
    {
        $this->public = sys_get_temp_dir() . '/picasso-manifest-' . bin2hex(random_bytes(4));
        $filesystem = new Filesystem();
        $filesystem->copy(self::PIXEL, $this->public . '/build/images/logo.3f2a1c.gif');
        $filesystem->copy(self::PIXEL, $this->public . '/build/images/logo.gif');
        $filesystem->copy(self::PIXEL, $this->public . '/assets/images/hero-7d9e1b2c.gif');
        $filesystem->copy(self::PIXEL, $this->public . '/plain.gif');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->public);
    }

    #[DataProvider('providePublicPaths')]
    public function testReadsTheBuiltFileAManifestMapsALogicalPathTo(string $publicPath, string $path, ?string $version): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('build', ['build/images/logo.gif' => $publicPath]));
        $image = $loader->load(new ImageReference('build/images/logo.gif'));

        self::assertSame($path, $image->path);
        self::assertSame($version, $image->version);
        self::assertIsResource($image->resolveStream());
    }

    /**
     * @return iterable<string, array{string, string, string|null}>
     */
    public static function providePublicPaths(): iterable
    {
        yield 'public path' => ['/build/images/logo.3f2a1c.gif', 'build/images/logo.3f2a1c.gif', null];
        yield 'relative public path' => ['build/images/logo.3f2a1c.gif', 'build/images/logo.3f2a1c.gif', null];
        yield 'application in a subdirectory' => ['/myapp/build/images/logo.3f2a1c.gif', 'build/images/logo.3f2a1c.gif', null];
        yield 'CDN' => ['https://cdn.example.com/build/images/logo.3f2a1c.gif', 'build/images/logo.3f2a1c.gif', null];
        yield 'protocol-relative CDN' => ['//cdn.example.com/static/build/images/logo.3f2a1c.gif', 'build/images/logo.3f2a1c.gif', null];
        yield 'versioned public path' => ['/build/images/logo.gif?d12f1ae5', 'build/images/logo.gif', 'd12f1ae5'];
    }

    #[DataProvider('provideVersions')]
    public function testTheQueryStringOfThePublicPathIsTheVersion(string $query, ?string $version): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('', ['logo.gif' => '/plain.gif' . $query]));
        $image = $loader->load(new ImageReference('logo.gif'));

        self::assertSame('plain.gif', $image->path);
        self::assertSame($version, $image->version);
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideVersions(): iterable
    {
        yield 'no query' => ['', null];
        yield 'hash' => ['?d12f1ae5', 'd12f1ae5'];
        yield 'dotted token' => ['?1.2.3', '1.2.3'];
        yield 'lone v param' => ['?v=3', '3'];
        yield 'lone v param that is not a token, hashed' => ['?v=.3', hash('xxh3', 'v=.3')];
        yield 'other lone param, hashed' => ['?version=3', hash('xxh3', 'version=3')];
        yield 'v among other params, hashed sorted' => ['?v=3&lang=fr', hash('xxh3', 'lang=fr&v=3')];
        yield 'params, hashed sorted' => ['?b=2&a=1', hash('xxh3', 'a=1&b=2')];
        yield 'empty params dropped' => ['?b=2&&a=1&', hash('xxh3', 'a=1&b=2')];
        yield 'only empty params' => ['?&&', null];
        yield 'leading dot, hashed' => ['?.hidden', hash('xxh3', '.hidden')];
        yield 'fragment only' => ['#top', null];
        yield 'fragment after the query' => ['?d12f1ae5#top', 'd12f1ae5'];
        yield 'empty query' => ['?', null];
    }

    public function testLooksUpPathsWithoutTheirLeadingSlash(): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('build', ['build/images/logo.gif' => '/build/images/logo.3f2a1c.gif']));

        self::assertSame('build/images/logo.3f2a1c.gif', $loader->load(new ImageReference('/build/images/logo.gif'))->path);
    }

    public function testReadsAPathTheManifestDoesNotListAsGiven(): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('build', ['build/images/logo.gif' => '/build/images/logo.3f2a1c.gif']));
        $image = $loader->load(new ImageReference('/plain.gif'));

        self::assertSame('plain.gif', $image->path);
        self::assertNull($image->version);
        self::assertIsResource($image->resolveStream());
    }

    public function testReadsTheCompiledAssetsOfAssetMapper(): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('assets', ['images/hero.gif' => '/assets/images/hero-7d9e1b2c.gif']));

        self::assertSame('assets/images/hero-7d9e1b2c.gif', $loader->load(new ImageReference('images/hero.gif'))->path);
    }

    public function testPicksTheFileThatExistsWhenTheManifestDirectoryNameRepeats(): void
    {
        // An application served under /build/: the first "/build/" is its base path
        $loader = new FilesystemLoader($this->public, $this->manifest('build', ['logo.gif' => '/build/build/images/logo.3f2a1c.gif']));

        self::assertSame('build/images/logo.3f2a1c.gif', $loader->load(new ImageReference('logo.gif'))->path);
    }

    public function testTakesTheFirstOccurrenceOfTheManifestDirectoryWhenNoFileExists(): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('build', ['gone.gif' => '/build/build/images/gone.gif']));

        self::assertSame('build/build/images/gone.gif', $loader->load(new ImageReference('gone.gif'))->path);
    }

    public function testAManifestOutsideTheDirectoryMapsToPathsFromItsRoot(): void
    {
        $manifest = $this->public . '/../' . basename($this->public) . '-manifest.json';
        file_put_contents($manifest, json_encode(['logo.gif' => '/build/images/logo.3f2a1c.gif'], \JSON_THROW_ON_ERROR));

        try {
            $loader = new FilesystemLoader($this->public, $manifest);

            self::assertSame('build/images/logo.3f2a1c.gif', $loader->load(new ImageReference('logo.gif'))->path);
        } finally {
            unlink($manifest);
        }
    }

    public function testAManifestInTheDirectoryItselfMapsToPathsFromItsRoot(): void
    {
        $loader = new FilesystemLoader($this->public, $this->manifest('', ['logo.gif' => '/build/images/logo.3f2a1c.gif']));

        self::assertSame('build/images/logo.3f2a1c.gif', $loader->load(new ImageReference('logo.gif'))->path);
    }

    public function testAMissingManifestThrows(): void
    {
        $loader = new FilesystemLoader($this->public, $this->public . '/build/manifest.json');

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('/build/manifest.json" does not exist: build the front-end assets, or remove the "manifest" option of the loader.');

        $loader->load(new ImageReference('logo.gif'));
    }

    #[DataProvider('provideInvalidManifests')]
    public function testAnInvalidManifestThrows(string $contents, string $message): void
    {
        file_put_contents($this->public . '/build/manifest.json', $contents);
        $loader = new FilesystemLoader($this->public, $this->public . '/build/manifest.json');

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        $loader->load(new ImageReference('logo.gif'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInvalidManifests(): iterable
    {
        yield 'not JSON' => ['{', 'is not valid JSON'];
        yield 'not an object' => ['"build/logo.gif"', 'must be a JSON object mapping logical paths to public paths'];
    }

    public function testReadsTheManifestOnce(): void
    {
        $manifest = $this->manifest('build', ['build/images/logo.gif' => '/build/images/logo.3f2a1c.gif']);
        $loader = new FilesystemLoader($this->public, $manifest);
        $loader->load(new ImageReference('build/images/logo.gif'));
        unlink($manifest);

        self::assertSame('build/images/logo.3f2a1c.gif', $loader->load(new ImageReference('build/images/logo.gif'))->path);
    }

    /**
     * @param array<string, string> $entries
     */
    private function manifest(string $directory, array $entries): string
    {
        $file = rtrim($this->public . '/' . $directory, '/') . '/manifest.json';
        file_put_contents($file, json_encode($entries, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));

        return $file;
    }
}
