<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Construction;

use JMS\Serializer\Construction\ObjectConstructorInterface;
use JMS\Serializer\DeserializationContext;
use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Visitor\DeserializationVisitorInterface;
use SourceBroker\T3api\Attribute\AsSerializerObjectConstructor;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class ObjectConstructorChain implements ObjectConstructorInterface
{
    /**
     * @param iterable<ObjectConstructorInterface> $constructors
     */
    public function __construct(
        #[AutowireIterator(AsSerializerObjectConstructor::TAG_NAME)]
        protected readonly iterable $constructors
    ) {}

    /**
     * @inheritDoc
     */
    public function construct(
        DeserializationVisitorInterface $visitor,
        ClassMetadata $metadata,
        $data,
        array $type,
        DeserializationContext $context
    ): ?object {
        foreach ($this->constructors as $constructor) {
            $object = $constructor->construct($visitor, $metadata, $data, $type, $context);

            if ($object !== null) {
                return $object;
            }
        }

        throw new \RuntimeException(sprintf('Could not construct object `%s`', $metadata->name), 1577822761813);
    }
}
