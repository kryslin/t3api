<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Serializer;

use JMS\Serializer\EventDispatcher\EventSubscriberInterface;
use SourceBroker\T3api\Attribute\AsSerializerSubscriber;

/**
 * Subscribes to no event, only checks registration of serializer subscribers of other extensions.
 */
#[AsSerializerSubscriber(priority: 5)]
class InertSerializerSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [];
    }
}
