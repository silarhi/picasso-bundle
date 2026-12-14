---
paths:
    - 'src/Placeholder/**'
    - 'tests/Placeholder/**'
    - 'src/Attribute/AsPlaceholder.php'
    - 'tests/Attribute/AsPlaceholderTest.php'
    - 'src/Service/PlaceholderRegistry.php'
    - 'tests/Service/PlaceholderRegistryTest.php'
    - 'docs/src/content/docs/guides/placeholders.mdx'
---

# Placeholders

- **Placeholders** generate placeholder data URIs or URLs for images (e.g., blurred thumbnails). They implement `PlaceholderInterface` and are registered via the `#[AsPlaceholder('name')]` attribute or the `picasso.placeholder` service tag.
    - `TransformerPlaceholder` reuses the configured transformer to generate a tiny blurred image URL.
    - `BlurHashPlaceholder` encodes the image as a BlurHash string and decodes it to a tiny PNG data URI (requires `kornrunner/blurhash`).
