<?php

declare(strict_types=1);

/*
 * This file is part of the Picasso Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\PicassoBundle\Loader;

use function count;
use function dirname;
use function hash;
use function preg_match;

use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Source\LocalImageSource;

use function str_contains;
use function str_starts_with;
use function strcspn;
use function strlen;
use function strpos;
use function substr;

/**
 * Reads images from one local directory.
 *
 * A path may be a URL path from `asset()` or a manifest: its query string and
 * fragment are not part of the file name. The query string (`?d12f1ae5`, `?v=3`)
 * becomes the version of the image, so its variants change with it.
 *
 * With a JSON manifest (Webpack Encore's, or AssetMapper's compiled one), a path the manifest lists is read from the
 * built file it maps to ("build/logo.png" → "build/logo.3f2a1c.png"): templates give logical paths, and the hash in
 * the file name changes the variants with the content.
 */
final readonly class FilesystemLoader implements ServableLoaderInterface
{
    /**
     * A query string kept as the version as is: no character URLs or file names
     * treat specially, and no leading dot (a hidden file name).
     */
    private const TOKEN = '/^[A-Za-z0-9_-][A-Za-z0-9._-]{0,63}$/';

    /**
     * The param of a query holding only a version (`?v=3`), as a static version
     * strategy with `version_format: '%%s?v=%%s'` writes it.
     */
    private const VERSION_PARAM = 'v';

    private LocalImageSource $source;

    private ?JsonManifest $manifest;

    /**
     * Directory of the manifest relative to the loader directory ("build" for public/build/manifest.json), the
     * segment from which a public path is a file path; null when the manifest lies elsewhere.
     */
    private ?string $manifestDirectory;

    /**
     * @param string      $path     Directory the images are read from
     * @param string|null $manifest JSON manifest mapping logical paths to the public paths of built files, which are
     *                              read from this directory (e.g. "%kernel.project_dir%/public/build/manifest.json")
     */
    public function __construct(string $path, ?string $manifest = null)
    {
        $this->source = new LocalImageSource($path);
        $this->manifest = null !== $manifest ? new JsonManifest($manifest) : null;
        $this->manifestDirectory = null !== $manifest ? $this->relativeDirectory($path, dirname($manifest)) : null;
    }

    public function load(ImageReference $reference, bool $withMetadata = false): Image
    {
        $path = $reference->path ?? '';
        if ($this->manifest instanceof JsonManifest) {
            $path = $this->resolveManifestPath($this->manifest, $path);
        }

        $end = strcspn($path, '?#');
        $version = $this->version(substr($path, $end));
        $path = ltrim(substr($path, 0, $end), '/');

        if (!$this->source->exists($path)) {
            return new Image(path: $path, version: $version);
        }

        return new Image(path: $path, stream: fn () => $this->source->readStream($path), version: $version);
    }

    /**
     * The version a query string stands for, null without one:
     *
     * - the query itself when it is a token safe in URLs and file names (`?d12f1ae5`);
     * - the value of a lone `v` param when it is such a token (`?v=3`);
     * - else a hash of its params, sorted so their order does not matter (`?b=2&a=1` is `?a=1&b=2`).
     *
     * @param string $suffix What follows the file name: "?query#fragment", "?query", "#fragment" or ""
     */
    private function version(string $suffix): ?string
    {
        if (!str_starts_with($suffix, '?')) {
            return null;
        }

        $query = substr($suffix, 1, strcspn($suffix, '#') - 1);
        if (1 === preg_match(self::TOKEN, $query)) {
            return $query;
        }

        $params = array_values(array_filter(explode('&', $query), static fn (string $param): bool => '' !== $param));
        if ([] === $params) {
            return null;
        }

        if (1 === count($params) && str_starts_with($params[0], self::VERSION_PARAM . '=')) {
            $value = substr($params[0], strlen(self::VERSION_PARAM . '='));
            if (1 === preg_match(self::TOKEN, $value)) {
                return $value;
            }
        }

        sort($params, \SORT_STRING);

        return hash('xxh3', implode('&', $params));
    }

    /**
     * The built file a manifest maps a logical path to, with the query string of the public path (a version), or the
     * path unchanged when the manifest does not list it.
     *
     * A public path holds what precedes the build directory in URLs: a base path ("/myapp/build/logo.3f2a1c.png", for
     * an application in a subdirectory) or a CDN origin ("https://cdn.example.com/build/…"). The file path starts at
     * the manifest's directory; should that name appear several times, the first file path that exists wins.
     */
    private function resolveManifestPath(JsonManifest $manifest, string $path): string
    {
        $publicPath = $manifest->get(ltrim(substr($path, 0, strcspn($path, '?#')), '/'));
        if (null === $publicPath) {
            return $path;
        }

        $end = strcspn($publicPath, '?#');
        $url = substr($publicPath, 0, $end);
        if (str_starts_with($url, '//') || str_contains($url, '://')) {
            $url = (string) parse_url($url, \PHP_URL_PATH);
        }
        $url = '/' . ltrim($url, '/');

        $candidates = [];
        if (null !== $this->manifestDirectory && '' !== $this->manifestDirectory) {
            $needle = '/' . $this->manifestDirectory . '/';
            for ($position = strpos($url, $needle); false !== $position; $position = strpos($url, $needle, $position + 1)) {
                $candidates[] = substr($url, $position + 1);
            }
        }

        $file = $candidates[0] ?? ltrim($url, '/');
        if (count($candidates) > 1) {
            foreach ($candidates as $candidate) {
                if ($this->source->exists($candidate)) {
                    $file = $candidate;
                    break;
                }
            }
        }

        return $file . substr($publicPath, $end);
    }

    /**
     * The path of a directory relative to another one, "" when they are the same, null when it lies outside.
     */
    private function relativeDirectory(string $root, string $directory): ?string
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        $directory = rtrim(str_replace('\\', '/', $directory), '/');

        if ($directory === $root) {
            return '';
        }

        return str_starts_with($directory, $root . '/') ? substr($directory, strlen($root) + 1) : null;
    }

    public function getSource(): LocalImageSource
    {
        return $this->source;
    }
}
