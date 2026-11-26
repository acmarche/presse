<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('liip_imagine', ['resolvers' => ['default' => ['web_path' => null]]]);

    $containerConfigurator->extension(
        'liip_imagine',
        [
            'filter_sets' => [
                'cache' => null,
                'miniature' => [
                    'quality' => 100,
                    'filters' => ['thumbnail' => ['size' => [240, 180], 'mode' => 'outbound']],
                ],
                'my_thumb' => [
                    'quality' => 100,
                    'filters' => ['thumbnail' => ['size' => [120, 45], 'mode' => 'inset']],
                ],
                'my_heighten_filter' => [
                    'quality' => 100,
                    'filters' => [
                        'relative_resize' => [
                            'heighten' => 120,
                        ],
                    ],
                ],
            ],
        ],
    );
};
