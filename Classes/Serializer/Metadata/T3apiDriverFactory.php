<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use Doctrine\Common\Annotations\Reader;
use JMS\Serializer\Builder\DriverFactoryInterface;
use JMS\Serializer\Expression\CompilableExpressionEvaluatorInterface;
use JMS\Serializer\Metadata\Driver\TypedPropertiesDriver;
use JMS\Serializer\Naming\PropertyNamingStrategyInterface;
use Metadata\Driver\DriverInterface;

/**
 * Decorates `T3apiDriver` like `DefaultDriverFactory` of JMS serializer, but without `DefaultValuePropertyDriver`.
 * With default values JMS sets the default value of every property missing in the request body, also when an existing
 * object is updated (PATCH, cascade update of a related record) - all properties which were not sent would be reset.
 * New objects get their default values from the constructor, which is called by object constructors of t3api.
 *
 * @see https://github.com/schmittjoh/serializer/issues/1610
 * @internal
 */
final readonly class T3apiDriverFactory implements DriverFactoryInterface
{
    /**
     * @param iterable<MetadataReaderInterface> $metadataReaders Ordered by priority, the highest first
     */
    public function __construct(
        protected iterable $metadataReaders,
        protected PropertyNamingStrategyInterface $propertyNamingStrategy,
        protected ?CompilableExpressionEvaluatorInterface $expressionEvaluator = null
    ) {}

    /**
     * Metadata directories and annotation reader are not used, metadata is read by metadata readers only.
     */
    public function createDriver(array $metadataDirs, ?Reader $annotationReader = null): DriverInterface
    {
        $driver = new T3apiDriver(
            $this->metadataReaders,
            $this->propertyNamingStrategy,
            $this->expressionEvaluator
        );

        return new TypedPropertiesDriver($driver);
    }
}
