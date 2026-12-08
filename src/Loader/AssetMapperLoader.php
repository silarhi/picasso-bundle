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

namespace Silarhi\PicassoBundle\Loader;

use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Source\AssetMapperImageSource;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\Path\PublicAssetsFilesystemInterface;

/**
 * Reads the images of the application's assets through AssetMapper, by logical path ("images/hero.jpg").
 *
 * The digest of an asset is its version, so its variants change with its content. With the public assets filesystem,
 * compiled assets are read from the public directory, which is all an application has to deploy.
 */
final readonly class AssetMapperLoader implements ServableLoaderInterface
{
    private AssetMapperImageSource $source;

    /**
     * @param PublicAssetsFilesystemInterface|null $publicAssets Where `asset-map:compile` writes the assets (the
     *                                                           `asset_mapper.local_public_assets_filesystem` service)
     */
    public function __construct(AssetMapperInterface $assetMapper, ?PublicAssetsFilesystemInterface $publicAssets = null)
    {
        $this->source = new AssetMapperImageSource($assetMapper, $publicAssets?->getDestinationPath());
    }

    public function load(ImageReference $reference, bool $withMetadata = false): Image
    {
        $path = ltrim($reference->path ?? '', '/');

        if (!$this->source->exists($path)) {
            return new Image(path: $path);
        }

        return new Image(path: $path, stream: fn () => $this->source->readStream($path), version: $this->source->version($path));
    }

    public function getSource(): AssetMapperImageSource
    {
        return $this->source;
    }
}
