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

## Build manifests

:::note[Added in 2.13]
The `manifest` option.
:::

A front-end build copies images to hashed file names (`logo.3f2a1c.png`) and lists them in a JSON manifest: Webpack Encore and Reprise write `public/build/manifest.json`, `asset-map:compile` writes `public/assets/manifest.json`. Give that manifest to a loader reading the public directory, and templates keep the logical path, without `asset()`:

```yaml
# config/packages/picasso.yaml
picasso:
    loaders:
        assets:
            type: filesystem
            path: '%kernel.project_dir%/public'
            manifest: '%kernel.project_dir%/public/build/manifest.json'
```

```twig
{# build/images/logo.png → public/build/images/logo.3f2a1c.png #}
<twig:Picasso:Image src="build/images/logo.png" loader="assets" width="200" height="80" alt="Logo" />
```

- The hash in the file name busts the caches: a new build of a changed image gives it a new path, so new variant URLs, with nothing to purge. Only the public directory has to be deployed.
- A path the manifest does not list is read as given.
- A public path may start with what precedes the build directory in URLs, an application served from a subdirectory (`/myapp/build/…`) or a CDN (`https://cdn.example.com/build/…`): the file is read from the manifest's directory on (`build/…`).
- A query string in the public path (`/build/images/logo.png?d12f1ae5`, as Reprise writes for unhashed copies) is the [version](#versions) of the image.
- The manifest is read once per loader instance, on the first image. A missing or invalid manifest throws an `InvalidConfigurationException`: build the assets first.

With AssetMapper, the [asset_mapper loader](/sources/asset-mapper/) does the same with no manifest to configure, and reads the source files in development.

### Versions

A version changes the variant URLs of an image whose path stays the same. Glide variant URLs carry it (`v=d12f1ae5`), and the Glide cache, the guessed dimensions and the BlurHash strings are kept per version, with nothing to [purge](/guides/cache-purge/#replacing-an-original).

The version is the query itself when it is a short token of letters, digits, `.`, `_` and `-` (`?d12f1ae5`), or the value of a lone `v` param (`?v=3` gives `3`). Any other query is hashed, its params sorted first: `?b=2&a=1` and `?a=1&b=2` are the same version. Imgix URLs leave the version out: Imgix advises against fingerprints in query strings, so give each version its own file name there.

:::caution[Changed in 2.13]
In 2.11 and 2.12, the query string of `src` itself (an `asset()` URL such as `/build/logo.png?d12f1ae5`) was the version. Since 2.13, `src` is a file path, a query string included: give the logical path and a `manifest` instead.
:::
