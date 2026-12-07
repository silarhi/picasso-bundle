---
title: 'Console commands'
description: 'The arguments, options and exit codes of picasso:warmup and picasso:purge.'
sidebar:
    order: 6
---

:::note[Added in 2.8]
Both commands are registered when `symfony/console` is installed.
:::

Both commands take the image paths as arguments, or read them from the standard input, one per line, when no
argument is given. Each path is the one given to the loader, as `src` in a template. They exit with `0` when every
image succeeded, `1` when one failed (after handling the others), and `2` when no path is given.

## `picasso:warmup`

Renders the variants pages would request for each image, through the bundle controller, so that no visitor waits for a
cache miss: every srcset candidate of every format, the fallback and the transformer placeholder. See
[Cache warm-up](/guides/cache-warmup/).

```bash
php bin/console picasso:warmup products/shoe.jpg products/bag.jpg --loader=uploads --preset=card --preset=hero
```

| Argument | Description                                                                         |
| -------- | ----------------------------------------------------------------------------------- |
| `paths`  | Image paths, as given to the loader. Read from the standard input when omitted |

| Option          | Shortcut | Description                                                                                                |
| --------------- | -------- | ---------------------------------------------------------------------------------------------------------- |
| `--preset`      | `-p`     | Preset the images are rendered with. Repeat it to render each image once per preset                       |
| `--loader`      | `-l`     | Loader of the images. Default: the preset's, else `default_loader`                                         |
| `--transformer` | `-t`     | Transformer rendering the images. Default: the preset's, else the loader's, else `default_transformer`     |
| `--width`       |          | Display width, as given to the component                                                                   |
| `--height`      |          | Display height, as given to the component                                                                  |
| `--sizes`       |          | Responsive `sizes` attribute, as given to the component                                                    |
| `--fit`         |          | Fit mode, as given to the component                                                                        |
| `--quality`     |          | Quality, as given to the component                                                                         |

- URLs the bundle route does not serve (Imgix, your own routes) are skipped; the command warns when it skipped every
  URL.
- A missing or undecodable image, and an image that cannot be rendered (an unknown preset, a
  [private](/guides/private-images/) loader), is listed and makes the command fail.
- With `defer_cache_write`, the variants of each image are uploaded before the next image.

## `picasso:purge`

Deletes the cached variants of each image through the transformer that renders it, so the next request renders them
again. See [Cache purge](/guides/cache-purge/).

```bash
php bin/console picasso:purge products/shoe.jpg products/bag.jpg --loader=uploads
```

| Argument | Description                                                                         |
| -------- | ----------------------------------------------------------------------------------- |
| `paths`  | Image paths, as given to the loader. Read from the standard input when omitted |

| Option          | Shortcut | Description                                                                       |
| --------------- | -------- | --------------------------------------------------------------------------------- |
| `--loader`      | `-l`     | Loader of the images. Default: `default_loader`                                   |
| `--transformer` | `-t`     | Transformer whose cache is purged. Default: the loader's, else `default_transformer` |

An image the transformer cannot purge (a `PurgeException`, or a transformer without purge support) is listed and makes
the command fail. Purging an image that was never cached succeeds with Glide.
