<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute;

/**
 * Registers a JMS serializer event subscriber (EventSubscriberInterface) in the serializer of t3api. Services with higher priority are registered first.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsSerializerSubscriber
{
    public const TAG_NAME = 't3api.serializer_subscriber';

    public function __construct(public int $priority = 0) {}
}
