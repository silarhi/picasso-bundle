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

use function hash;
use function preg_match;

use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageReference;
use Silarhi\PicassoBundle\Source\LocalImageSource;

use function str_starts_with;
use function strcspn;
use function substr;

/**
 * Reads images from one local directory.
 *
 * A path may be a URL path from `asset()` or a manifest: its query string and
 * fragment are not part of the file name. The query string (a version such as
 * `?v=3` or `?d12f1ae5`) becomes the version of the image, so its variants change
 * with it.
 */
final readonly class FilesystemLoader implements ServableLoaderInterface
{
    /**
     * A query string kept as the version as is: no character URLs or file names
     * treat specially, and no leading dot (a hidden file name).
     */
    private const TOKEN = '/^[A-Za-z0-9_-][A-Za-z0-9._-]{0,63}$/';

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
     * The version a query string stands for: the query itself when it is a token safe in URLs and file names
     * (`d12f1ae5`), else a hash of it (`v=3`). Null without a query.
     *
     * @param string $suffix What follows the file name: "?query#fragment", "?query", "#fragment" or ""
     */
    private function version(string $suffix): ?string
    {
        if (!str_starts_with($suffix, '?')) {
            return null;
        }

        $query = substr($suffix, 1, strcspn($suffix, '#') - 1);
        if ('' === $query) {
            return null;
        }

        return 1 === preg_match(self::TOKEN, $query) ? $query : hash('xxh3', $query);
    }

    public function getSource(): LocalImageSource
    {
        return $this->source;
    }
}
