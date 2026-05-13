<?php

declare(strict_types=1);

use MauticPlugin\FixDropdownBundle\Helper\FixDropdownFormFieldHelper;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(FixDropdownFormFieldHelper::class)
        ->public()
        ->autowire(false)
        ->decorate('mautic.helper.form.field_helper')
        ->args([
            service('.inner'),
            service('translator.decorated'),
            service('validator'),
        ]);
};
