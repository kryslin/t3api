<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use JMS\Serializer\Expression\CompilableExpressionEvaluatorInterface;
use JMS\Serializer\Metadata\Driver\YamlDriver;
use JMS\Serializer\Naming\PropertyNamingStrategyInterface;
use JMS\Serializer\Type\ParserInterface;
use Metadata\ClassMetadata;
use Metadata\Driver\DriverInterface;
use Metadata\Driver\FileLocatorInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Builds metadata of a class from attributes of t3api and YAML files. Merged metadata is passed in memory to
 * `YamlDriver` of JMS serializer, so every key of JMS YAML metadata is supported. JMS serializer calls the driver
 * only when metadata is missing in its cache, in debug mode also when a file of `fileResources` changes.
 */
class T3apiDriver implements DriverInterface, FileLocatorInterface
{
    protected readonly YamlDriver $yamlDriver;

    public function __construct(
        protected readonly AttributeMetadataReader $attributeMetadataReader,
        protected readonly YamlMetadataReader $yamlMetadataReader,
        PropertyNamingStrategyInterface $propertyNamingStrategy,
        ?ParserInterface $typeParser = null,
        ?CompilableExpressionEvaluatorInterface $expressionEvaluator = null
    ) {
        $this->yamlDriver = new YamlDriver($this, $propertyNamingStrategy, $typeParser, $expressionEvaluator);
    }

    public function loadMetadataForClass(\ReflectionClass $class): ?ClassMetadata
    {
        $metadata = array_replace_recursive(
            $this->attributeMetadataReader->read($class),
            $this->yamlMetadataReader->read($class->getName())
        );

        $path = YamlMetadataStream::add($class->getName(), Yaml::dump([$class->getName() => $metadata], 99));
        try {
            $classMetadata = $this->yamlDriver->loadMetadataForClass($class);
        } finally {
            YamlMetadataStream::remove($path);
        }

        if ($classMetadata !== null) {
            $classMetadata->fileResources = $this->getFileResources($class);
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

    /**
     * Files of the class, its parents and traits (inherited properties are part of metadata of the class) and
     * resources of YAML metadata.
     *
     * @return string[]
     */
    protected function getFileResources(\ReflectionClass $class): array
    {
        $files = [];
        for ($reflectionClass = $class; $reflectionClass !== false; $reflectionClass = $reflectionClass->getParentClass()) {
            $files[] = $reflectionClass->getFileName();
            foreach ($this->getTraits($reflectionClass) as $trait) {
                $files[] = $trait->getFileName();
            }
        }

        return array_values(array_unique(array_filter(
            array_merge($files, $this->yamlMetadataReader->getResources($class->getName()))
        )));
    }

    /**
     * @return \ReflectionClass[]
     */
    protected function getTraits(\ReflectionClass $class): array
    {
        $traits = [];
        foreach ($class->getTraits() as $trait) {
            $traits[] = $trait;
            array_push($traits, ...$this->getTraits($trait));
        }

        return $traits;
    }
}
