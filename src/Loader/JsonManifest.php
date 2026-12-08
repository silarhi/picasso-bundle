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

use function is_array;
use function is_string;

use JsonException;
use Silarhi\PicassoBundle\Exception\InvalidConfigurationException;

use function sprintf;

/**
 * A JSON manifest of a front-end build (Webpack Encore's manifest.json, AssetMapper's compiled manifest.json): logical
 * paths mapped to the public paths of the built files. Read once, on the first lookup.
 *
 * @internal
 */
final class JsonManifest
{
    /** @var array<string, string>|null */
    private ?array $entries = null;

    public function __construct(
        private readonly string $file,
    ) {
    }

    /**
     * The public path of a logical path, null when the manifest does not list it.
     *
     * @throws InvalidConfigurationException When the manifest is missing or is not a JSON object
     */
    public function get(string $logicalPath): ?string
    {
        return ($this->entries ??= $this->read())[$logicalPath] ?? null;
    }

    /**
     * @return array<string, string>
     */
    private function read(): array
    {
        $contents = is_file($this->file) ? @file_get_contents($this->file) : false;
        if (false === $contents) {
            throw new InvalidConfigurationException(sprintf('The manifest "%s" does not exist: build the front-end assets, or remove the "manifest" option of the loader.', $this->file));
        }

        try {
            $entries = json_decode($contents, true, flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidConfigurationException(sprintf('The manifest "%s" is not valid JSON: %s.', $this->file, $e->getMessage()), previous: $e);
        }

        if (!is_array($entries)) {
            throw new InvalidConfigurationException(sprintf('The manifest "%s" must be a JSON object mapping logical paths to public paths.', $this->file));
        }

        return array_filter($entries, static fn (mixed $publicPath, int|string $logicalPath): bool => is_string($logicalPath) && is_string($publicPath), \ARRAY_FILTER_USE_BOTH);
    }
}
