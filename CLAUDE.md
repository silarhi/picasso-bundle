# CLAUDE.md

This file provides guidance for Claude Code when working on the PicassoBundle project.

## Project Overview

PicassoBundle is a Symfony bundle that provides responsive image components, inspired by Next.js Image. It generates optimized `<picture>` elements with multiple formats, srcset, and blur placeholders.

## Tech Stack

- **Language**: PHP 8.2+
- **Framework**: Symfony 6.4 / 7.0 / 8.0; the runtime code requires `symfony/http-foundation`, `symfony/http-kernel`,
  `symfony/routing`, `symfony/service-contracts`, `symfony/deprecation-contracts` and `psr/container` only
- **Dev**: `symfony/framework-bundle`, `symfony/dependency-injection`, `symfony/config` (only `PicassoBundle.php` and
  `src/DependencyInjection/` use them; registering the bundle needs the framework, installing it does not)
- **Optional**: Symfony UX Twig Component 2.13+ (`<twig:Picasso:Image>`), TwigBundle (Twig functions), League Glide (local transforms), Imgix (CDN transforms), Flysystem, VichUploaderBundle

## Topic Rules

Detailed notes live in `.claude/rules/` and load automatically when a matching file is read. When planning or
starting something new before opening such a file, read the rule first.

| Rule                   | Covers                                                            | Loads with                                                                            |
| ---------------------- | ----------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| `loaders.md`           | Built-in loaders, chain, manifests, versions, delegation          | `src/Loader`, `src/Attribute/AsImageLoader.php`, …                                    |
| `sources.md`           | Sources of servable loaders, `StorageFailure`                     | `src/Source`, …                                                                       |
| `transformers.md`      | Glide, Imgix, signatures, public cache, CDN, URL templates        | `src/Transformer`, `src/Attribute/AsImageTransformer.php`, …                          |
| `serving.md`           | URL aliases, private images, HTTP cache headers                   | `src/Controller/ImageController.php`, `src/Controller/*ExceptionFactory.php`, …       |
| `legacy-urls.md`       | 1.x URLs and their redirects                                      | `src/Controller/LegacyUrlController.php`, `src/Service/LegacyMetadataResolver.php`, … |
| `rendering-options.md` | Modifiers, fit, formats, layouts, presets, art direction, preload | `src/Service/ImageHelper*.php`, `src/Service/ImageLayout.php`, …                      |
| `twig.md`              | Component, Twig functions, optional Twig, placeholder removal     | `src/Twig`, `templates/image.html.twig`, …                                            |
| `placeholders.md`      | Transformer and BlurHash placeholders                             | `src/Placeholder`, `src/Attribute/AsPlaceholder.php`, …                               |
| `commands.md`          | `picasso:warmup` and `picasso:purge`                              | `src/Command`, …                                                                      |
| `data-collector.md`    | Web profiler collector and its decorators                         | `src/DataCollector`, `templates/Collector`, …                                         |
| `exceptions.md`        | Domain exceptions: which one to throw                             | `src/Exception`, `src/Controller/*ExceptionFactory.php`, …                            |
| `phpstan-types.md`     | PHPStan type aliases, when to add one                             | `phpstan.neon`, `src/Service/MetadataGuesserInterface.php`, …                         |
| `dependencies.md`      | Version ranges, QA tools bumps, verified floors                   | `composer.json`                                                                       |
| `ci.md`                | Laminas CI matrix, extra checks, coverage                         | `.github/workflows`, `.laminas-ci.json`                                               |

Applies everywhere, even outside those paths:

- **Exceptions**: throw a domain exception implementing `PicassoExceptionInterface`, never a generic PHP one; a new
  one goes in the table of `exceptions.md`.
- **Names inside, aliases on the wire**: contexts, registries, `ImagePipeline`, purges and the collector only see
  loader and transformer names; only `GlideTransformer`, `ImageController` and `LegacyUrlController` translate
  aliases (see `serving.md`).
- **HTTP cache headers** belong to `ImageController`, never to transformers (see `serving.md`).
- **No 1.x code** in `ImageController`, `serve()`, rendering or the config tree (see `legacy-urls.md`).
- **Type aliases**: a structured type used in 2+ files is defined once and imported (see `phpstan-types.md`).
- **Dependencies**: integration libraries keep wide version ranges, a changed floor is checked with
  `composer update --prefer-lowest` (see `dependencies.md`).

