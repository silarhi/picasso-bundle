---
title: 'Cache purge'
description: 'Remove the cached variants of an image after replacing it.'
sidebar:
    order: 8
---

Both built-in transformers purge the cached variants of an image through `PurgableTransformerInterface`.

A purge throws a `PurgeException` when the cache can't be cleared: the Glide cache storage fails to delete the variants, or the Imgix API rejects the request. With Glide, purging an image that was never cached is a no-op.

## Replacing an original

A variant's URL only depends on the image path and on the transformation. Replace an original under the same path, and every cache along the way keeps serving the variants of the old one: the Glide cache, a CDN, and browsers, which the [`cache_control`](/reference/routes/#error-responses) defaults let keep an image for a year, as `immutable`.

Prefer a new path for each version of an image, e.g. a hash or a version in the filename (`products/shoe.3f2a1c.jpg`): VichUploader's `SmartUniqueNamer` and `UniqidNamer` already do so. The new path gets new URLs, and the old variants stop being requested. Front-end builds hash file names too: give the filesystem loader their [manifest](/sources/filesystem/#build-manifests), and the [asset_mapper loader](/sources/asset-mapper/) versions images by their digest.

When the path must stay, purge the image as below, purge your CDN, and lower `cache_control.max_age`: a purge never reaches the copies browsers already hold.

## Glide

Glide needs no configuration to purge its cache. In standard mode, `Server::deleteCache()` removes all cached variants. In public cache mode, the bundle deletes the cache directory for the specific transformer/loader/path combination (under `public_cache.prefix` when set). Purging does not reach a CDN in front of the cache: clear its edge caches separately.

## Imgix

Imgix purge requires an API key and a PSR-18 HTTP client with PSR-17 factories:

```bash
composer require symfony/http-client psr/http-client nyholm/psr7
```

The default `psr18.http_client` service is only registered when `psr/http-client` is installed, and it needs a PSR-17 implementation such as `nyholm/psr7`.

```yaml
# config/packages/picasso.yaml
picasso:
    transformers:
        imgix:
            type: imgix
            base_url: 'https://my-source.imgix.net'
            api_key: '%env(IMGIX_API_KEY)%'
            # Optional: defaults to psr18.http_client for all three
            # http_client: 'psr18.http_client'
            # request_factory: 'psr18.http_client'
            # stream_factory: 'psr18.http_client'
```

## From the command line

:::note[Added in 2.8]
The `picasso:purge` command.
:::

`picasso:purge` purges the given images, or the paths read from the standard input, one per line:

```bash
php bin/console picasso:purge products/shoe.jpg products/bag.jpg --loader=uploads
```

`--transformer` picks another transformer than the loader's. To render the variants again right away, see [Cache warm-up](/guides/cache-warmup/).

## Programmatic usage

Inject the `ImagePipeline` service to purge from your code:

```php
// src/Service/ProductImageManager.php
namespace App\Service;

use Silarhi\PicassoBundle\Service\ImagePipeline;

final class ProductImageManager
{
    public function __construct(private ImagePipeline $pipeline)
    {
    }

    public function replaceImage(string $path): void
    {
        // ...

        // Purge all cached variants (default loader, and its default_transformer
        // or else the global one, like when rendering)
        $this->pipeline->purge($path);

        // Or name the loader and the transformer
        $this->pipeline->purge($path, loader: 'uploads', transformer: 'glide');
    }
}
```

`purge()` throws an `InvalidConfigurationException` when the transformer cannot purge. To call the transformer
yourself, get it from the `TransformerRegistry` and check that it implements `PurgableTransformerInterface`:

```php
// src/Service/ProductImageManager.php
namespace App\Service;

use Silarhi\PicassoBundle\Service\TransformerRegistry;
use Silarhi\PicassoBundle\Transformer\PurgableTransformerInterface;

final class ProductImageManager
{
    public function __construct(private TransformerRegistry $transformers)
    {
    }

    public function purgeGlideCache(string $path): void
    {
        $transformer = $this->transformers->get('glide');
        if ($transformer instanceof PurgableTransformerInterface) {
            $transformer->purge($path, ['loader' => 'uploads', 'transformer' => 'glide']);
        }
    }
}
```
