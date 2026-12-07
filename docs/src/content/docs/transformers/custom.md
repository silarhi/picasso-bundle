---
title: 'Custom transformer'
description: 'Plug any image CDN or service in as a transformer.'
sidebar:
    order: 4
---

Create a custom transformer by implementing `ImageTransformerInterface`, and register it with `#[AsImageTransformer]`:

```php
// src/Image/CloudinaryTransformer.php
namespace App\Image;

use Silarhi\PicassoBundle\Attribute\AsImageTransformer;
use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Transformer\ImageTransformerInterface;

#[AsImageTransformer('cloudinary')]
final class CloudinaryTransformer implements ImageTransformerInterface
{
    public function url(Image $image, ImageTransformation $transformation, array $context = []): string
    {
        // ... build the Cloudinary URL of $image->path from $transformation
    }
}
```

`$context` holds the names of the `loader` and the `transformer`. Or, for a class without the attribute, declare it in
the configuration:

```yaml
# config/packages/picasso.yaml
picasso:
    transformers:
        cloudinary:
            type: service
            service: 'App\Image\CloudinaryTransformer'
```

Implement `PurgableTransformerInterface` too for [cache purges](/guides/cache-purge/). The
[services reference](/reference/services/#transformers) lists every transformer interface.

## Checking modifiers

:::note[Added in 2.10]
`ModifierAwareTransformerInterface`.
:::

A transformer translating [modifiers](/guides/modifiers/) can reject those it cannot apply as soon as the container is compiled: implement `ModifierAwareTransformerInterface`, whose static `checkModifiers()` the bundle calls for each [preset](/guides/presets/#checked-when-the-container-is-compiled) rendering with the transformer, without building it. Throw an `InvalidTransformationException`, and call it from `url()` too, so modifiers given in templates are checked alike:

```php
// src/Image/CloudinaryTransformer.php
namespace App\Image;

use Silarhi\PicassoBundle\Attribute\AsImageTransformer;
use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Exception\InvalidTransformationException;
use Silarhi\PicassoBundle\Transformer\ModifierAwareTransformerInterface;

#[AsImageTransformer('cloudinary')]
final class CloudinaryTransformer implements ModifierAwareTransformerInterface
{
    public static function checkModifiers(array $modifiers, array $options = []): void
    {
        foreach (array_keys($modifiers) as $key) {
            if (!in_array($key, ['flip', 'sharp'], true)) {
                throw new InvalidTransformationException(sprintf('Cloudinary has no "%s" modifier.', $key));
            }
        }
    }

    public function url(Image $image, ImageTransformation $transformation, array $context = []): string
    {
        self::checkModifiers($transformation->modifiers);

        // ...
    }
}
```

`$options` holds the attributes of the transformer's `picasso.transformer` tag, for checks depending on its configuration.

## Format negotiation

:::note[Added in 2.10]
`FormatNegotiatingTransformerInterface`.
:::

A service able to pick the output format from the browser's `Accept` header implements `FormatNegotiatingTransformerInterface`. When `negotiatesFormat()` returns `true`, images with no formats of their own are rendered as a plain `<img>`, and `url()` receives transformations without a format: leave it to the service then.

```php
// src/Image/CloudinaryTransformer.php
namespace App\Image;

use Silarhi\PicassoBundle\Attribute\AsImageTransformer;
use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Transformer\FormatNegotiatingTransformerInterface;

#[AsImageTransformer('cloudinary')]
final class CloudinaryTransformer implements FormatNegotiatingTransformerInterface
{
    public function negotiatesFormat(): bool
    {
        return true;
    }

    public function url(Image $image, ImageTransformation $transformation, array $context = []): string
    {
        $format = $transformation->format ?? 'auto'; // f_auto

        // ...
    }
}
```
