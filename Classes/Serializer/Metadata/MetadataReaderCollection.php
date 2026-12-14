<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Metadata readers ordered by priority. Metadata of a reader with higher priority overrides metadata of readers with
 * lower priority.
 *
 * @internal
 */
final readonly class MetadataReaderCollection
{
    /**
     * @param iterable<MetadataReaderInterface> $metadataReaders Ordered by priority, the highest first
     */
    public function __construct(
        #[AutowireIterator(MetadataReaderInterface::TAG_NAME)]
        private iterable $metadataReaders
    ) {}

    /**
     * @return array<string, mixed> Merged metadata of all readers in the format of JMS serializer YAML metadata
     */
    public function read(\ReflectionClass $class): array
    {
        $metadata = [];
        foreach ($this->readByReader($class) as $metadataOfReader) {
            $metadata[] = $metadataOfReader;
        }

        // Readers come from the highest priority, so the order is reversed to merge metadata of the highest priority last
        return array_replace_recursive([], ...array_reverse($metadata));
    }

    /**
     * @return \Generator<MetadataReaderInterface, array<string, mixed>> Metadata of every reader, the highest priority
     *                                                                    first
     */
    public function readByReader(\ReflectionClass $class): \Generator
    {
        foreach ($this->metadataReaders as $metadataReader) {
            yield $metadataReader => $metadataReader->read($class);
        }
    }

    /**
     * @return string[] Classes with metadata in YAML files, read by YAML metadata readers of the collection
     */
    public function getYamlClassNames(): array
    {
        $classNames = [];
        foreach ($this->metadataReaders as $metadataReader) {
            if ($metadataReader instanceof YamlMetadataReader) {
                $classNames[] = $metadataReader->getClassNames();
            }
        }

        return array_values(array_unique(array_merge(...$classNames)));
    }

    /**
     * @return string[] Files and directories the metadata of all readers depends on
     */
    public function getResources(\ReflectionClass $class): array
    {
        $resources = [];
        foreach ($this->metadataReaders as $metadataReader) {
            $resources[] = $metadataReader->getResources($class);
        }

        return array_values(array_unique(array_merge(...$resources)));
    }
}
