<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Naming\IdenticalPropertyNamingStrategy;
use JMS\Serializer\Naming\SerializedNameAnnotationStrategy;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\AttributeMetadataReader;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderCollection;
use SourceBroker\T3api\Serializer\Metadata\T3apiDriverFactory;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use SourceBroker\T3api\Service\ApiConfigurationReader;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\EmptyGroupsBook;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class T3apiDriverFactoryTest extends UnitTestCase
{
    #[Test]
    public function defaultValuesOfPropertiesAreNotSet(): void
    {
        $yamlMetadataReader = self::createStub(YamlMetadataReader::class);
        $yamlMetadataReader->method('read')->willReturn([]);
        $yamlMetadataReader->method('getResources')->willReturn([]);

        $driver = (new T3apiDriverFactory(
            new MetadataReaderCollection([$yamlMetadataReader, new AttributeMetadataReader(new ApiConfigurationReader())]),
            new SerializedNameAnnotationStrategy(new IdenticalPropertyNamingStrategy())
        ))->createDriver([]);
        $metadata = $driver->loadMetadataForClass(new \ReflectionClass(EmptyGroupsBook::class));

        self::assertInstanceOf(ClassMetadata::class, $metadata);
        self::assertSame('string', $metadata->propertyMetadata['title']->type['name']);
        self::assertNotTrue($metadata->propertyMetadata['title']->hasDefault);
        self::assertNull($metadata->propertyMetadata['title']->defaultValue);
    }
}