## Repository Structure

```
src/
├── Attribute/          # AsImageLoader, AsImageTransformer, AsPlaceholder attributes
├── Command/            # WarmupCommand (picasso:warmup), PurgeCommand (picasso:purge),
│                       #   PathsInput (@internal: paths from arguments or stdin)
├── Controller/         # ImageController (serves transformed images), NotFoundExceptionFactory (@internal: 404s
│                       #   following error_max_age), ServiceUnavailableExceptionFactory (@internal: uncacheable
│                       #   503s of unavailable sources), LegacyUrlController (@internal: redirects 1.x URLs)
├── DependencyInjection/ # VichLoaderPass (binds each vich loader to its VichUploader mapping),
│                       #   UrlAliasPass (collects loader/transformer url_alias from their tags),
│                       #   PresetModifiersPass (checks preset modifiers against their transformer)
├── DataCollector/      # PicassoDataCollector + CollectingImageHelper, CollectingMetadataGuesser decorators
│                       #   (web profiler integration)
│   └── Dto/            #   RenderEntry, UrlEntry, MetadataEntry, Totals (collector payload DTOs)
├── Dto/                # Image, ImagePreset, ImageReference, ImageRenderData, ImageSource, ImageTransformation, SrcsetEntry
├── Exception/          # Domain exceptions (PicassoExceptionInterface and implementations)
├── Loader/             # FilesystemLoader, FlysystemLoader, FlysystemRegistry, UrlLoader, AssetMapperLoader,
│                       #   VichUploaderLoader, VichMappingHelper, ChainLoader, JsonManifest (@internal: build
│                       #   manifests of filesystem loaders) + interfaces
│                       #   (ImageLoaderInterface, ServableLoaderInterface, VichMappingHelperInterface)
├── Placeholder/        # TransformerPlaceholder, BlurHashPlaceholder + PlaceholderInterface
├── Source/             # ImageSourceInterface + LocalImageSource, FlysystemImageSource, HttpImageSource,
│                       #   AssetMapperImageSource
│                       #   (read access to originals for local transformers),
│                       #   ImageSourceFlysystemAdapter (read-only Flysystem bridge used by Glide) and
│                       #   StorageFailure (@internal: transient vs. definitive Flysystem failures)
├── Service/            # CacheKeyGenerator, ImageHelper, ImageHelperInterface, ImagePipeline,
│                       #   LoaderRegistry, TransformerRegistry, PlaceholderRegistry, PresetRegistry,
│                       #   SrcsetGenerator, MetadataGuesser, MetadataGuesserInterface,
│                       #   LegacyMetadataResolver (@internal: 1.x "_metadata" tokens → loader),
│                       #   UrlAliases (loader/transformer names ↔ their URL segments),
│                       #   ImageServer (serves images from the application's own routes),
│                       #   TransformerContextFactory (@internal: transformer context, route checks),
│                       #   ImagePreloader (@internal: Link preload of priority images, symfony/web-link),
│                       #   ImageLayout (@internal: sizes, widest candidate and style of a layout)
├── Transformer/        # GlideTransformer, ImgixTransformer + interfaces
│                       #   (ImageTransformerInterface, LocalTransformerInterface, PurgableTransformerInterface,
│                       #   FormatNegotiatingTransformerInterface, ModifierAwareTransformerInterface),
│                       #   DeferredCacheWriter (@internal: kernel.terminate upload of Glide misses),
│                       #   GlideResponseFactory (@internal: Glide responses in two storage calls),
│                       #   GlideSignature (HMAC-SHA256 Glide URL signatures, key rotation, legacy MD5 until 3.0),
│                       #   UrlTemplates (@internal: memoized router output for Glide URLs)
├── Twig/
│   ├── Component/      # ImageComponent (Picasso:Image Twig component)
│   └── Extension/      # PicassoExtension (picasso_image_url, picasso_image Twig functions)
└── PicassoBundle.php   # Bundle class with configuration tree and service wiring
config/
└── routes.php          # Bundle routes
templates/
├── image.html.twig     # Generic <picture>/<img> render template (used by function and component)
├── components/
│   └── Image.html.twig # Twig component template (thin wrapper around image.html.twig)
└── Collector/
    └── picasso.html.twig # Web profiler toolbar/panel template (opt-in via picasso.collector: true)
tests/                  # PHPUnit tests mirroring src/ structure (`unit` suite); tests/Functional/ (kernels) is the
                        #   `functional` suite; Fixtures/ServiceLocator is the PSR-11 locator of the unit tests
benchmarks/             # Stress benchmarks (run.php, BenchKernel, CountingStorage) + Dockerfile (official
                        #   php:8.4-cli-alpine with gd, imagick, vips) for Linux numbers; var/ is generated and ignored
```

