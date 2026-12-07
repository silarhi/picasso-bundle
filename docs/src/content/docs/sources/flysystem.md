---
title: 'Flysystem (S3, GCS, Azure…)'
description: 'Serve images from a Flysystem storage: S3, Google Cloud Storage, Azure and more.'
sidebar:
    order: 2
---

Reads images from a [Flysystem](https://flysystem.thephpleague.com/) storage: S3, Google Cloud Storage, Azure and the others Flysystem supports.

```bash
composer require league/flysystem-bundle
```

```yaml
# config/packages/picasso.yaml
picasso:
    loaders:
        products:
            type: flysystem
            storage: 'default.storage' # your Flysystem service ID
```

```twig
<twig:Picasso:Image src="shoe.jpg" loader="products" width="800" height="600" alt="Running shoe" />
```
