---
paths:
    - 'src/DataCollector/**'
    - 'tests/DataCollector/**'
    - 'templates/Collector/**'
    - 'tests/Functional/Collector*.php'
---

# Data collector

- **PicassoDataCollector** is an opt-in data collector for the Symfony web profiler: it extends the `DataCollector` of `symfony/http-kernel`, not FrameworkBundle's `AbstractDataCollector` (nor its `TemplateAwareDataCollectorInterface`), so the class loads without the framework; the `data_collector` tag gives the profiler its `id` and `template`. Enabled via the bundle `collector` option (default: `false`). When enabled, the bundle registers `CollectingImageHelper`, a decorator over `ImageHelperInterface` that times every `imageData()` / `imageUrl()` call and forwards the result to the collector, and `CollectingMetadataGuesser`, a decorator over `MetadataGuesserInterface` that records metadata guesses. Recorded entries are stored as typed DTOs in `src/DataCollector/Dto/` (`RenderEntry`, `UrlEntry`, `MetadataEntry`, `Totals`) so the template consumes property access instead of array shapes. Entries record _resolved_ loader/transformer/placeholder names, never `(default)`: render entries read them from `ImageRenderData` (which exposes `loader`, `transformer` and `placeholder` resolved by `ImageHelper`), and URL entries resolve them through `ImagePipeline::resolveLoaderName()` / `resolveTransformerName($transformer, $loaderName)` — the same methods and arguments `ImagePipeline::url()` uses internally. When nothing was recorded (`Totals::$handled`, derived in the DTO together with `headline`), the toolbar item is hidden, the menu entry disabled and the panel replaced by an empty state. The toolbar headline counts `renders + urls` (direct Twig calls); the full panel breaks down each operation type with durations.
