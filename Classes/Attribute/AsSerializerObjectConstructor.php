<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute;

/**
 * Registers a JMS object constructor (ObjectConstructorInterface) in the chain of object constructors of t3api. Services with higher priority are registered first.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsSerializerObjectConstructor
{
    public const TAG_NAME = 't3api.serializer_object_constructor';

    public function __construct(public int $priority = 0) {}
}
