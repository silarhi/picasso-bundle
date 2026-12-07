---
title: 'Images in a JSON API'
description: 'Generate image URLs and full responsive image data from PHP, for controllers and headless frontends.'
sidebar:
    order: 7
---

The `picasso_image_url()` Twig function delegates to `ImageHelperInterface`, which you can also inject directly in your PHP code. It needs no Twig: an application without `symfony/twig-bundle` still generates and serves images.

```php
// src/Controller/ProductThumbnailController.php
namespace App\Controller;

use Silarhi\PicassoBundle\Service\ImageHelperInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ProductThumbnailController
{
    public function __construct(private ImageHelperInterface $imageHelper)
    {
    }

    #[Route('/api/products/{id}/thumbnail', name: 'api_product_thumbnail')]
    public function __invoke(int $id): JsonResponse
    {
        $url = $this->imageHelper->imageUrl(
            path: sprintf('products/%d.jpg', $id),
            width: 300,
            format: 'webp',
        );

        return new JsonResponse(['thumbnail' => $url]);
    }
}
```

## Image data for JSON APIs

The `imageData()` method returns an `ImageRenderData` DTO containing all
rendering data (sources, srcset, placeholder, dimensions, loading attributes)
plus the resolved loader, transformer and placeholder names.
It implements `JsonSerializable`, making it ideal for headless / API-driven
frontends (React, Vue, mobile apps):

```php
// src/Controller/HeroImageController.php
namespace App\Controller;

use Silarhi\PicassoBundle\Service\ImageHelperInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HeroImageController
{
    public function __construct(private ImageHelperInterface $imageHelper)
    {
    }

    #[Route('/api/hero-image', name: 'api_hero_image')]
    public function __invoke(): JsonResponse
    {
        $data = $this->imageHelper->imageData(
            src: 'hero.jpg',
            width: 1200,
            height: 800,
            sizes: '100vw',
            placeholder: true,
        );

        return new JsonResponse($data);
    }
}
```

The JSON response contains everything a frontend needs to render a responsive `<picture>` element:

```json
{
    "fallbackSrc": "/image/glide/filesystem/hero.jpg?w=1200&h=800&fm=jpg&s=...",
    "fallbackSrcset": "/image/glide/.../hero.jpg?w=640&fm=jpg&s=... 640w, ... 1920w",
    "sources": [
        { "type": "image/avif", "srcset": "...", "media": null, "sizes": null, "width": null, "height": null },
        { "type": "image/webp", "srcset": "...", "media": null, "sizes": null, "width": null, "height": null }
    ],
    "placeholderUri": "/image/glide/filesystem/hero.jpg?w=10&h=7&fm=jpg&q=30&fit=crop&blur=5&s=...",
    "width": 1200,
    "height": 800,
    "loading": "lazy",
    "fetchPriority": null,
    "sizes": "100vw",
    "unoptimized": false,
    "attributes": {},
    "loader": "filesystem",
    "transformer": "glide",
    "placeholder": "blur",
    "layout": null,
    "layoutStyle": null
}
```

`imageData()` accepts the same parameters as the `<twig:Picasso:Image>` Twig component (`src`, `width`, `height`, `sizes`, `quality`, `fit`, `placeholder`, `priority`, `loader`, `transformer`…), plus `attributes`.

:::note[Changed in 2.8 and 2.10]
The `media`, `sizes`, `width` and `height` of the `sources` were added in 2.8, `layout` and `layoutStyle` in 2.10.
:::
