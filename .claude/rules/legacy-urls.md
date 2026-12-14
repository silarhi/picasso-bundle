---
paths:
    - 'src/Controller/LegacyUrlController.php'
    - 'tests/Controller/LegacyUrlControllerTest.php'
    - 'src/Service/LegacyMetadataResolver.php'
    - 'tests/Service/LegacyMetadataResolverTest.php'
    - 'tests/Fixtures/LegacyMetadataToken.php'
    - 'UPGRADE-2.0.md'
    - 'docs/src/content/docs/upgrading/**'
---

# 1.x URLs

- **1.x URLs** (deprecated, removed in 3.0). Only published URLs are supported at runtime: 1.x configs and templates are migrated at upgrade (config errors say how, a chain keeps a loader name). A 1.x loader reading several roots put each image's root in an encrypted `_metadata` Glide param (`{"path": …}` or `{"upload_destination": …}`, AES-256-GCM: nonce ‖ tag ‖ ciphertext, base64url, key `sha256(sign_key)` of the first Glide transformer, each of its keys tried in turn). The URL alone says where the image now lives, so all 1.x handling sits at the HTTP edge, in three `@internal` pieces:
    - `LegacyUrlController` decorates `picasso.controller.image` whenever a Glide transformer exists. Requests with a `_metadata` param to a Glide transformer (looked up by name in a locator, never by type) get a 301 to the 2.0 URL, whatever loader the URL names; every other request goes to `ImageController` untouched. 404s go through `NotFoundExceptionFactory`, shared with `ImageController`, so both follow `error_max_age`.
    - `LegacyMetadataResolver` decrypts tokens and maps roots to loaders: exactly, else by their path relative to `kernel.project_dir`, so tokens minted in another release directory still match. The root → loader map (first loader per root wins) gets filesystem `path`s in `loadExtension()` and vich upload destinations in `VichLoaderPass`.
    - `GlideTransformer::redirectToLoader()` checks the signature (which covers `_metadata`) and answers a 301 to the same transformation under another loader, rebuilt with `url()` so only known params survive. Glide itself knows nothing of `_metadata`.
    - Keep it that way: no 1.x code in `ImageController`, `serve()`, rendering or the config tree. Dropping 1.x support is deleting these pieces and their wiring.
