<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use SourceBroker\T3api\Attribute\Serializer\Exclude;
use SourceBroker\T3api\Attribute\Serializer\Groups;
use SourceBroker\T3api\Attribute\Serializer\MaxDepth;
use SourceBroker\T3api\Attribute\Serializer\ReadOnlyProperty;
use SourceBroker\T3api\Attribute\Serializer\SerializedName;
use SourceBroker\T3api\Attribute\Serializer\Type\TypeInterface;
use SourceBroker\T3api\Attribute\Serializer\VirtualProperty;
use SourceBroker\T3api\Serializer\Handler\HandlerParams;
use SourceBroker\T3api\Service\ApiConfigurationReader;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\PropertyInfo\Extractor\PhpDocExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\PropertyInfo\Type;

/**
 * Reads serializer metadata of a class from attributes of t3api, types missing in attributes are read with
 * PropertyInfo.
 */
#[AsTaggedItem(priority: 100)]
class AttributeMetadataReader implements MetadataReaderInterface
{
    protected const CONFIGURATIONS = [
        Exclude::class,
        Groups::class,
        MaxDepth::class,
        ReadOnlyProperty::class,
        SerializedName::class,
        TypeInterface::class,
        VirtualProperty::class,
    ];

    /**
     * There is a reason why `PhpDocExtractor` is the first extractor. It is most flexible and allows to specify more
     * information than e.g. type hints.
     *
     * @var PropertyTypeExtractorInterface[]
     */
    protected array $propertyTypeExtractors;

    public function __construct(protected readonly ApiConfigurationReader $apiConfigurationReader)
    {
        $this->propertyTypeExtractors = [
            new PhpDocExtractor(),
            new ReflectionExtractor(),
        ];
    }

    /**
     * @return array{properties: mixed[], virtual_properties: mixed[]}
     */
    public function read(\ReflectionClass $class): array
    {
        return [
            'properties' => $this->getProperties($class),
            'virtual_properties' => $this->getVirtualProperties($class),
        ];
    }

    /**
     * Files of the class, its parents and traits - inherited properties are part of metadata of the class.
     */
    public function getResources(\ReflectionClass $class): array
    {
        $files = [];
        for ($reflectionClass = $class; $reflectionClass !== false; $reflectionClass = $reflectionClass->getParentClass()) {
            $files[] = $reflectionClass->getFileName();
            foreach ($this->getTraits($reflectionClass) as $trait) {
                $files[] = $trait->getFileName();
            }
        }

        return array_values(array_unique(array_filter($files)));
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

    protected function getProperties(\ReflectionClass $reflectionClass): array
    {
        $properties = [];

        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            $properties[$reflectionProperty->getName()] = $this->getPropertyMetadataFromConfigurations(
                $this->apiConfigurationReader->getMemberConfigurations($reflectionProperty, self::CONFIGURATIONS)
            );
            if (empty($properties[$reflectionProperty->getName()]['type'])) {
                $type = $this->getPropertyType($reflectionClass->getName(), $reflectionProperty->getName());

                if ($type !== null) {
                    $properties[$reflectionProperty->getName()]['type'] = $type;
                }
            }
        }

        return $properties;
    }

    protected function getVirtualProperties(\ReflectionClass $reflectionClass): array
    {
        $virtualProperties = [];

        foreach ($reflectionClass->getMethods(\ReflectionMethod::IS_PUBLIC) as $reflectionMethod) {
            $configurations = $this->apiConfigurationReader->getMemberConfigurations(
                $reflectionMethod,
                self::CONFIGURATIONS
            );
            $virtualProperty = array_values(array_filter(
                $configurations,
                static fn(object $configuration): bool => $configuration instanceof VirtualProperty
            ))[0] ?? null;

            if (!$virtualProperty instanceof VirtualProperty) {
                continue;
            }

            if (str_starts_with($reflectionMethod->getName(), 'is')) {
                $accessorName = lcfirst(substr($reflectionMethod->getName(), 2));
            } elseif (str_starts_with($reflectionMethod->getName(), 'get')) {
                $accessorName = lcfirst(substr($reflectionMethod->getName(), 3));
            } elseif (str_starts_with($reflectionMethod->getName(), 'has')) {
                $accessorName = lcfirst(substr($reflectionMethod->getName(), 3));
            } else {
                $accessorName = $reflectionMethod->getName();
            }

            $propertyName = !empty($virtualProperty->name) ? $virtualProperty->name : $accessorName;

            $virtualProperties[$reflectionMethod->getName()] = array_merge(
                [
                    'name' => $propertyName,
                    'serialized_name' => $propertyName,
                ],
                $this->getPropertyMetadataFromConfigurations($configurations)
            );

            if (empty($virtualProperties[$reflectionMethod->getName()]['type'])) {
                $virtualProperties[$reflectionMethod->getName()]['type'] = $this->getPropertyType(
                    $reflectionClass->getName(),
                    $accessorName
                );
            }
        }

        return $virtualProperties;
    }

    protected function getPropertyType(string $className, string $propertyName): ?string
    {
        foreach ($this->propertyTypeExtractors as $propertyTypeExtractor) {
            $types = $propertyTypeExtractor->getTypes($className, $propertyName);

            if (empty($types)) {
                continue;
            }

            return $this->stringifyPropertyType(array_shift($types));
        }

        return null;
    }

    protected function stringifyPropertyType(Type $type): string
    {
        if ($type->isCollection()) {
            $collectionValueTypes = $type->getCollectionValueTypes();
            if (!empty($collectionValueTypes)) {
                $subTypes = array_map($this->stringifyPropertyType(...), $collectionValueTypes);
                $subType = implode(', ', $subTypes);

                if ($type->getClassName() !== null && $type->getClassName() !== '') {
                    return sprintf('%s<%s>', $type->getClassName(), $subType);
                }

                return sprintf('array<%s>', $subType);
            }

            return 'array';
        }

        if ($type->getClassName() !== null && $type->getClassName() !== '') {
            if (is_a($type->getClassName(), \DateTime::class, true)) {
                return sprintf('DateTime<\'%s\'>', \DateTimeInterface::RFC3339_EXTENDED);
            }

            if (is_a($type->getClassName(), \DateTimeImmutable::class, true)) {
                return sprintf('DateTimeImmutable<\'%s\'>', \DateTimeInterface::RFC3339_EXTENDED);
            }

            return $type->getClassName();
        }

        return $type->getBuiltinType();
    }

    /**
     * @param object[] $configurations
     */
    protected function getPropertyMetadataFromConfigurations(array $configurations): array
    {
        $metadata = [];

        foreach ($configurations as $configuration) {
            if ($configuration instanceof Groups) {
                $metadata['groups'] = $configuration->groups;
            } elseif ($configuration instanceof TypeInterface) {
                $metadata['type'] = $configuration->getName();

                if ($configuration->getParams() !== []) {
                    $metadata['type'] .= sprintf('<%s>', HandlerParams::encode($configuration->getParams()));
                }
            } elseif ($configuration instanceof ReadOnlyProperty) {
                $metadata['read_only'] = $configuration->readOnly;
            } elseif ($configuration instanceof Exclude) {
                if ($configuration->if !== '') {
                    $metadata['exclude_if'] = $configuration->if;
                } else {
                    $metadata['exclude'] = true;
                }
            } elseif ($configuration instanceof MaxDepth) {
                $metadata['max_depth'] = $configuration->depth;
            } elseif ($configuration instanceof SerializedName) {
                $metadata['serialized_name'] = $configuration->name;
            }
        }

        return $metadata;
    }
}
