---
title: 'Installation'
description: 'Requirements, optional packages and installation of PicassoBundle.'
sidebar:
    order: 1
---

## Requirements

| Dependency | Version         |
| ---------- | --------------- |
| PHP        | 8.2+            |
| Symfony    | 6.4, 7.x or 8.x |

Installing the bundle pulls `symfony/http-foundation`, `symfony/http-kernel` and `symfony/routing`, not the framework:
registering `PicassoBundle` needs `symfony/framework-bundle`, which every Symfony application has. Without it, build
the loaders, transformers and `ImageHelper` by hand, see
[Without the bundle](https://github.com/silarhi/picasso-bundle#without-the-bundle).

## Optional dependencies

| Package                                                   | Required for                                                                                        |
| --------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| `symfony/ux-twig-component` 2.13+                         | The [`<twig:Picasso:Image>` component](/reference/component/)                                       |
| `symfony/twig-bundle`                                     | The [Twig functions](/reference/twig-functions/)                                                    |
| `league/glide`                                            | Glide transformer (local image processing)                                                          |
| `intervention/image-driver-vips`                          | Glide `vips` driver ([libvips](/transformers/glide/#choosing-a-driver))                             |
| `symfony/lock`                                            | Glide `lock` option ([one render per variant](/transformers/glide/#rendering-each-variant-once))    |
| `symfony/web-link`                                        | [Preloading priority images](/guides/priority-images/#preloading)                                   |
| `symfony/console`                                         | The [`picasso:warmup` and `picasso:purge` commands](/reference/commands/)                          |
| `kornrunner/blurhash` + `imagine/imagine`                 | BlurHash placeholder                                                                                |
| `league/flysystem-bundle`                                 | Flysystem loader                                                                                    |
| `vich/uploader-bundle`                                    | VichUploader loader                                                                                 |
| `symfony/asset-mapper`                                    | [AssetMapper loader](/sources/asset-mapper/)                                                        |
| `symfony/http-client` + `psr/http-client` + `nyholm/psr7` | URL loader, Imgix cache purge ([PSR-18 client](/sources/remote-urls/))                              |
| `psr/cache` (e.g. `symfony/cache`)                        | Caching the read dimensions and the BlurHash strings ([`cache`](/reference/configuration/#cache))  |

:::note[Changed in 2.7]
Twig is optional: without it, the bundle still generates and serves images, from PHP through `ImageHelperInterface`
([Images in a JSON API](/guides/json-api/)). Before 2.7, `symfony/ux-twig-component` was a dependency of the bundle.
:::

## Installation

```bash
composer require silarhi/picasso-bundle
```

In an application using [Symfony Flex](https://symfony.com/doc/current/setup/flex.html), the recipe of the bundle:

- registers `PicassoBundle` in `config/bundles.php`;
- creates `config/packages/picasso.yaml`, with a filesystem loader reading `public/uploads` and a Glide transformer;
- creates `config/routes/picasso.yaml`, which imports the image route;
- adds a random `PICASSO_SIGN_KEY` to `.env`, the key Glide signs image URLs with.

Then install a transformer. Glide renders the images on your servers; Imgix needs no package, but a source domain to
replace the `glide` transformer with (see [Imgix](/transformers/imgix/)):

```bash
composer require league/glide
```

And, to render images with the `<twig:Picasso:Image>` component:

```bash
composer require symfony/ux-twig-component
```

### Without Symfony Flex

Register the bundle:

```php
// config/bundles.php
return [
    // ...
    Silarhi\PicassoBundle\PicassoBundle::class => ['all' => true],
];
```

Then create the files the recipe would have created:

```yaml
# config/packages/picasso.yaml
picasso:
    loaders:
        filesystem:
            path: '%kernel.project_dir%/public/uploads'
    transformers:
        glide:
            sign_key: '%env(PICASSO_SIGN_KEY)%'
```

```yaml
# config/routes/picasso.yaml
picasso:
    resource: '@PicassoBundle/config/routes.php'
```

Generate a key, and store it in `PICASSO_SIGN_KEY` (in `.env.local`, or your secret store):

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

## First image

The [quick start](/getting-started/quick-start/) renders a first responsive image with this configuration.

:::tip[Upgrading from 1.x]
2.0 contains breaking changes: follow the [upgrade guide](/upgrade/from-1x/).
:::
