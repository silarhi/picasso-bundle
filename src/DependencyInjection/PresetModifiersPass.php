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

namespace Silarhi\PicassoBundle\DependencyInjection;

use function is_a;
use function is_array;
use function is_string;

use Silarhi\PicassoBundle\Exception\InvalidConfigurationException;
use Silarhi\PicassoBundle\Exception\InvalidTransformationException;
use Silarhi\PicassoBundle\Transformer\ModifierAwareTransformerInterface;

use function sprintf;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Checks the modifiers of each preset against the transformer it renders with when a template names neither a loader
 * nor a transformer: the preset's own, else the default_transformer of its loader (or of the default loader), else the
 * default one. Transformers are found by their "picasso.transformer" tag, whatever registered them (configuration,
 * #[AsImageTransformer], a service tag), and checked when they implement ModifierAwareTransformerInterface, with
 * their tag attributes as options. A template naming another transformer is checked when it renders.
 *
 * Runs after the pass merging the loader defaults of attribute-tagged loaders into the loader registry.
 *
 * @internal
 */
final class PresetModifiersPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('picasso.preset_registry') || !$container->hasDefinition('picasso.pipeline')) {
            return;
        }

        $transformers = $this->transformers($container);
        $pipeline = $container->getDefinition('picasso.pipeline');
        $defaultLoader = $pipeline->getArgument(2);
        $defaultTransformer = $pipeline->getArgument(3);
        $loaderTransformers = $container->hasDefinition('picasso.loader_registry')
            ? $container->getDefinition('picasso.loader_registry')->getArgument(2)
            : [];

        $presets = $container->getDefinition('picasso.preset_registry')->getArgument(0);
        if (!is_array($presets) || !is_array($loaderTransformers)) {
            return;
        }

        foreach ($presets as $name => $preset) {
            if (!$preset instanceof Definition) {
                continue;
            }

            /** @var array<string, int|string> $modifiers */
            $modifiers = $preset->getArguments()['$modifiers'] ?? [];
            $loader = $preset->getArguments()['$loader'] ?? $defaultLoader;
            $transformer = $preset->getArguments()['$transformer']
                ?? (is_string($loader) ? $loaderTransformers[$loader] ?? null : null)
                ?? $defaultTransformer;
            if ([] === $modifiers || !is_string($transformer) || !isset($transformers[$transformer])) {
                continue;
            }

            [$class, $options] = $transformers[$transformer];
            try {
                $class::checkModifiers($modifiers, $options);
            } catch (InvalidTransformationException $e) {
                throw new InvalidConfigurationException(sprintf('Preset "%s" renders with the "%s" transformer: %s', $name, $transformer, $e->getMessage()), previous: $e);
            }
        }
    }

    /**
     * The transformers checking modifiers, by name: their class and tag attributes.
     *
     * @return array<string, array{class-string<ModifierAwareTransformerInterface>, array<string, mixed>}>
     */
    private function transformers(ContainerBuilder $container): array
    {
        $transformers = [];
        foreach ($container->findTaggedServiceIds('picasso.transformer') as $id => $tags) {
            $class = $this->serviceClass($container, $id);
            if (null === $class || !is_a($class, ModifierAwareTransformerInterface::class, true)) {
                continue;
            }

            /** @var array<string, mixed> $tag */
            foreach ($tags as $tag) {
                if (isset($tag['key']) && is_string($tag['key'])) {
                    $transformers[$tag['key']] ??= [$class, $tag];
                }
            }
        }

        return $transformers;
    }

    /**
     * The class of a service, looked up through the parents of child definitions (transformers of type "service").
     */
    private function serviceClass(ContainerBuilder $container, string $id): ?string
    {
        $definition = $container->findDefinition($id);
        while (null === $definition->getClass() && $definition instanceof ChildDefinition) {
            if (!$container->has($definition->getParent())) {
                return null;
            }
            $definition = $container->findDefinition($definition->getParent());
        }

        $class = $container->getParameterBag()->resolveValue($definition->getClass());

        return is_string($class) && class_exists($class) ? $class : null;
    }
}
