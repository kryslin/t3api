<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute;

/**
 * Registers a JMS serializer handler (SubscribingHandlerInterface) in the serializer of t3api. Services with higher priority are registered first.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsSerializerHandler
{
    public const TAG_NAME = 't3api.serializer_handler';

    public function __construct(public int $priority = 0) {}
}
