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

namespace Silarhi\PicassoBundle\DataCollector;

use Override;
use Silarhi\PicassoBundle\Dto\ImageRenderData;
use Silarhi\PicassoBundle\Dto\ImageTransformation;
use Silarhi\PicassoBundle\Service\ImageHelperInterface;
use Silarhi\PicassoBundle\Service\ImagePipeline;
use Silarhi\PicassoBundle\Service\PresetRegistry;

/**
 * Decorates ImageHelperInterface to record calls into the Picasso data collector.
 *
 * Only registered when the bundle's `collector` option is enabled.
 */
final readonly class CollectingImageHelper implements ImageHelperInterface
{
    public function __construct(
        private ImageHelperInterface $inner,
        private PicassoDataCollector $collector,
        private ImagePipeline $pipeline,
        private PresetRegistry $presetRegistry = new PresetRegistry(),
    ) {
    }

    #[Override]
    public function imageUrl(
        string $path,
        ?int $width = null,
        ?int $height = null,
        ?string $format = null,
        ?int $quality = null,
        ?string $fit = null,
        ?int $blur = null,
        ?int $dpr = null,
        ?string $loader = null,
        ?string $transformer = null,
        array $context = [],
        ?string $route = null,
        array $routeParameters = [],
        array $modifiers = [],
        ?string $preset = null,
    ): string {
        $start = microtime(true);
        $url = $this->inner->imageUrl(
            path: $path,
            width: $width,
            height: $height,
            format: $format,
            quality: $quality,
            fit: $fit,
            blur: $blur,
            dpr: $dpr,
            loader: $loader,
            transformer: $transformer,
            context: $context,
            route: $route,
            routeParameters: $routeParameters,
            modifiers: $modifiers,
            preset: $preset,
        );
        $duration = (microtime(true) - $start) * 1000;

        // The inner call resolved these same names without throwing, so resolution cannot fail here.
        [$loaderName, $transformerName] = $this->resolveNames($loader, $transformer, $preset);
        $this->collector->collectImageUrl(
            src: $path,
            loader: $loaderName,
            transformer: $transformerName,
            transformation: new ImageTransformation(
                width: $width,
                height: $height,
                format: $format,
                quality: $quality,
                fit: $fit,
                blur: $blur,
                dpr: $dpr,
                modifiers: $modifiers,
            ),
            url: $url,
            duration: $duration,
        );

        return $url;
    }

    #[Override]
    public function imageData(
        ?string $src = null,
        ?int $width = null,
        ?int $height = null,
        ?string $sizes = null,
        ?string $loader = null,
        ?string $transformer = null,
        ?int $quality = null,
        ?string $fit = null,
        string|bool|null $placeholder = null,
        ?string $placeholderData = null,
        bool $priority = false,
        ?string $loading = null,
        ?string $fetchPriority = null,
        bool $unoptimized = false,
        ?int $sourceWidth = null,
        ?int $sourceHeight = null,
        ?bool $resolveMetadata = null,
        array $context = [],
        array $attributes = [],
        ?string $route = null,
        array $routeParameters = [],
        array $modifiers = [],
        ?string $preset = null,
        array $artDirection = [],
        ?array $formats = null,
        ?string $layout = null,
    ): ImageRenderData {
        $start = microtime(true);
        $data = $this->inner->imageData(
            src: $src,
            width: $width,
            height: $height,
            sizes: $sizes,
            loader: $loader,
            transformer: $transformer,
            quality: $quality,
            fit: $fit,
            placeholder: $placeholder,
            placeholderData: $placeholderData,
            priority: $priority,
            loading: $loading,
            fetchPriority: $fetchPriority,
            unoptimized: $unoptimized,
            sourceWidth: $sourceWidth,
            sourceHeight: $sourceHeight,
            resolveMetadata: $resolveMetadata,
            context: $context,
            attributes: $attributes,
            route: $route,
            routeParameters: $routeParameters,
            modifiers: $modifiers,
            preset: $preset,
            artDirection: $artDirection,
            formats: $formats,
            layout: $layout,
        );
        $duration = (microtime(true) - $start) * 1000;

        $this->collector->collectImageRender(
            src: $src,
            data: $data,
            duration: $duration,
        );

        return $data;
    }

    #[Override]
    public function imageSet(
        ?string $src = null,
        ?int $width = null,
        ?int $height = null,
        array $densities = [1, 2],
        ?string $loader = null,
        ?string $transformer = null,
        ?int $quality = null,
        ?string $fit = null,
        array $modifiers = [],
        ?int $sourceWidth = null,
        ?int $sourceHeight = null,
        ?bool $resolveMetadata = null,
        array $context = [],
        ?string $route = null,
        array $routeParameters = [],
        ?string $preset = null,
        ?array $formats = null,
    ): string {
        $start = microtime(true);
        $imageSet = $this->inner->imageSet(
            src: $src,
            width: $width,
            height: $height,
            densities: $densities,
            loader: $loader,
            transformer: $transformer,
            quality: $quality,
            fit: $fit,
            modifiers: $modifiers,
            sourceWidth: $sourceWidth,
            sourceHeight: $sourceHeight,
            resolveMetadata: $resolveMetadata,
            context: $context,
            route: $route,
            routeParameters: $routeParameters,
            preset: $preset,
            formats: $formats,
        );
        $duration = (microtime(true) - $start) * 1000;

        // Recorded as a URL call: an image-set() is the URLs of one image
        [$loaderName, $transformerName] = $this->resolveNames($loader, $transformer, $preset);
        $this->collector->collectImageUrl(
            src: $src ?? '',
            loader: $loaderName,
            transformer: $transformerName,
            transformation: new ImageTransformation(
                width: $width,
                height: $height,
                quality: $quality,
                fit: $fit,
                modifiers: $modifiers,
            ),
            url: $imageSet,
            duration: $duration,
        );

        return $imageSet;
    }

    /**
     * The loader and transformer names the inner helper resolved: the given ones, else the preset's, else the defaults.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveNames(?string $loader, ?string $transformer, ?string $preset): array
    {
        $presetOptions = null !== $preset ? $this->presetRegistry->get($preset) : null;
        $loaderName = $this->pipeline->resolveLoaderName($loader ?? $presetOptions?->loader);

        return [$loaderName, $this->pipeline->resolveTransformerName($transformer ?? $presetOptions?->transformer, $loaderName)];
    }
}
