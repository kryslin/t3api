<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Serializer;

use JMS\Serializer\Construction\ObjectConstructorInterface;
use JMS\Serializer\DeserializationContext;
use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Visitor\DeserializationVisitorInterface;
use SourceBroker\T3api\Attribute\AsSerializerObjectConstructor;

/**
 * Constructs nothing, so the next constructor of the chain is used - only checks registration of object constructors
 * of other extensions.
 */
#[AsSerializerObjectConstructor(priority: 15)]
class InertObjectConstructor implements ObjectConstructorInterface
{
    public function construct(
        DeserializationVisitorInterface $visitor,
        ClassMetadata $metadata,
        $data,
        array $type,
        DeserializationContext $context
    ): ?object {
        return null;
    }
}
