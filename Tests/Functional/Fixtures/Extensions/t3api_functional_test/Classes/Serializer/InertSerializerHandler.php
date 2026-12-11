<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Serializer;

use JMS\Serializer\Handler\SubscribingHandlerInterface;
use SourceBroker\T3api\Attribute\AsSerializerHandler;

/**
 * Handles no type, only checks registration of serializer handlers of other extensions.
 */
#[AsSerializerHandler(priority: 95)]
class InertSerializerHandler implements SubscribingHandlerInterface
{
    public static function getSubscribingMethods(): array
    {
        return [];
    }
}
