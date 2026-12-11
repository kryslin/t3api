<?php

declare(strict_types=1);

namespace SourceBroker\T3api;

use SourceBroker\T3api\Attribute\AsSerializerHandler;
use SourceBroker\T3api\Attribute\AsSerializerObjectConstructor;
use SourceBroker\T3api\Attribute\AsSerializerSubscriber;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container, ContainerBuilder $containerBuilder): void {
    // Interfaces of JMS serializer can not carry #[AutoconfigureTag], so serializer services are tagged by attributes
    foreach ([AsSerializerHandler::class, AsSerializerSubscriber::class, AsSerializerObjectConstructor::class] as $attributeClass) {
        $containerBuilder->registerAttributeForAutoconfiguration(
            $attributeClass,
            static function (ChildDefinition $definition, AsSerializerHandler|AsSerializerSubscriber|AsSerializerObjectConstructor $attribute): void {
                $definition->addTag($attribute::TAG_NAME, ['priority' => $attribute->priority]);
            }
        );
    }
};
