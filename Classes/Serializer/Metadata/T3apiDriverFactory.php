<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use Doctrine\Common\Annotations\Reader;
use JMS\Serializer\Builder\DriverFactoryInterface;
use JMS\Serializer\Expression\CompilableExpressionEvaluatorInterface;
use JMS\Serializer\Metadata\Driver\TypedPropertiesDriver;
use JMS\Serializer\Naming\PropertyNamingStrategyInterface;
use JMS\Serializer\Type\ParserInterface;
use Metadata\Driver\DriverInterface;

/**
 * Decorates `T3apiDriver` like `DefaultDriverFactory` of JMS serializer, but without `DefaultValuePropertyDriver`.
 * With default values JMS sets the default value of every property missing in the request body, also when an existing
 * object is updated (PATCH, cascade update of a related record) - all properties which were not sent would be reset.
 * New objects get their default values from the constructor, which is called by object constructors of t3api.
 *
 * @see https://github.com/schmittjoh/serializer/issues/1610
 */
class T3apiDriverFactory implements DriverFactoryInterface
{
    public function __construct(
        protected readonly AttributeMetadataReader $attributeMetadataReader,
        protected readonly YamlMetadataReader $yamlMetadataReader,
        protected readonly PropertyNamingStrategyInterface $propertyNamingStrategy,
        protected readonly ParserInterface $typeParser,
        protected readonly ?CompilableExpressionEvaluatorInterface $expressionEvaluator = null
    ) {}

    /**
     * Metadata directories and annotation reader are not used, metadata is read from attributes of t3api and YAML
     * files only.
     */
    public function createDriver(array $metadataDirs, ?Reader $annotationReader = null): DriverInterface
    {
        $driver = new T3apiDriver(
            $this->attributeMetadataReader,
            $this->yamlMetadataReader,
            $this->propertyNamingStrategy,
            $this->typeParser,
            $this->expressionEvaluator
        );

        return new TypedPropertiesDriver($driver, $this->typeParser);
    }
}
