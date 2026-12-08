# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.13.0] - 2026-12-08

### Added

- Build manifests: the new `manifest` option of filesystem loaders names the JSON manifest of a front-end build (Webpack Encore's `public/build/manifest.json`, AssetMapper's compiled `public/assets/manifest.json`). A path it lists is read from the built file it maps to (`build/images/logo.png` → `build/images/logo.3f2a1c.png`), so templates give logical paths without `asset()`, and the hash in the file name busts the caches. Public paths of an application in a subdirectory (`/myapp/build/…`) or on a CDN (`https://cdn.example.com/build/…`) are read from the manifest's directory on ([Build manifests](https://picasso-bundle.silarhi.dev/sources/filesystem/#build-manifests)).
- The asset_mapper loader reads the compiled copy of an asset in the public directory once `asset-map:compile` has run, so applications may deploy their public directory without the asset sources ([AssetMapper](https://picasso-bundle.silarhi.dev/sources/asset-mapper/)). `AssetMapperLoader` takes the public assets filesystem as an optional second argument.

### Changed

- **BC break:** the filesystem loader reads `src` as a file path again, as before 2.11: the query string of an `asset()` URL (`/build/logo.png?d12f1ae5`) is no longer cut off nor taken as the version, so such a path is a missing image. Give the logical path and the build's `manifest` instead (`src="build/logo.png"`): a query string in a public path of the manifest is the version ([Build manifests](https://picasso-bundle.silarhi.dev/sources/filesystem/#build-manifests)).
- The digest of an AssetMapper asset is its version: Glide variant URLs of asset_mapper images carry it (`v=…`) and change with the content of the image. Existing variant URLs change once, on upgrade, and their variants are rendered again.

## [2.12.1] - 2026-12-08

### Fixed

- A failure whose code is a string (a `PDOException`, say) while decoding a source image, purging the Glide cache or sending an Imgix purge request becomes the bundle's exception, as intended: it used to throw a `TypeError` instead.

## [2.12.0] - 2026-12-08

### Added

- An entry of `loaders`, `transformers` or `placeholders` that only needs its type can be written as that type: `product_image: vich` is `product_image: { type: vich }` ([Configuration](https://picasso-bundle.silarhi.dev/reference/configuration/)).

## [2.11.0] - 2026-12-08

### Added

- Versioned originals: the query string of a filesystem path (an `asset()` URL such as `logo.png?v=3`, or a JSON manifest value such as `/build/logo.png?d12f1ae5`) is the version of the image, in the new `Image::$version`. Glide variant URLs carry it (`v=d12f1ae5`, or `v_d12f1ae5` in the public-cache params segment), and the Glide cache, the guessed dimensions and the BlurHash strings are kept per version, so a new version gets new variants under the same path. `?v=3` gives the version `3`, and any other query a hash of its params, sorted so their order does not matter. Imgix URLs leave it out: Imgix advises against query-string fingerprints ([Versioned paths](https://picasso-bundle.silarhi.dev/sources/filesystem/#versioned-paths)).

### Changed

- `v` is reserved in the query string of a Glide URL: a [route serving images](https://picasso-bundle.silarhi.dev/guides/private-images/) can no longer have a parameter named `v`.

### Fixed

- The filesystem loader ignores the query string and fragment of a path when it reads the file: an `asset()` URL with a version used to be treated as a missing image, with no dimensions and a variant URL that 404s.

## [2.10.1] - 2026-12-07

### Fixed

- With `collector: true`, a service autowired by the concrete `ImageHelper` or `MetadataGuesser` class (rather than `ImageHelperInterface` or `MetadataGuesserInterface`) failed with a `TypeError`: the class aliases pointed to the profiler decorators, which only implement the interfaces. They now point to the undecorated services, so the calls made through them do not show in the profiler panel; type-hint the interfaces to have them collected.

## [2.10.0] - 2026-12-01

### Added

- Layouts: `layout="constrained"` (never wider than its width, shrinking with its container), `full-width` or `fixed` derives the `sizes` attribute, the widest srcset candidate (twice the width of a constrained image) and an inline style (`max-width:800px;width:100%;height:auto`…) from the width, so most images need no `sizes` of their own. On the component, `picasso_image()`, `ImageHelperInterface::imageData()` and presets, or for every image with the new `default_layout` option; a `sizes` or `style` given explicitly wins. `ImageRenderData` has `layout` and `layoutStyle` ([Layouts](https://picasso-bundle.silarhi.dev/guides/responsive-images/#layouts)).

- `formats` (component, `picasso_image()`, `picasso_image_set()`, `ImageHelperInterface::imageData()` and `imageSet()`, presets) replaces the configured output formats for one image, in the same order of preference, e.g. `formats="{{ ['webp', 'png'] }}"` so a transparent logo does not fall back to a JPEG. One format renders a plain `<img>`. Art-directed sources take the formats of the image; an unknown format throws an `InvalidTransformationException` ([Formats](https://picasso-bundle.silarhi.dev/guides/responsive-images/#formats)).

- Documentation: [Protecting image URLs](https://picasso-bundle.silarhi.dev/guides/protecting-urls/), what keeps strangers from making your server or CDN render images on demand, per transformer, and [Replacing an original](https://picasso-bundle.silarhi.dev/guides/cache-purge/#replacing-an-original), why a new path per version of an image beats purging.

- Imgix format negotiation: with the new `auto_format` option, Imgix picks the output format from the browser (`auto=format`), and images get a plain `<img>` with one srcset instead of a `<source>` per configured format. Images with formats of their own keep them. Custom transformers opt in with the new `FormatNegotiatingTransformerInterface` ([Format negotiation](https://picasso-bundle.silarhi.dev/transformers/imgix/#format-negotiation)).

### Changed

- `ImageSource::$type` (and `type` in the JSON of `ImageRenderData`) is `null` for the art-directed sources of a format-negotiating transformer, which carry no `type`. `SrcsetGenerator::generateSrcset()` and `getFallbackUrl()` accept a `null` format: subclasses overriding them must widen their `$format` parameter.
- `ImageHelperInterface::imageData()` takes two more optional parameters, `formats` and `layout`, and `imageSet()` one, `formats`. Custom implementations of the interface (e.g. decorators) must add them. `SrcsetGenerator::generateSrcset()` and `getWidths()` take an optional `maxWidth`.
- The modifiers of a preset are checked when the container is compiled, against the transformer the preset renders with when a template names neither a loader nor a transformer: a modifier it cannot apply (`sharpen` for Glide, `mark` without Glide `watermarks`, `gam` with Imgix…) now fails the container build instead of the first page rendering the preset ([Presets](https://picasso-bundle.silarhi.dev/guides/presets/#checked-when-the-container-is-compiled)). Custom transformers join in by implementing the new `ModifierAwareTransformerInterface` ([Checking modifiers](https://picasso-bundle.silarhi.dev/transformers/custom/#checking-modifiers)).

## [2.9.1] - 2026-11-30

### Fixed

- A `name` key inside a placeholder, preset, loader or transformer entry no longer renames the entry after its value without a word (`presets: { card: { name: thumb } }` declared a `thumb` preset): it is rejected as an unrecognized option, since the key already names the entry. A list of entries (`presets: [{ name: card, width: 400 }]`, or XML) is still named by its `name`.
- Glide answers a 404 (`UndecodableImageException`) instead of a 500 for two more broken sources: an empty file, which intervention/image 4 rejects with an `InvalidArgumentException` of its own ("Unable to decode from empty string") rather than a `DecoderException`, and, with the `vips` driver, a corrupt image whose header reads fine (e.g. a bad Huffman table in a JPEG): libvips loads lazily, so the failure only surfaces when the encoder pulls the pixels, as php-vips' `Jcupitt\Vips\Exception` naming a loader (`VipsJpeg: …`, `gifload_buffer: …`, `webp2vips: …`), alone or behind an `EncoderException` ("Failed to encode WEBP image format").
- With the `vips` driver, the libvips error buffer is cleared before each render. php-vips only clears it when it throws, so a long-running worker (FrankenPHP worker mode, RoadRunner) kept every warning of the renders that succeeded, one ``jpegload_buffer: no property named `n'`` line per decoded image among them, and the next failure carried them all: hundreds of lines, stale load errors included.

## [2.9.0] - 2026-11-27

### Changed

- `symfony/framework-bundle` is no longer required: the runtime code requires `symfony/http-foundation`, `symfony/http-kernel`, `symfony/routing`, `symfony/service-contracts` and `psr/container` (for the loader, transformer and placeholder registries), each of which it imports. Registering `PicassoBundle` still needs the framework, which every Symfony application has; `conflict` keeps it, `symfony/config` and `symfony/dependency-injection` at 6.4+, like the optional `symfony/asset-mapper`, `symfony/console`, `symfony/lock`, `symfony/stopwatch` and `symfony/web-link`, whose floors the framework used to enforce. An application without the framework builds the loaders, transformers and `ImageHelper` by hand ([Without the bundle](https://github.com/silarhi/picasso-bundle#without-the-bundle)).
- `PicassoDataCollector` extends the `DataCollector` of `symfony/http-kernel` instead of FrameworkBundle's `AbstractDataCollector`, so it loads without the framework. The profiler still reads its id and template from the `data_collector` tag.

## [2.8.0] - 2026-11-26

### Added

- Presets: name a set of rendering options once under `presets` (`width`, `height`, `sizes`, `quality`, `fit`, `placeholder`, `loader`, `transformer`, `modifiers`), then render with `preset="card"` on the component, any Twig function or `ImageHelperInterface`. Options given explicitly win. An unknown name throws the new `PresetNotFoundException` ([Presets](https://picasso-bundle.silarhi.dev/guides/presets/)).
- Art direction: `artDirection` (component, `picasso_image()`, `ImageHelperInterface::imageData()`) takes sources by media query, rendered before the image's own, e.g. a square crop on phones: `{'(max-width: 640px)': {width: 640, height: 640, fit: 'crop-50-30'}}`. Each entry inherits from the image what it omits, may name another `src` or a preset, and gets `width` and `height` on its `<source>`. Priority images preload each media query, and the image's own preload is skipped where one of them matches ([Art direction](https://picasso-bundle.silarhi.dev/guides/art-direction/)).
- Modifiers: `modifiers` takes further manipulations in Glide's vocabulary (`or`, `flip`, `crop`, `bri`, `con`, `gam`, `sharp`, `pixel`, `filt`, `bg`, `border`, `mark*`), e.g. `modifiers="{{ {flip: 'h', sharp: 10} }}"`. Imgix translates them (`flip: both` → `flip=hv`, `filt: greyscale` → `sat=-100`…) and passes its own parameters through. Unknown modifiers, and modifiers naming a param that has an option of its own, throw the new `InvalidTransformationException` ([Modifiers](https://picasso-bundle.silarhi.dev/guides/modifiers/)).
- Glide watermarks: the `watermarks` transformer option (a directory or a Flysystem storage) holds the images the `mark` modifier names ([Watermarks](https://picasso-bundle.silarhi.dev/guides/modifiers/#watermarks)).
- `picasso_image_set()` Twig function and `ImageHelperInterface::imageSet()`: a CSS `image-set()` of an image for backgrounds, one candidate per configured format and pixel density ([Background images](https://picasso-bundle.silarhi.dev/guides/background-images/)).
- `picasso_image_data()` Twig function: the `ImageRenderData` of an image instead of its HTML, for markup of your own.
- `picasso:warmup` command: renders the variants pages would request (each srcset candidate, fallback and placeholder of the given presets or options) through the bundle controller, so no visitor waits for a cache miss. Paths come from the arguments or the standard input ([Cache warm-up](https://picasso-bundle.silarhi.dev/guides/cache-warmup/)).
- `picasso:purge` command: purges the cached variants of images from the command line.
- `placeholder_onload` option and `picasso_placeholder_script()` Twig function: under a Content-Security-Policy forbidding inline handlers, turn the inline `onload` off and render the script (with your nonce) in the `<head>` instead ([Content-Security-Policy](https://picasso-bundle.silarhi.dev/guides/placeholders/#content-security-policy)).

### Changed

- Rendered `<img>` tags carry `decoding="async"`, unless a `decoding` attribute is given.
- `ImageHelperInterface::imageUrl()` takes two more optional parameters, `modifiers` and `preset`, `imageData()` three, `modifiers`, `preset` and `artDirection`, and the interface has a new `imageSet()` method. Custom implementations of the interface (e.g. decorators) must add them.
- The `sources` of `ImageRenderData` (and its JSON) have `media`, `sizes`, `width` and `height`, set for art-directed sources and `null` otherwise.

## [2.7.0] - 2026-10-29

### Security

- Glide URLs are signed with an HMAC-SHA256 of the image path and its query string, base64url-encoded like Symfony's `UriSigner` (43 characters instead of 32 hexadecimal ones) and compared in constant time, instead of Glide's own signature: an MD5 hash prefixed with the key (open to length extension), compared with `!==` (which leaks timing). The new `GlideSignature` class implements Glide's `SignatureInterface`. URLs signed before keep being served until 3.0 ([Signing key](https://picasso-bundle.silarhi.dev/transformers/glide/#signing-key)).
- A Glide transformer without a `sign_key`, or with an empty one, is rejected: an empty `PICASSO_SIGN_KEY=` let anyone compute valid signatures. A key written in the configuration fails the container build; one read from an environment variable fails the first use of the transformer. Any other key is accepted, like Symfony's secrets; a random one of 32+ bytes is recommended: `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`, and a short key can be replaced without breaking published URLs by rotating it. Imgix tokens are unchanged.
- With `public_cache`, a variant is always stored under an image extension: the one of `fm`, else of the source name when Glide writes that format (`jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `tif`, `tiff`, `heic`, `jxl`), else `jpg`. It used to come from the source name, so an upload named `page.html` or `shell.php` was stored in the web-served cache as `page.html/_untransformed.html`, then served as HTML (or run) by the web server. Such URLs now redirect to the image extension; delete the files already stored under another extension from the public cache, which the web server still serves ([Glide](https://picasso-bundle.silarhi.dev/transformers/glide/#storing-the-glide-cache-on-flysystem)).

### Added

- Signing key rotation: the Glide `sign_key` takes a list of keys, like Symfony's secrets, e.g. `['%env(PICASSO_SIGN_KEY)%', '%env(PICASSO_PREVIOUS_SIGN_KEY)%']` (or `'%env(csv:PICASSO_SIGN_KEYS)%'` from one variable). The first one signs, every one verifies, so a new key can be put in front of the current one without breaking the URLs already published, 1.x URLs included; the old key is removed once they are gone ([Rotating the key](https://picasso-bundle.silarhi.dev/transformers/glide/#rotating-the-key)). A plain string keeps working unchanged.

### Changed

- Twig is optional: `symfony/ux-twig-component` is no longer required, and an application without Twig still generates and serves images (`ImageHelperInterface`, the image route). The `<twig:Picasso:Image>` component is registered when `TwigComponentBundle` is, and the `picasso_image()` and `picasso_image_url()` functions when `TwigBundle` is. An application rendering `<twig:Picasso:Image>` without requiring `symfony/ux-twig-component` itself now has to: `composer require symfony/ux-twig-component`.

### Deprecated

- URLs signed with the MD5 signature of 2.6 and earlier: 2.x keeps validating them, for every listed key, so the URLs in pages, HTTP caches and CDNs keep working; 3.0 will only accept HMAC signatures.

## [2.6.0] - 2026-10-26

### Added

- Focal-point cropping without a new prop: `fit="crop-30-20"` keeps the point at 30% of the width and 20% of the height (`crop-30-20-2` zooms in), and `fit="crop-top-left"` and the other sides and corners keep that part of the image. Glide already read these values; the Imgix transformer now maps them to `crop=focalpoint` with `fp-x`/`fp-y`/`fp-z`, and to `crop=top,left` and the like, instead of passing them through unchanged ([Fit modes](https://picasso-bundle.silarhi.dev/guides/fit-modes/#choosing-what-to-keep)).
- Priority images are preloaded: with `symfony/web-link` installed, rendering an image with `priority` adds a `Link: <…>; rel="preload"; as="image"; fetchpriority="high"` header to the response, with the `type`, `imagesrcset` and `imagesizes` of the `<picture>`'s first `<source>`, so the browser fetches the image before it parses the `<picture>` (and the header can go out as 103 Early Hints). Turn it off with the new `preload` option ([Priority images](https://picasso-bundle.silarhi.dev/guides/priority-images/#preloading)).
- `asset_mapper` loader: renders and serves the images [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) maps, by the logical path given to `asset()` (`src="images/hero.jpg"`), without repeating asset directories in the Picasso configuration. It reads dimensions by default, like the filesystem loader, and can be a chain member. Requires `symfony/asset-mapper` ([AssetMapper](https://picasso-bundle.silarhi.dev/sources/asset-mapper/)).

## [2.5.0] - 2026-10-12

### Changed

- Rendering is about 30% faster: a responsive image (42 URLs) takes 113 µs instead of 170 µs, a Twig page with 30 of them 4.2 ms instead of 5.5 ms ([Performance](https://picasso-bundle.silarhi.dev/concepts/performance/), Linux; about 40% on macOS). Glide asks the router once per image and set of query keys, with placeholder values, then fills in the width, format and signature of the next URLs; a value the router would encode, a change of request context (worker mode) or a public-cache URL still go through the router. `image.html.twig` escapes the generated `src` and `srcset` with the `@internal` `picasso_escape_urls` filter, which gives what Twig's escaper gives for URLs at a fraction of its cost; templates overriding `image.html.twig` keep working, without that part of the gain.

### Fixed

- In long-running workers (FrankenPHP worker mode, RoadRunner), a `url` loader kept the response of an image checked by Glide when no read followed (an undecodable image, a failure in between) open until the next miss of that loader: an open connection to the remote host or a temporary file. `UrlLoader` and `HttpImageSource` now implement `ResetInterface`, and `url` loaders are tagged `kernel.reset`, so it is closed between requests.

## [2.4.0] - 2026-10-08

### Added

- `ImageSourceUnavailableException`, thrown by a source whose storage cannot be reached or answers with a transient error (`5xx`, `408`, `425`, `429`, a timeout, a dropped connection): the image may exist, it just cannot be read right now. `FlysystemImageSource` throws it from `readStream()` and `exists()`, telling those failures from a missing file by the HTTP client exception the object store adapter keeps as previous (AWS SDK, Guzzle, PSR-18, Symfony HttpClient). Custom sources may throw it too.

### Changed

- An image whose source storage is unavailable is answered with a `503 Service Unavailable`, `Retry-After: 30` and `Cache-Control: no-store`, by the image controller and by `ImageServer::serve()` (`ServiceUnavailableHttpException`, previous: the `ImageSourceUnavailableException`). Symfony logs 5xx exceptions as `critical`: lower `ServiceUnavailableHttpException` with `framework.exceptions` if an outage of your storage should not page you.
- With `defer_cache_write`, an upload the storage refuses for being unavailable is logged as a `warning` instead of an `error`, without asking the storage whether the variant is there (one more call to a failing storage). That check is now only made for a conflicting write (`409`, `412`) or a storage that does not speak HTTP.

### Fixed

- An object store failing during a Glide miss (outage, `5xx`) answered a `500` (`League\Glide\Filesystem\FilesystemException: Could not read the image`), logged as `critical`, or a `404` that `error_max_age` let CDNs keep after the outage when the existence check failed. It is now the `503` above. Requires Glide 3 or later: Glide 2 drops the source's exception, so such a read stays a `500` there.
- A source read finding nothing after the existence check passed (e.g. S3 answering `403` to the check, which the AWS SDK reads as "exists", then `404` to the read) answered a `500`; it is now a `404`.
- A [chain](https://picasso-bundle.silarhi.dev/sources/chain/) member whose storage is unavailable no longer fails the rendering: it counts as not holding the image.

## [2.3.0] - 2026-10-08

### Added

- `allowed_hosts` option on url loaders: the hosts Glide may fetch their images from (`images.example.com`, or `*.example.com` for subdomains). Empty, the default, allows any host.

### Fixed

- Glide now serves the images of url loaders: their URLs answered `404` (`Loader "url" does not support serving.`). The remote image is downloaded on the first request of each variant (one request, also telling whether it exists), then served from the Glide cache. Set a `sign_key` on the transformer, and `allowed_hosts` on the loader, so that your server cannot be made to fetch other URLs.

## [2.2.1] - 2026-10-06

### Fixed

- `public_cache` with a local `cache` path wrote its directories `0700` (Flysystem's default), so a web server running as another user than PHP (shared hosting) answered `403` on every variant once the first one was cached, and could not even read the `.htaccess` files of those directories. The variants are now written world-readable: `0644` files, `0755` directories. A cache without `public_cache`, only read by PHP, keeps the private default.

## [2.2.0] - 2026-10-06

### Added

- Private images, served by your own routes behind your firewall and security voters, with the same `<picture>` as public ones (srcset of each format, fallback, transformer placeholder):
    - `route` and `routeParameters` on the `<twig:Picasso:Image>` component, `picasso_image()`, `picasso_image_url()` and `ImageHelperInterface`: every generated URL points at that route, with the transformation and its signature in the query string. Only local transformers (Glide, without `public_cache`) serve routes.
    - `ImageServer::serve($request, $image, $loader)`, called by your route once it has authorized the image (e.g. the entity a voter checked). The signature must match that image, so the URL only chooses among the transformations your application generated. Responses are `Cache-Control: private, no-cache`.
    - `private` loader option (`private` on `#[AsImageLoader]`): the bundle route refuses the loader, and rendering it without a route throws.
- `InvalidRouteException`, thrown when a private loader is rendered without a route, a route is used with a transformer that cannot serve it (Imgix, Glide with `public_cache`), or a route parameter is named like a transformation param.

### Changed

- `ImageHelperInterface::imageUrl()` and `imageData()` take two optional parameters, `route` and `routeParameters`. Custom implementations of the interface (e.g. decorators) must add them.

### Fixed

- `picasso_image_url()`, `ImageHelperInterface::imageUrl()`, `ImagePipeline::url()` and `ImagePipeline::purge()` ignored the loader's `default_transformer` and used the global `default_transformer`, unlike `<twig:Picasso:Image>` and `picasso_image()`. URLs of such loaders now use the loader's transformer, and purges purge its cache. A private image URL from `picasso_image_url()` was signed with another transformer's key than the one `ImageServer` checks, and was not served.
- The web profiler recorded `picasso_image_url()` calls under the global `default_transformer` instead of the loader's.

## [2.1.0] - 2026-10-03

### Fixed

- Responsive `srcset` candidates (with `sizes`) ignored the given `height`: an image rendered at `width=1200 height=500` with `fit=cover` had a fallback cropped to 12:5 but candidates in the source's aspect ratio, so the browser could show a differently framed image, and large candidates of a portrait source were huge (a 3840w candidate of a 1800x2700 photo came out 3840x5760, beyond a 256M `memory_limit` with GD). Every candidate now keeps the aspect ratio of the given `width` and `height`.
- With both `width` and `height` given, `srcset` candidates were not capped to the source width, so small sources were upscaled up to the largest device size. Loaders that resolve metadata (`resolve_metadata`, `true` for filesystem loaders by default) now read the source dimensions in that case too, only to cap the candidates; the rendered `width` and `height` stay as given.
- Crops taller than the source (e.g. a 1:2 crop of a 3:2 photo) were upscaled in height, as candidates were only capped to the source width. They are now also capped to the width whose height matches the source height.

## [2.0.1] - 2026-10-02

### Fixed

- Glide `lock`: a request waiting for the render in progress of the same variant waited as long as that render held its lock, up to `lock.ttl` (30 seconds by default), and could run out of `max_execution_time`: a fatal error, which also ends a FrankenPHP worker. It now waits at most `lock.wait` seconds (new option, default 10), then renders the variant itself.

## [2.0.0] - 2026-10-02

### Added

- `ImageSourceInterface` (`exists()` + `readStream()`) in the new `Silarhi\PicassoBundle\Source` namespace: read access to the originals behind a servable loader, with `LocalImageSource` (local directory, no Flysystem dependency) and `FlysystemImageSource` (Flysystem storage). Custom storages can back a servable loader by implementing the two methods, without writing a Flysystem adapter.
- `ImageSourceFlysystemAdapter`, a read-only Flysystem adapter that lets Glide read any `ImageSourceInterface`.
- Glide options to serve thumbnails from a CDN whose origin is the cache bucket, so PHP only runs on cache misses: `base_url` (image URLs on the CDN host), `public_cache.prefix` (cache keys equal to the URL path) and `defer_cache_write` (a miss is rendered to local disk and moved to the cache storage on `kernel.terminate`, after the response has been sent).
- `cache_control` option: HTTP cache headers of the images served by the bundle controller, set by the controller instead of the transformer. `max_age` (default one year; `null` keeps the transformer's headers), `immutable` (default `true`) and `error_max_age` (cacheable 404s, default off).
- `mapping` option for vich loaders. It defaults to the loader name when that is a VichUploader mapping, else to the only mapping, so `product_image: { type: vich }` (or `vich: ~` with a single mapping) is enough. Unknown or ambiguous mappings fail at container build with the list of available mappings.
- Chain loader (`type: chain`, `loaders: [uploads, assets]`): one loader name for images spread over several filesystem, flysystem or vich loaders. Each image is rendered with the first loader holding it, and its URLs name that loader.
- `Image::$loader`: the loader that loaded an image when another one delegated to it. Generated URLs name it.
- `url_alias` option for loaders and transformers (`urlAlias` on `#[AsImageLoader]` and `#[AsImageTransformer]`): the name of a loader or transformer in image URLs and public-cache keys, e.g. `/image/g/pi/photo.jpg` instead of `/image/glide/product_image/photo.jpg`. URLs using the names keep being served. Conflicting aliases fail at container build.
- `InvalidImageReferenceException`, thrown when an entity passed to a vich loader has no field using its mapping, several of them and no `field` context key, or a `field` using another mapping.
- Glide `lock` option (requires `symfony/lock`): concurrent requests for the same missing variant render it once. The first request renders it while the others wait, then serve it from the cache; with `defer_cache_write`, the lock is held until the variant is uploaded. `lock.factory` picks the `LockFactory` service (default: the one `framework.lock` configures) and `lock.ttl` (default 30 seconds) how long a lock outlives a renderer that crashed.

### Changed

- **BC break:** `ServableLoaderInterface::getSource()` takes no argument and returns `ImageSourceInterface` instead of `FilesystemOperator|string`. A servable loader now reads from a single source. Custom servable loaders must drop the `$metadata` parameter, and wrap a local path in `LocalImageSource` and a Flysystem storage in `FlysystemImageSource`:
    ```php
    // before
    public function getSource(array $metadata): FilesystemOperator|string
    {
        return $this->storage; // or a local path
    }
    // after
    public function getSource(): ImageSourceInterface
    {
        return new FlysystemImageSource($this->storage); // or new LocalImageSource($path)
    }
    ```
- **BC break:** a filesystem loader reads one directory, set with `path`; the `paths` list is removed. Declare one filesystem loader per directory, and keep the former loader name as a chain of them so templates do not change:
    ```yaml
    # before
    loaders:
        filesystem:
            paths: ['%kernel.project_dir%/public/uploads', '%kernel.project_dir%/assets']
    # after
    loaders:
        uploads: { type: filesystem, path: '%kernel.project_dir%/public/uploads' }
        assets: { type: filesystem, path: '%kernel.project_dir%/assets' }
        filesystem: { type: chain, loaders: [uploads, assets] }
    ```
- **BC break:** a vich loader serves one VichUploader mapping. With several mappings, declare one vich loader per mapping (named after it, or with `mapping`), and keep the former loader name as a chain of them so templates do not change. The upload field is now found from the mapping, so the `field` context key is only needed when several fields of an entity share it; before, an omitted `field` picked the entity's first mapping:
    ```yaml
    # before
    loaders:
        vich: ~ # every VichUploader mapping
    # after
    loaders:
        product_image: { type: vich }
        user_avatar: { type: vich }
        vich: { type: chain, loaders: [product_image, user_avatar] }
    ```
- **BC break:** Glide URLs no longer carry the encrypted `_metadata` query param, and `Image::$metadata`, `UrlEncryption` (`picasso.url_encryption`) and `EncryptionException` are removed. A custom loader that told roots apart with `metadata` must be split into one loader per root, chained if they share a name. 1.x URLs carrying it are redirected (301) to the same image under the loader now reading their source, whatever their loader name has become; a deprecation is triggered on each redirect. 1.x URLs without it keep working as long as their loader name still exists:
    ```
    # before
    /image/glide/filesystem/photo.jpg?w=640&fm=webp&_metadata=<encrypted root>&s=…
    # after (the 1.x URL above answers 301 to it)
    /image/glide/uploads/photo.jpg?w=640&fm=webp&s=…
    ```
- **BC break:** `GlideTransformer` and `ImageController` require a `UrlAliases` constructor argument (second for `GlideTransformer`, after the router), and `ImageController` also takes an `array $cacheControl` before it (`$transformerRegistry, $loaderRegistry, $cacheControl, $urlAliases, ?$stopwatch`). Code instantiating them directly must pass `new UrlAliases([], [])` when no URL alias is configured; services wired by the bundle are unaffected.
- **BC break:** `VichMappingHelperInterface`: `getFilePropertyName()` and `getUploadDestination()` are replaced by `resolveField(object $entity, string $mapping, ?string $field): string`, and the `$field` argument of `readMimeType()` and `readDimensions()` is no longer nullable. Only custom implementations or decorators of the interface are affected.
- `FilesystemLoader::load()` now treats paths escaping its base directory (`..`) as missing, as serving already did.
- Glide purges now throw a `PurgeException` when the cache storage cannot delete the variants, instead of failing silently.
- Images served by the bundle controller now carry `immutable` by default, and the `Expires` header set by Glide is dropped. Configurable under `cache_control`; `max_age: ~` keeps the transformer's headers, as before:
    ```
    # before
    Cache-Control: max-age=31536000, public
    Expires: <one year from now>
    # after
    Cache-Control: immutable, max-age=31536000, public
    ```
- Untransformed public-cache URLs now use the reserved params segment `_untransformed`. URLs with an empty params segment now return 404 (they used to loop through redirects):
    ```
    # before
    /image/glide/uploads/photo.jpg/.jpg
    # after
    /image/glide/uploads/photo.jpg/_untransformed.jpg
    ```
- Glide serves a cached variant with two calls to the cache storage (size, then contents) instead of five, and answers a conditional request with one call, without opening the variant. The content type is read from the image's first bytes. On a cache storage whose streams are not local files (an object store), responses no longer carry a `Last-Modified` header, which would cost one more call.
- `league/glide-symfony` is no longer needed by the Glide transformer, which unlocks Glide 4 (`league/glide-symfony` only supports Glide 2 and 3). It can be removed from your dependencies.

### Fixed

- Glide image URLs are now stable across renders, so browsers and CDNs can cache them: the randomly encrypted `_metadata` param that changed on every render is gone.
- Two Vich mappings storing files under the same relative path no longer share Glide cache entries or purges: each mapping is served under its own loader name.
- Purging a Glide image after serving it in the same process (FrankenPHP worker mode, RoadRunner, Swoole, Messenger consumers) now deletes the right cache path.
- Untransformed public-cache URLs no longer cause a redirect loop.
- The Glide `vips` driver, accepted by the configuration since 1.x, now works: it maps to `intervention/image-driver-vips` (Glide 3 or later), and a missing package fails at container build with the command to install it, instead of an "Unable to resolve driver" error when the transformer is first used.

## [1.3.2] - 2026-09-30

### Fixed

- Glide now answers 404 on sources that exist but cannot be decoded, and throws the new `UndecodableImageException` so consumers can tell a broken source from a missing one.
- Glide survives concurrent writes of the same cached variant: when an object store rejects the losing write, the variant is served from the cache.

## [1.3.1] - 2026-09-16

### Added

- Support for `league/glide` 4.

### Fixed

- Public-cache URLs are no longer broken by consumers that split `srcset` on commas.

## [1.3.0] - 2026-06-23

### Added

- Opt-in Symfony web profiler collector (`picasso.collector: true`).

### Changed

- Image dimensions are detected by reading streams progressively (up to 2 MB), so large EXIF/ICC/XMP segments no longer hide them.

## [1.2.0] - 2026-05-28

### Added

- The Glide `cache` option accepts a Flysystem storage name.

## [1.1.0] - 2026-04-18

### Added

- `picasso_image()` Twig function, rendering the same `<picture>` element as the component without `symfony/ux-twig-component`.
- Support for `symfony/ux-twig-component` 3 and `league/glide` 3.

## [1.0.1] - 2026-04-11

### Fixed

- Double slash in generated image paths.

## [1.0.0] - 2026-04-11

Initial release.

[2.13.0]: https://github.com/silarhi/picasso-bundle/compare/v2.12.1...v2.13.0
[2.12.1]: https://github.com/silarhi/picasso-bundle/compare/v2.12.0...v2.12.1
[2.12.0]: https://github.com/silarhi/picasso-bundle/compare/v2.11.0...v2.12.0
[2.11.0]: https://github.com/silarhi/picasso-bundle/compare/v2.10.1...v2.11.0
[2.10.1]: https://github.com/silarhi/picasso-bundle/compare/v2.10.0...v2.10.1
[2.10.0]: https://github.com/silarhi/picasso-bundle/compare/v2.9.1...v2.10.0
[2.9.1]: https://github.com/silarhi/picasso-bundle/compare/v2.9.0...v2.9.1
[2.9.0]: https://github.com/silarhi/picasso-bundle/compare/v2.8.0...v2.9.0
[2.8.0]: https://github.com/silarhi/picasso-bundle/compare/v2.7.0...v2.8.0
[2.7.0]: https://github.com/silarhi/picasso-bundle/compare/v2.6.0...v2.7.0
[2.6.0]: https://github.com/silarhi/picasso-bundle/compare/v2.5.0...v2.6.0
[2.5.0]: https://github.com/silarhi/picasso-bundle/compare/v2.4.0...v2.5.0
[2.4.0]: https://github.com/silarhi/picasso-bundle/compare/v2.3.0...v2.4.0
[2.3.0]: https://github.com/silarhi/picasso-bundle/compare/v2.2.1...v2.3.0
[2.2.1]: https://github.com/silarhi/picasso-bundle/compare/v2.2.0...v2.2.1
[2.2.0]: https://github.com/silarhi/picasso-bundle/compare/v2.1.0...v2.2.0
[2.1.0]: https://github.com/silarhi/picasso-bundle/compare/v2.0.1...v2.1.0
[2.0.1]: https://github.com/silarhi/picasso-bundle/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/silarhi/picasso-bundle/compare/v1.3.2...v2.0.0
[1.3.2]: https://github.com/silarhi/picasso-bundle/compare/v1.3.1...v1.3.2
[1.3.1]: https://github.com/silarhi/picasso-bundle/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/silarhi/picasso-bundle/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/silarhi/picasso-bundle/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/silarhi/picasso-bundle/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/silarhi/picasso-bundle/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/silarhi/picasso-bundle/releases/tag/v1.0.0