## Build & Test Commands

```bash
# Install dependencies
composer install

# Run tests (both suites; --testsuite unit or --testsuite functional for one)
vendor/bin/phpunit

# What the "PHPUnit without the bundle dependencies" CI job runs, once the framework, DI and Config are removed
vendor/bin/phpunit --testsuite unit --exclude-group bundle --no-coverage

# Static analysis (level: max)
vendor/bin/phpstan analyse

# Code style check
vendor/bin/php-cs-fixer fix --dry-run --diff

# Code style fix
vendor/bin/php-cs-fixer fix

# Twig code style
vendor/bin/twig-cs-fixer lint

# Code modernization check
vendor/bin/rector process --dry-run

# composer.json validation + normalization check
composer validate --strict
composer normalize --dry-run

# composer.json normalization fix
composer normalize

# Stress benchmarks (Markdown tables; see docs/src/content/docs/concepts/performance.md)
XDEBUG_MODE=off php -d opcache.enable_cli=1 benchmarks/run.php [render|hit|notfound|miss|crawl|herd|memory]
docker build -f benchmarks/Dockerfile -t picasso-bench . && docker run --rm picasso-bench [scenario ...]
```

The JS tooling (husky + lint-staged at the root, the Starlight site in `docs/`) uses pnpm: its version is pinned by `packageManager` in each `package.json`, and a `pnpm-workspace.yaml` `allowBuilds` list would name the dependencies allowed to run install scripts (none needs one today).

## Architecture Notes

- **Registries** (`LoaderRegistry`, `TransformerRegistry`, `PlaceholderRegistry`) use Symfony service locators for lazy-loading.
- **ImagePipeline** orchestrates loader + transformer for the Twig function. Also provides a `purge()` convenience method that resolves loader/transformer names and delegates to `PurgableTransformerInterface::purge()`.
    - `resolveTransformerName(?transformer, ?loaderName)` is the **only** transformer resolution: the given transformer, else the loader's `default_transformer`, else the global `default_transformer`. `url()`, `purge()`, `ImageHelper::imageData()`, `ImageServer::serve()` and `CollectingImageHelper` all call it with the resolved name of the _requested_ loader (never a chain's delegate). Do not reimplement it: Glide URLs are signed with the transformer's key, so a URL generated with one resolution and served with another 404s. A null `loaderName` skips loader defaults.
- All bundle configuration and service wiring lives in `PicassoBundle.php` (uses `AbstractBundle`).

## Coding Conventions

- Strict types everywhere: `declare(strict_types=1)` in all PHP files
- PSR-4 autoloading under `Silarhi\PicassoBundle\`
- Code style enforced by PHP-CS-Fixer (`.php-cs-fixer.dist.php`) — uses `@Symfony` and `@Symfony:risky` rulesets
- Static analysis enforced by PHPStan (`phpstan.neon`) at **level max**
- Twig style enforced by Twig-CS-Fixer (`.twig-cs-fixer.php`)
- Code modernization managed by Rector (`rector.php`) — targets PHP 8.2+, includes deadCode, codeQuality, and typeDeclarations rulesets

### Dependency Constraints

- **No framework at runtime.** Only `PicassoBundle.php` and `src/DependencyInjection/` may use
  `symfony/dependency-injection`, `symfony/config` or FrameworkBundle services (`router`, `cache.app`, `asset_mapper`,
  `request_stack`, `debug.stopwatch`...); the rest of `src/` never imports `Symfony\Bundle\` nor the DI/Config
  components, so applications without a kernel build the services by hand (README "Without the bundle"). A package the
  core always needs goes in `require`; one only an optional feature needs (Glide, Flysystem, Vich, AssetMapper, lock,
  web-link, console, Twig, PSR-6 cache, stopwatch) stays in `require-dev` + `suggest`, behind a nullable argument or a
  `class_exists()`/`interface_exists()` check in the bundle class. A test needing DI, Config or a dev package that
  requires them gets `#[Group('bundle')]`; a test extending a FrameworkBundle class goes in `tests/Functional/`.

