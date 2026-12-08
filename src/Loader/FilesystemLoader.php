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
use function hash;
use function preg_match;

use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Source\LocalImageSource;

use function str_starts_with;
use function strcspn;
use function strlen;
use function substr;

/**
 * Reads images from one local directory.
 *
 * A path may be a URL path from `asset()` or a manifest: its query string and
 * fragment are not part of the file name. The query string (`?d12f1ae5`, `?v=3`)
 * becomes the version of the image, so its variants change with it.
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

    public function __construct(string $path)
    {
        $this->source = new LocalImageSource($path);
    }

    public function load(ImageReference $reference, bool $withMetadata = false): Image
    {
        $path = $reference->path ?? '';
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

    public function getSource(): LocalImageSource
    {
        return $this->source;
    }
}
