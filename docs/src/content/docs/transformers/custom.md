---
title: 'Custom transformer'
description: 'Plug any image CDN or service in as a transformer.'
sidebar:
    order: 4
---

Create a custom transformer by implementing `ImageTransformerInterface`:

```php
use Silarhi\PicassoBundle\Attribute\AsImageTransformer;
use Silarhi\PicassoBundle\Transformer\ImageTransformerInterface;
use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;

#[AsImageTransformer('cloudinary')]
class CloudinaryTransformer implements ImageTransformerInterface
{
    public function url(Image $image, ImageTransformation $transformation, array $context = []): string
    {
        // Build and return a Cloudinary URL
    }
}
```

Or register it via configuration:

```yaml
picasso:
    transformers:
        cloudinary:
            type: service
            service: 'App\Image\CloudinaryTransformer'
```

## Checking modifiers

A transformer translating [modifiers](/guides/modifiers/) can reject those it cannot apply as soon as the container is compiled: implement `ModifierAwareTransformerInterface`, whose static `checkModifiers()` the bundle calls for each [preset](/guides/presets/#checked-when-the-container-is-compiled) rendering with the transformer, without building it. Throw an `InvalidTransformationException`, and call it from `url()` too, so modifiers given in templates are checked alike:

```php
use Silarhi\PicassoBundle\Exception\InvalidTransformationException;
use Silarhi\PicassoBundle\Transformer\ModifierAwareTransformerInterface;

#[AsImageTransformer('cloudinary')]
class CloudinaryTransformer implements ModifierAwareTransformerInterface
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
        // …
    }
}
```

`$options` holds the attributes of the transformer's `picasso.transformer` tag, for checks depending on its configuration.

## Format negotiation

A service able to pick the output format from the browser's `Accept` header implements `FormatNegotiatingTransformerInterface`. When `negotiatesFormat()` returns `true`, images with no formats of their own are rendered as a plain `<img>`, and `url()` receives transformations without a format: leave it to the service then.

```php
use Silarhi\PicassoBundle\Transformer\FormatNegotiatingTransformerInterface;

#[AsImageTransformer('cloudinary')]
class CloudinaryTransformer implements FormatNegotiatingTransformerInterface
{
    public function negotiatesFormat(): bool
    {
        return true;
    }

    public function url(Image $image, ImageTransformation $transformation, array $context = []): string
    {
        $format = $transformation->format ?? 'auto'; // f_auto
        // …
    }
}
```
