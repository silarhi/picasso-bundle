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

namespace Silarhi\PicassoBundle\Tests\Functional;

use function dirname;

use Silarhi\PicassoBundle\PicassoBundle;
use Silarhi\PicassoBundle\Tests\Functional\Stub\ConcreteServicesConsumer;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class CollectorKernel extends AbstractPicassoKernel
{
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new TwigBundle(),
            new PicassoBundle(),
        ];
    }

    protected function configureContainer(ContainerBuilder $container): void
    {
        $container->loadFromExtension('picasso', [
            'collector' => true,
            'cache' => false,
            'loaders' => [
                'filesystem' => [
                    'path' => __DIR__ . '/../Fixtures',
                ],
            ],
            'transformers' => [
                'glide' => [
                    'sign_key' => 'integration-test-key_0123456789abcdef0123456789abcdef',
                    'cache' => '%kernel.cache_dir%/glide',
                ],
            ],
        ]);

        $container->autowire(ConcreteServicesConsumer::class)->setPublic(true);
    }

    public function getCacheDir(): string
    {
        return dirname(__DIR__, 2) . '/var/test/collector_cache/' . $this->environment;
    }
}
