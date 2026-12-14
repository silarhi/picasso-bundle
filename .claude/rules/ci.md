---
paths:
    - '.github/workflows/**'
    - '.laminas-ci.json'
---

# CI/CD

- Uses **Laminas CI Matrix Action** (`.github/workflows/continuous-integration.yml`)
- PHPStan runs in the matrix (lowest PHP, latest dependencies) and on the latest PHP ("PHPStan on the latest PHP" in `.laminas-ci.json`): ignore an error inline with `@phpstan-ignore`, or in `phpstan.neon` with `reportUnmatched: false` when only one of the two setups reports it
- Configured extensions: `gd`, `pcov`
- Ignores PHP platform requirements for PHP 8.4, 8.5, 8.6; PHPUnit is excluded on 8.6 and README Linting is excluded
- Additional checks (`.laminas-ci.json`, lowest PHP, latest dependencies): `composer validate --strict && composer normalize --dry-run --diff`, and
  "PHPUnit without the bundle dependencies": it removes `symfony/framework-bundle`, `symfony/dependency-injection`,
  `symfony/config` and the dev packages requiring them (`league/flysystem-bundle`, `symfony/twig-bundle`,
  `symfony/ux-twig-component`, `vich/uploader-bundle`), then runs the `unit` suite without the `bundle` group (the
  `DependencyInjection/` and Vich tests). The `functional` suite (its kernels need the framework) is left out
- Runs on: `ubuntu-latest`
- `coverage` job calls the reusable `silarhi/.github/.github/workflows/coverage-report.yml@main` (uploads `coverage/clover.xml` from the latest-deps PHPUnit jobs); a `CI passed` gate job aggregates `matrix` + `qa`
