<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Source of serializer metadata. Metadata of all readers is merged, metadata of a reader with higher priority
 * (#[AsTaggedItem(priority: ...)]) overrides metadata of readers with lower priority.
 */
#[AutoconfigureTag(MetadataReaderInterface::TAG_NAME)]
interface MetadataReaderInterface
{
    public const TAG_NAME = 't3api.serializer_metadata_reader';

    /**
     * @return array<string, mixed> Metadata of the class in the format of JMS serializer YAML metadata
     */
    public function read(\ReflectionClass $class): array;

    /**
     * @return string[] Files and directories the metadata depends on, metadata is built again in debug mode when
     *                  one of them changes
     */
    public function getResources(\ReflectionClass $class): array;
}
