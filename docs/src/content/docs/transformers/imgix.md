---
title: 'Imgix (CDN)'
description: 'Transform images on the Imgix CDN.'
sidebar:
    order: 3
---

[Imgix](https://www.imgix.com/) processes images on its CDN.

```yaml
# config/packages/picasso.yaml
picasso:
    transformers:
        imgix:
            base_url: 'https://my-source.imgix.net'
            sign_key: '%env(IMGIX_SIGN_KEY)%' # optional
            api_key: '%env(IMGIX_API_KEY)%' # optional, enables cache purge
            auto_format: false # optional, see "Format negotiation"
```

Imgix fetches the sources itself: no route to import, no local processing. See [Cache purge](/guides/cache-purge/#imgix) to purge its caches.

Templates keep Glide's vocabulary whatever the transformer: [fit values](/guides/fit-modes/) (focal points included) and [modifiers](/guides/modifiers/#available-modifiers) are translated to Imgix parameters (`flip: both` becomes `flip=hv`, `filt: greyscale` becomes `sat=-100`…). A modifier outside Glide's vocabulary is passed through as an Imgix parameter, e.g. `{auto: 'compress'}`.

## Format negotiation

:::note[Added in 2.10]
The `auto_format` option.
:::

By default, an image gets a `<source>` per configured [format](/guides/responsive-images/#formats), each naming its format in its URLs (`fm=avif`, `fm=webp`), and the `<img>` the last one. Imgix can pick the format itself, from the `Accept` header of the browser: with `auto_format: true`, an image gets a plain `<img>` whose URLs carry `auto=format` and no `fm`, so its HTML holds one srcset instead of three.

```yaml
# config/packages/picasso.yaml
picasso:
    transformers:
        imgix:
            base_url: 'https://my-source.imgix.net'
            auto_format: true
```

```html
<img src="https://my-source.imgix.net/hero.jpg?w=800&h=450&q=75&fit=clip&auto=format"
     srcset="https://my-source.imgix.net/hero.jpg?w=800&h=450&q=75&fit=clip&auto=format 1x, …" …>
```

An image with formats of its own (the `formats` option or a preset's) keeps them, in `<source>` elements, without `auto=format`. Art-directed sources get no `type`, and `picasso_image_set()` no `type()`. An `auto` modifier is joined to it: `{auto: 'compress'}` gives `auto=format,compress`.

Imgix varies its cache on the `Accept` header. A cache of your own in front of it (a reverse proxy, another CDN) must do the same, or it would serve the format chosen for one browser to the others.
