---
title: 'Filesystem'
description: 'Serve images from local directories.'
sidebar:
    order: 1
---

Reads images from a local directory. Each filesystem loader reads from exactly one `path`; declare one loader per directory:

```yaml
# config/packages/picasso.yaml
picasso:
    default_loader: uploads
    loaders:
        uploads:
            type: filesystem
            path: '%kernel.project_dir%/public/uploads'
        assets:
            type: filesystem
            path: '%kernel.project_dir%/assets/images'
```

```twig
{# templates/home/index.html.twig #}
<twig:Picasso:Image src="photos/landscape.jpg" width="800" height="600" alt="Landscape" />
<twig:Picasso:Image src="logo.png" loader="assets" width="200" height="80" alt="Logo" />
```

Paths escaping the directory (`../`) are treated as missing images.

## Versioned paths

:::note[Added in 2.11]
Before 2.11, a path with a query string was a missing image.
:::

A query string or fragment is not part of the file name, so `src` may be an `asset()` URL: with a loader whose `path` is `public/`, `/build/logo.png?d12f1ae5` reads `build/logo.png`.

The query string is the version of the image. Glide variant URLs carry it, and the Glide cache, the guessed dimensions and the BlurHash strings are kept per version: when the version changes, the image gets new variants under the same path, with nothing to [purge](/guides/cache-purge/#replacing-an-original).

```twig
{# /build/logo.png?d12f1ae5 → /image/glide/assets/build/logo.png?w=…&v=d12f1ae5&s=… #}
<twig:Picasso:Image src="{{ asset('build/logo.png') }}" loader="assets" width="200" height="80" alt="Logo" />
```

The version is the query itself when it is a short token of letters, digits, `.`, `_` and `-` (`?d12f1ae5`), or the value of a lone `v` param (`?v=3` gives `3`). Any other query is hashed, its params sorted first: `?b=2&a=1` and `?a=1&b=2` are the same version. Imgix URLs leave the version out: Imgix advises against fingerprints in query strings, so give each version its own file name there.
