---
paths:
    - 'src/Command/**'
    - 'tests/Command/**'
    - 'docs/src/content/docs/reference/commands.md'
    - 'docs/src/content/docs/guides/cache-warmup.md'
    - 'docs/src/content/docs/guides/cache-purge.md'
---

# Console commands

- **Console commands** (registered when `symfony/console` is installed): `picasso:purge` calls `ImagePipeline::purge()` per path. `picasso:warmup` renders `imageData()` per path × `--preset` (or ad-hoc `--width`/`--sizes`…), collects every URL (srcsets, fallback, non-data placeholder), strips the host and router base URL, matches the router and calls `picasso.controller.image` (the decorated controller, so 1.x handling stays out) directly with a fresh `Request`, never through the kernel (no firewall, no listeners). URLs not matching `picasso_image` (Imgix, application routes) are skipped; it flushes `DeferredCacheWriter` after each image.
