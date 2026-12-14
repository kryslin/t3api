<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use JMS\Serializer\Expression\CompilableExpressionEvaluatorInterface;
use JMS\Serializer\Metadata\Driver\YamlDriver;
use JMS\Serializer\Naming\PropertyNamingStrategyInterface;
use Metadata\ClassMetadata;
use Metadata\Driver\DriverInterface;
use Metadata\Driver\FileLocatorInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Builds metadata of a class from metadata readers (attributes of t3api, YAML files and readers of other extensions).
 * Merged metadata is passed in memory to `YamlDriver` of JMS serializer, so every key of JMS YAML metadata is
 * supported. JMS serializer calls the driver only when metadata is missing in its cache, in debug mode also when a
 * file of `fileResources` changes.
 *
 * @internal
 */
final readonly class T3apiDriver implements DriverInterface, FileLocatorInterface
{
    protected YamlDriver $yamlDriver;

    public function __construct(
        protected MetadataReaderCollection $metadataReaderCollection,
        PropertyNamingStrategyInterface $propertyNamingStrategy,
        ?CompilableExpressionEvaluatorInterface $expressionEvaluator = null
    ) {
        $this->yamlDriver = new YamlDriver($this, $propertyNamingStrategy, null, $expressionEvaluator);
    }

    public function loadMetadataForClass(\ReflectionClass $class): ?ClassMetadata
    {
        $metadata = $this->metadataReaderCollection->read($class);

        $path = YamlMetadataStream::add($class->getName(), Yaml::dump([$class->getName() => $metadata], 99));
        try {
            $classMetadata = $this->yamlDriver->loadMetadataForClass($class);
        } finally {
            YamlMetadataStream::remove($path);
        }

        if ($classMetadata !== null) {
            $classMetadata->fileResources = $this->metadataReaderCollection->getResources($class);
        }

        return $classMetadata;
    }

    /**
     * Locates metadata of the class for `YamlDriver`.
     */
    public function findFileForClass(\ReflectionClass $class, string $extension): ?string
    {
        $path = YamlMetadataStream::getPath($class->getName());

        return YamlMetadataStream::has($path) ? $path : null;
    }
}
