---
paths:
    - 'composer.json'
---

# Dependency Constraints

- **Integration libraries** (symfony/_, league/_, imagine, vich, psr/\*, kornrunner/blurhash) keep **wide version ranges** (e.g. `^6.4 || ^7.0 || ^8.0`) so the CI matrix genuinely tests from the lowest to the latest supported versions. Never bump their floors to the currently installed version.
- **QA tools** (php-cs-fixer, phpstan/\*, phpunit, rector, twig-cs-fixer, composer-normalize) are bumped to current versions via `composer bump:tools`.
- `intervention/image-driver-vips` (Glide `vips` driver) is not a dev dependency on purpose: it pulls `jcupitt/vips`, which needs `ext-ffi` and libvips, absent from the CI images. The driver tests skip when it cannot run; install it locally (`composer require --dev intervention/image-driver-vips` then revert `composer.json`) to run them.
- `config.bump-after-update` was removed on purpose: it bumped **all** dev dependencies after every `composer update`, including integration libraries — do not re-add it.
- Floors are empirically verified: when changing a floor, run `composer update --prefer-lowest && vendor/bin/phpunit` locally. Known hard floors:
    - `league/glide ^2.3` — needs `Server::setCachePathCallable`.
    - `league/flysystem-bundle ^2.1` — 2.0 only supports Symfony 4/5. Tests must stick to flysystem v2-compatible APIs (`fileExists`, not the v3-only `directoryExists`).
    - `vich/uploader-bundle ^2.9 || ^3.0` — floor: tests use `Metadata\Driver\AttributeDriver` and fixtures use the `Mapping\Attribute` namespace, both introduced in 2.9. v3 is supported too (it needs PHP ≥8.3, so composer falls back to v2 on PHP 8.2). v3 makes `PropertyMappingFactory` return `PropertyMappingInterface` instead of the concrete `PropertyMapping`; `VichMappingHelper` therefore keeps resolved mappings in **local variables** only — naming either type in a signature would break the other version.
    - `kornrunner/blurhash ^1.2` — 1.0/1.1 declare PHP `^7.x` only and can never install on this bundle's PHP ≥8.2.
