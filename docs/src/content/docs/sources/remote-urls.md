---
title: 'Remote URLs'
description: 'Transform images hosted on other servers, safely.'
sidebar:
    order: 5
---

Loads and transforms remote images by URL. Requires a PSR-18 HTTP client and a PSR-17 request factory.

```bash
composer require symfony/http-client psr/http-client nyholm/psr7
```

By default the loader uses Symfony's `psr18.http_client` service for both. FrameworkBundle only registers it when `psr/http-client` is installed, and it needs a PSR-17 implementation such as `nyholm/psr7` (or `php-http/discovery` with one). To use another client, set `http_client` and `request_factory` to your own service IDs.

```yaml
# config/packages/picasso.yaml
picasso:
    loaders:
        url: ~ # type inferred from key name
```

```twig
{# templates/article/show.html.twig #}
<twig:Picasso:Image
    src="https://images.example.com/team.jpg"
    loader="url"
    width="800"
    height="600"
    alt="The team"
/>
```

With Imgix, the CDN fetches the remote image itself. With Glide, your server downloads it on the first request of each variant, then serves the cached variant. So any URL your server can reach could be fetched:

- keep the Glide [`sign_key`](/transformers/glide/#signing-key) secret: whoever knows it can sign URLs to any image;
- list the hosts your images come from in `allowed_hosts`: Glide 404s on images from any other host, without requesting them. `*.example.com` allows its subdomains, not `example.com` itself.

:::note[Added in 2.3]
The `allowed_hosts` option. Before 2.3, Glide answered `404` for every image of a url loader.
:::

```yaml
# config/packages/picasso.yaml
picasso:
    loaders:
        url:
            allowed_hosts: ['images.example.com', '*.cdn.example.com'] # empty: any host
    transformers:
        glide:
            sign_key: '%env(PICASSO_SIGN_KEY)%'
```

`allowed_hosts` only applies to what Glide serves: rendering, and Imgix, are not restricted. The HTTP client follows redirects as configured (Symfony's follows up to 20 by default), so an allowed host redirecting elsewhere is followed: pass a client with `max_redirects: 0` as `http_client` if that matters to you.
