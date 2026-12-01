---
title: 'Protecting image URLs'
description: 'Keep strangers from making your server or CDN render images on demand.'
sidebar:
    order: 14
---

Anyone can request an image URL, and change its width, quality or modifiers. Each distinct URL is one more variant to render and store: on your server with Glide, on your bill with a CDN. Here is what keeps that in check, per transformer.

## Glide

- **Signed URLs.** Every Glide URL carries a signature, an HMAC of the image path and its parameters, computed with the [`sign_key`](/transformers/glide/#signing-key). A URL changed by hand, or forged, is answered with a `404` before anything is read or rendered. Keep the key secret, out of the files you commit, and [rotate it](/transformers/glide/#rotating-the-key) if it leaks.
- **Private loaders.** The signature covers the path and the parameters, not the loader nor the transformer named in the URL. A loader holding content only some visitors may see must be [`private`](/guides/private-images/), served from your own routes, behind your voters.
- **Remote images.** With the [`url` loader](/sources/remote-urls/), list the hosts your images come from in `allowed_hosts`: your server would otherwise fetch from any host whoever holds the key asks for.
- **Output size.** `max_image_size` caps the pixel count (width × height) of a rendering, so even a signed URL cannot ask for a huge image.
- **One rendering per variant.** With the [render lock](/transformers/glide/#rendering-each-variant-once), concurrent requests for the same missing variant wait for one rendering instead of starting their own.
- **Cached 404s.** `cache_control.error_max_age` lets a CDN keep the `404` of junk URLs, so repeated requests stop reaching PHP ([Error responses](/reference/routes/#error-responses)).

In public cache mode, the web server serves the variants already rendered, without PHP: those are public anyway. A miss still reaches the bundle route, which checks the signature before rendering.

## Imgix

Imgix renders whatever URL it receives for a source, unless the source has [secure URLs](https://docs.imgix.com/en-US/getting-started/setup/securing-assets) enabled. Turn them on, and give the source's token as `sign_key`: every generated URL then carries the matching `s` parameter, and Imgix refuses the others.

```yaml
# config/packages/picasso.yaml
picasso:
    transformers:
        imgix:
            base_url: 'https://my-source.imgix.net'
            sign_key: '%env(IMGIX_SIGN_KEY)%'
```

Anyone holding the token can request any transformation of any image of the source: store it like your other secrets.

## Custom transformers

A transformer of your own generates its URLs in `url()`: sign them there if the service rendering them supports it, and keep its key in a `#[\SensitiveParameter]` argument, so it never shows up in a stack trace.
