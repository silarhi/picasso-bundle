---
paths:
    - 'src/Twig/**'
    - 'tests/Twig/**'
    - 'templates/image.html.twig'
    - 'templates/components/**'
    - 'tests/Functional/NoTwig*.php'
    - 'tests/Functional/PicassoImageFunctionTest.php'
    - 'docs/src/content/docs/reference/component.mdx'
    - 'docs/src/content/docs/reference/twig-functions.mdx'
---

# Twig

- **ImageComponent** is the main Twig component (`<twig:Picasso:Image>`) that generates `<picture>` with `<source>` elements. Supports `resolveMetadata` prop.
- **Twig is optional.** `symfony/ux-twig-component` is a dev dependency (with a `conflict` keeping its 2.13 floor), so headless applications get the services and the image route only. `loadExtension()` registers `PicassoExtension` when `TwigBundle` and `ImageComponent` when `TwigComponentBundle` is in the `kernel.bundles` parameter: extensions load in a temporary container where `hasExtension()` sees no other extension (`prependExtension()` gets the real builder, so its `twig` check can use it). `NoTwigKernel` covers the headless case. Because the Twig packages are only dev dependencies, FrameworkBundle does not enable what needs `symfony/property-access` or `symfony/string` by default (`ContainerBuilder::willBeAvailable()` ignores dev-only packages): the test kernels set `property_access: true`, and `VichWiringTestKernel` registers a `slugger`.
- **PicassoExtension** registers two Twig functions:
    - `picasso_image_url(path, …)` — returns a single transformed image URL.
    - `picasso_image(src, …, attributes={…})` — renders a full responsive `<picture>` element (same HTML as the `<twig:Picasso:Image>` component). The function-call counterpart of the component, for macros, expressions and other places where the component syntax does not fit. Uses `needs_environment` + `is_safe: ['html']` and renders `@Picasso/image.html.twig`, which is the same template the component delegates to.
    - It also registers the `@internal` `picasso_escape_urls` filter, used by `image.html.twig` on `src` and `srcset`: Twig's escaper (`htmlspecialchars`) costs about 8 µs per responsive srcset. For a UTF-8 environment and a string of printable ASCII without `"`, `'`, `<` or `>`, replacing `&` gives exactly what `htmlspecialchars(ENT_QUOTES | ENT_SUBSTITUTE)` gives, so the filter returns that as `Markup`; anything else is returned untouched for Twig to escape.
- **Placeholder removal** (`placeholder_onload`, default `true`): `image.html.twig` asks the `@internal` Twig function `picasso_placeholder_onload()` (from `PicassoExtension`'s constructor) whether to print the inline `onload` or a `data-picasso-placeholder` attribute; `picasso_placeholder_script(nonce)` renders the capture-phase `load` listener removing the background of those images, for strict CSPs. `<img>` gets `decoding="async"` unless the attributes set `decoding`.
