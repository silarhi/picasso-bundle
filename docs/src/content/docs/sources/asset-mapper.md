---
title: 'AssetMapper'
description: 'Serve the images of your assets directory, by the logical path you give to asset().'
sidebar:
    order: 4
---

:::note[Added in 2.6]
The `asset_mapper` loader. Since 2.13, it versions images by their digest and reads compiled assets.
:::

Reads the images [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) maps, by their logical path: the same path you would give to `asset()`. Images keep living next to your styles and scripts, in `assets/` or any other AssetMapper path, and no directory is repeated in the Picasso configuration.

```bash
composer require symfony/asset-mapper
```

```yaml
# config/packages/picasso.yaml
picasso:
    loaders:
        asset_mapper: ~ # the type is inferred from the name
```

The `src` is the logical path of the asset, `images/hero.jpg` for `assets/images/hero.jpg`:

```twig
<twig:Picasso:Image src="images/hero.jpg" loader="asset_mapper" sizes="100vw" alt="Hero" />
```

- The digest of the asset is its version: Glide variant URLs carry it (`v=…`), so they change with the content of the image, with nothing to purge.
- Once `asset-map:compile` has run, Glide reads the compiled copy in the public directory, so an application may deploy its public directory only, without `assets/`. Otherwise, as in development, it reads the source file.
- Only mapped assets are found: paths AssetMapper excludes (`excluded_patterns`) and paths with a `..` segment are missing images.
- Like the [filesystem](/sources/filesystem/) loader, it reads image dimensions by default (`resolve_metadata: true`): it is a local read.
- It can be a member of a [chain](/sources/chain/), e.g. to look in your uploads first, then in your assets.