Version ranges, QA tools and verified floors: see `.claude/rules/dependencies.md`.

## API Documentation

Update the documentation when adding or modifying public API. This includes any change to interfaces, public methods, configuration options, DTOs, attributes, Twig functions/components, or controller routes.

When making API changes, update the following:

1. **`docs/`** — The documentation site (picasso-bundle.silarhi.dev): update the guides, the configuration and component references. Keep `README.md` short: touch its features list or quick start only when they change.
2. **`CLAUDE.md`** — Update the relevant sections:
    - The sections moved to `.claude/rules/` (Topic Rules) are updated in their rule file.
    - **Repository Structure** — Add new files/directories or update descriptions.
    - **Architecture Notes** — Document new or changed services, interfaces, and their roles.
    - **Domain Exceptions** table — Add entries for any new exception classes.
    - **PHPStan Custom Types** tables — Add entries for new type aliases.
    - **Common Patterns** — Update or add patterns for new extension points.
3. **PHPDoc blocks** — Ensure all public and protected methods on interfaces and services have accurate `@param`, `@return`, and `@throws` annotations.
4. **Bundle configuration** — When adding or changing config options in `PicassoBundle::configure()`, document the new options in both `docs/src/content/docs/reference/configuration.mdx` (with a `<Since version="X.Y" />` badge) and the Architecture Notes.
5. **`CHANGELOG.md`** — Add an entry to the top section, titled with the next release, never a bare `[Unreleased]` section: the next minor (`## [X.Y.Z] - Unreleased`, link `[X.Y.Z]: …/compare/vA.B.C...HEAD`), or the next major when the change is a BC break. Follow [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) sections (Added, Changed, Deprecated, Removed, Fixed, Security). When tagging the release, replace `Unreleased` with the release date and `HEAD` in its compare link with the tag. Prefix breaking changes with **BC break:** and say what consumers must change. Skip dependency bumps, CI and tooling changes.

**Checklist for API changes:**

- [ ] `docs/` reflects the current public API and configuration
- [ ] `CHANGELOG.md` has an entry in the next release section for every user-facing change
- [ ] `CLAUDE.md` sections are up to date (structure, architecture, exceptions, types, patterns)
- [ ] PHPDoc annotations are accurate on all affected interfaces and classes
- [ ] New extension points (loaders, transformers, placeholders) have a corresponding entry in Common Patterns
- [ ] New exceptions are added to the Domain Exceptions table and implement `PicassoExceptionInterface`

## Common Patterns

- **Adding a new loader**: Create a class implementing `ImageLoaderInterface` (or `ServableLoaderInterface` if local transformers should serve its images), add `#[AsImageLoader('name')]`, and it auto-registers. A loader delegating to other loaders sets `Image::$loader` on what it returns.
- **Adding a new source**: Implement `ImageSourceInterface` (`exists()` + `readStream()`) and return it from a servable loader's `getSource()`. Glide reads it through `ImageSourceFlysystemAdapter`, so no Flysystem adapter is needed.
- **Adding a new transformer**: Create a class implementing `ImageTransformerInterface` (or `LocalTransformerInterface` for local serving, `PurgableTransformerInterface` for cache purge support, `FormatNegotiatingTransformerInterface` when the service picks the format from the browser, `ModifierAwareTransformerInterface` to check preset modifiers when the container is compiled), add `#[AsImageTransformer('name')]`, and it auto-registers.
- **Serving private images**: mark the loader `private`, call `ImageServer::serve()` from a route guarded by the application (voters), and render with `route` + `routeParameters`. Only local transformers that read `route` from their context (Glide) can generate such URLs.
- **Adding a new placeholder**: Create a class implementing `PlaceholderInterface`, add `#[AsPlaceholder('name')]`, and it auto-registers. Alternatively, configure via `type: service` in the `placeholders` config.
- **Adding a rendering option**: prefer a modifier (Glide vocabulary, mapped by Imgix) or a preset key over a new `ImageHelper` parameter; a new parameter goes at the end of `ImageHelperInterface`, `ImageHelper`, `CollectingImageHelper`, `PicassoExtension::renderImage()` and `ImageComponent`.
- **Bundle configuration**: All config options are defined in `PicassoBundle::configure()` and wired in `PicassoBundle::loadExtension()`.
