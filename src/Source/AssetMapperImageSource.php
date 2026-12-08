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

namespace Silarhi\PicassoBundle\Source;

use function hash;
use function in_array;

use Silarhi\PicassoBundle\Exception\ImageNotFoundException;

use function sprintf;

use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\MappedAsset;

/**
 * Reads the images AssetMapper maps, by logical path ("images/hero.jpg", as given to asset()).
 *
 * With a public directory, the compiled copy `asset-map:compile` wrote there (found through the compiled manifest) is
 * read first, so applications deploying only their public directory, without the asset sources, are served too.
 * Otherwise the asset's source file is read.
 *
 * AssetMapper resolves a logical path in every asset directory, without refusing "..": paths with a ".." segment or
 * a null byte are treated as missing, so only mapped assets can be read.
 */
final readonly class AssetMapperImageSource implements ImageSourceInterface
{
    private ?LocalImageSource $compiled;

    /**
     * @param string|null $publicDir Directory `asset-map:compile` writes the assets to (the application's public
     *                               directory), to read compiled assets when the sources are not deployed
     */
    public function __construct(
        private AssetMapperInterface $assetMapper,
        ?string $publicDir = null,
    ) {
        $this->compiled = null !== $publicDir ? new LocalImageSource($publicDir) : null;
    }

    public function exists(string $path): bool
    {
        $logicalPath = $this->logicalPath($path);

        return null !== $logicalPath
            && (null !== $this->compiledPath($logicalPath) || $this->assetMapper->getAsset($logicalPath) instanceof MappedAsset);
    }

    public function readStream(string $path)
    {
        $logicalPath = $this->logicalPath($path) ?? throw new ImageNotFoundException(sprintf('Image "%s" not found.', $path));

        $compiledPath = $this->compiledPath($logicalPath);
        if ($this->compiled instanceof LocalImageSource && null !== $compiledPath) {
            return $this->compiled->readStream($compiledPath);
        }

        $asset = $this->assetMapper->getAsset($logicalPath);
        if (!$asset instanceof MappedAsset) {
            throw new ImageNotFoundException(sprintf('Image "%s" not found.', $path));
        }

        $handle = @fopen($asset->sourcePath, 'r');
        if (false === $handle) {
            throw new ImageNotFoundException(sprintf('Image "%s" could not be opened.', $path));
        }

        return $handle;
    }

    /**
     * The version of an asset: a hash of its public path, which holds the digest of its content
     * ("/assets/images/hero-3f2a1c.jpg"), so it changes with the file. Null for a missing asset.
     */
    public function version(string $path): ?string
    {
        $logicalPath = $this->logicalPath($path);
        $publicPath = null !== $logicalPath ? $this->assetMapper->getPublicPath($logicalPath) : null;

        return null !== $publicPath ? hash('xxh3', $publicPath) : null;
    }

    /**
     * The path of the compiled copy of an asset in the public directory, null when there is none. AssetMapper reads
     * the public path from the compiled manifest, without looking for the source.
     */
    private function compiledPath(string $logicalPath): ?string
    {
        if (!$this->compiled instanceof LocalImageSource) {
            return null;
        }

        $publicPath = $this->assetMapper->getPublicPath($logicalPath);

        return null !== $publicPath && $this->compiled->exists($publicPath) ? $publicPath : null;
    }

    private function logicalPath(string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ('' === $path || str_contains($path, "\0") || in_array('..', explode('/', $path), true)) {
            return null;
        }

        return $path;
    }
}
