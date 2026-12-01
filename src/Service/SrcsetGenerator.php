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

namespace Silarhi\PicassoBundle\Service;

use Silarhi\PicassoBundle\Dto\Image;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Dto\SrcsetEntry;
use Silarhi\PicassoBundle\Transformer\ImageTransformerInterface;

/**
 * @phpstan-import-type TransformerContext from ImageTransformerInterface
 */
class SrcsetGenerator
{
    /**
     * @param int[] $deviceSizes Breakpoint widths for responsive images
     * @param int[] $imageSizes  Smaller widths for fixed/icon images
     */
    public function __construct(
        private readonly array $deviceSizes,
        private readonly array $imageSizes,
        private readonly ?int $defaultQuality,
        private readonly ?string $defaultFit,
    ) {
    }

    /**
     * Determine which widths to include in the srcset.
     *
     * @param int|null $maxWidth Widest candidate of a responsive srcset, itself a candidate (e.g. twice the width of an
     *                           image never displayed wider than its width)
     *
     * @return int[]
     */
    public function getWidths(?string $sizes, ?int $width, ?int $maxWidth = null): array
    {
        if (null !== $width && null === $sizes) {
            return [$width, $width * 2];
        }

        if (null === $maxWidth) {
            return $this->getAllWidths();
        }

        $widths = [...array_filter($this->getAllWidths(), static fn (int $w): bool => $w < $maxWidth), ...(null !== $width ? [$width] : []), $maxWidth];
        sort($widths);

        return array_values(array_unique($widths));
    }

    /**
     * @return int[]
     */
    private function getAllWidths(): array
    {
        $widths = array_merge($this->deviceSizes, $this->imageSizes);
        sort($widths);

        return array_values(array_unique($widths));
    }

    /**
     * Generate srcset entries for a given image and format.
     *
     * @param TransformerContext        $context
     * @param array<string, int|string> $modifiers
     * @param int|null                  $maxWidth  Widest candidate of a responsive srcset (see getWidths())
     *
     * @return SrcsetEntry[]
     */
    public function generateSrcset(
        ImageTransformerInterface $transformer,
        Image $image,
        ?string $format,
        ?int $width = null,
        ?int $height = null,
        ?string $sizes = null,
        ?int $quality = null,
        ?string $fit = null,
        array $context = [],
        ?int $sourceWidth = null,
        ?int $sourceHeight = null,
        array $modifiers = [],
        ?int $maxWidth = null,
    ): array {
        $quality ??= $this->defaultQuality;
        $fit ??= $this->defaultFit;
        $widths = $this->getWidths($sizes, $width, $maxWidth);
        $isFixed = null === $sizes && null !== $width;

        // Prevent upscaling: cap widths to source width, and for a crop with a given ratio,
        // to the width whose height matches the source height
        $maxWidth = null !== $sourceWidth && $sourceWidth > 0 ? $sourceWidth : null;
        if (null !== $sourceHeight && $sourceHeight > 0 && null !== $width && $width > 0 && null !== $height && $height > 0) {
            $maxWidthForHeight = max(1, (int) floor($sourceHeight * $width / $height));
            $maxWidth = null === $maxWidth ? $maxWidthForHeight : min($maxWidth, $maxWidthForHeight);
        }
        if (null !== $maxWidth) {
            $widths = array_values(array_unique(array_map(
                static fn (int $w): int => min($w, $maxWidth),
                $widths,
            )));
        }
        $entries = [];

        foreach ($widths as $index => $w) {
            // Every candidate keeps the requested aspect ratio, like the fallback src: without a height,
            // a responsive candidate would come out in the source's ratio (and size) instead of the crop
            $h = null;
            if (null !== $width && $width > 0 && null !== $height && $height > 0) {
                $h = (int) round($w * $height / $width);
            }

            $transformation = new ImageTransformation(
                width: $w,
                height: $h,
                format: $format,
                quality: $quality,
                fit: $fit,
                modifiers: $modifiers,
            );

            $url = $transformer->url($image, $transformation, $context);
            $descriptor = $isFixed ? ($index + 1) . 'x' : $w . 'w';

            $entries[] = new SrcsetEntry($url, $descriptor);
        }

        return $entries;
    }

    /**
     * Build the srcset attribute string from entries.
     *
     * @param SrcsetEntry[] $entries
     */
    public function buildSrcsetString(array $entries): string
    {
        return implode(', ', array_map(
            static fn (SrcsetEntry $entry): string => $entry->toString(),
            $entries,
        ));
    }

    /**
     * Get the fallback src URL.
     *
     * @param TransformerContext        $context
     * @param array<string, int|string> $modifiers
     */
    public function getFallbackUrl(
        ImageTransformerInterface $transformer,
        Image $image,
        ?string $format,
        ?int $width = null,
        ?int $height = null,
        ?int $quality = null,
        ?string $fit = null,
        array $context = [],
        array $modifiers = [],
    ): string {
        $quality ??= $this->defaultQuality;
        $fit ??= $this->defaultFit;

        return $transformer->url($image, new ImageTransformation(
            width: $width,
            height: $height,
            format: $format,
            quality: $quality,
            fit: $fit,
            modifiers: $modifiers,
        ), $context);
    }
}
