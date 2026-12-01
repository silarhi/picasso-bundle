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

namespace Silarhi\PicassoBundle\Twig\Component;

use Silarhi\PicassoBundle\Dto\ImageSource;
use Silarhi\PicassoBundle\Service\ImageHelperInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent('Picasso:Image', template: '@Picasso/components/Image.html.twig')]
class ImageComponent
{
    /** The image path for the loader; null when the loader finds the image from the context (e.g. a VichUploader entity). */
    public ?string $src = null;

    /** @var array<string, mixed> Extra context passed to the loader (e.g. entity, field for Vich). */
    public array $context = [];

    /** Explicit source width in pixels (skips metadata detection). */
    public ?int $sourceWidth = null;

    /** Explicit source height in pixels (skips metadata detection). */
    public ?int $sourceHeight = null;

    /** Display width in pixels. */
    public ?int $width = null;

    /** Display height in pixels. */
    public ?int $height = null;

    /** Responsive sizes attribute. */
    public ?string $sizes = null;

    /** Which loader to use ('filesystem', 'vich', 'flysystem'). */
    public ?string $loader = null;

    /** Which transformer to use ('glide', 'imgix'). */
    public ?string $transformer = null;

    /** Override image quality (1-100). */
    public ?int $quality = null;

    /** Fit mode ('contain', 'cover', 'fill', 'crop'). Null defaults to config value. */
    public ?string $fit = null;

    /** Enable/disable/select placeholder. Boolean to enable/disable, string to select a named placeholder. */
    public string|bool|null $placeholder = null;

    /** Literal placeholder data URI or URL, bypasses placeholder services. */
    public ?string $placeholderData = null;

    /** Mark as high-priority (above the fold): disables lazy loading and placeholder. */
    public bool $priority = false;

    /** Loading attribute ('lazy' or 'eager'). Resolved in PostMount: defaults to 'eager' when priority, 'lazy' otherwise. */
    public ?string $loading = null;

    /** Fetch priority attribute ('high', 'low', 'auto'). Resolved in PostMount: defaults to 'high' when priority. */
    public ?string $fetchPriority = null;

    /** Serve the image as-is, without optimization. */
    public bool $unoptimized = false;

    /** Whether to resolve image metadata (dimensions) from the source. Null inherits from loader/global config. */
    public ?bool $resolveMetadata = null;

    /** Application route serving the image (through ImageServer) instead of the bundle's, e.g. behind security voters. */
    public ?string $route = null;

    /** @var array<string, mixed> Parameters of the route. */
    public array $routeParameters = [];

    /** @var array<string, int|string> Further manipulations, in Glide's vocabulary (e.g. {flip: 'h', sharp: 10}). */
    public array $modifiers = [];

    /** Named preset (the "presets" configuration) filling the props not given. */
    public ?string $preset = null;

    /**
     * @var array<string, array<string, mixed>> Art-directed sources by media query (e.g. {'(max-width: 640px)': {width: 640,
     *                                          height: 640, fit: 'crop-50-30'}}): each inherits from the image what it omits
     */
    public array $artDirection = [];

    /**
     * @var list<string>|null Output formats, in order of preference, replacing the configured ones (e.g. ['webp', 'png'] for
     *                        a transparent logo): the last one is the <img>'s
     */
    public ?array $formats = null;

    /**
     * 'fixed', 'constrained' (never wider than its width, shrinks with its container) or 'full-width': derives the sizes
     * attribute, the widest srcset candidate and the inline style of the <img>. Null defaults to the config value.
     */
    public ?string $layout = null;

    // --- Computed state (set in PostMount, used by template) ---

    /** @internal */
    public ?string $placeholderUri = null;

    /**
     * @internal
     *
     * @var ImageSource[]
     */
    public array $sources = [];

    /** @internal */
    public ?string $fallbackSrc = null;

    /** @internal */
    public ?string $fallbackSrcset = null;

    /** @internal */
    public ?string $layoutStyle = null;

    public function __construct(
        private readonly ImageHelperInterface $imageHelper,
    ) {
    }

    #[PostMount]
    public function computeImageData(): void
    {
        $data = $this->imageHelper->imageData(
            src: $this->src,
            width: $this->width,
            height: $this->height,
            sizes: $this->sizes,
            loader: $this->loader,
            transformer: $this->transformer,
            quality: $this->quality,
            fit: $this->fit,
            placeholder: $this->placeholder,
            placeholderData: $this->placeholderData,
            priority: $this->priority,
            loading: $this->loading,
            fetchPriority: $this->fetchPriority,
            unoptimized: $this->unoptimized,
            sourceWidth: $this->sourceWidth,
            sourceHeight: $this->sourceHeight,
            resolveMetadata: $this->resolveMetadata,
            context: $this->context,
            route: $this->route,
            routeParameters: $this->routeParameters,
            modifiers: $this->modifiers,
            preset: $this->preset,
            artDirection: $this->artDirection,
            formats: $this->formats,
            layout: $this->layout,
        );

        $this->placeholderUri = $data->placeholderUri;
        $this->sources = $data->sources;
        $this->fallbackSrc = $data->fallbackSrc;
        $this->fallbackSrcset = $data->fallbackSrcset;
        $this->width = $data->width;
        $this->height = $data->height;
        $this->sizes = $data->sizes;
        $this->loading = $data->loading;
        $this->fetchPriority = $data->fetchPriority;
        $this->layout = $data->layout;
        $this->layoutStyle = $data->layoutStyle;
    }
}
