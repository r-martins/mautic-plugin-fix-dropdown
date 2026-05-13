<?php

declare(strict_types=1);

use Mautic\DependencyInjection\MauticCoreExtension;
use Mautic\FormBundle\Helper\FormFieldHelper;
use MauticPlugin\FixDropdownBundle\Helper\FixDropdownFormFieldHelper;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->public();

    $excludes = [];

    $services
        ->load('MauticPlugin\\FixDropdownBundle\\', '../')
        ->exclude('../{'.implode(',', array_merge(MauticCoreExtension::DEFAULT_EXCLUDES, $excludes)).'}');

    $services->set(FixDropdownFormFieldHelper::class)
        ->autowire(false)
        ->decorate(FormFieldHelper::class)
        ->args([service('.inner')]);
};
