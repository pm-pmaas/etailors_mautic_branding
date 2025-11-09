<?php

declare(strict_types=1);

return [
    'name'        => 'Mautic Branding',
    'description' => 'Configure admin/login branding such as logos, colors and favicon.',
    'version'     => '0.2.0',
    'author'      => 'e-tailors Europe b.v.',

    'routes'      => [
        'main' => [
            'mautic_branding_index' => [
                'path'       => '/branding',
                'controller' => 'MauticPlugin\\MauticBrandingBundle\\Controller\\BrandingController::indexAction',
            ],
        ],
    ],

    'menu' => [
        'admin' => [
            'mautic.branding.menu' => [
                'route'     => 'mautic_branding_index',
                'access'    => 'core:config:view',
                'iconClass' => 'ri-brush-3-line',
                'parent'    => 'mautic.core.general',
                'priority'  => 20,
            ],
        ],
    ],

    'services' => [
        'events' => [
            'mautic.branding.assets_subscriber' => [
                'class' => MauticPlugin\MauticBrandingBundle\EventListener\BrandingAssetsSubscriber::class,
            ],
        ],
    ],
];
