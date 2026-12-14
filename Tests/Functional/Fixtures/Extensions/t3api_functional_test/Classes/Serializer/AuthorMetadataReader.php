<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Serializer;

use SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use T3apiTests\FunctionalTest\Domain\Model\Author;

/**
 * Metadata reader of another extension, adds a virtual property to authors.
 */
#[AsTaggedItem(priority: 150)]
class AuthorMetadataReader implements MetadataReaderInterface
{
    public function read(\ReflectionClass $class): array
    {
        if ($class->getName() !== Author::class) {
            return [];
        }

        return [
            'virtual_properties' => [
                'readerMarker' => [
                    'exp' => "'added by metadata reader'",
                    'serialized_name' => 'readerMarker',
                    'type' => 'string',
                ],
            ],
        ];
    }

    public function getResources(\ReflectionClass $class): array
    {
        return [];
    }
}
