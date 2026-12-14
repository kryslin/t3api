<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use JMS\Serializer\Expression\ExpressionEvaluator;
use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Metadata\ExpressionPropertyMetadata;
use JMS\Serializer\Naming\IdenticalPropertyNamingStrategy;
use JMS\Serializer\Naming\SerializedNameAnnotationStrategy;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\AttributeMetadataReader;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface;
use SourceBroker\T3api\Serializer\Metadata\T3apiDriver;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataStream;
use SourceBroker\T3api\Service\ApiConfigurationReader;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\AbstractEntry;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\ContactDataTrait;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Person;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class T3apiDriverTest extends UnitTestCase
{
    #[Test]
    public function metadataIsReadFromAttributes(): void
    {
        $metadata = $this->loadMetadata(Person::class);

        self::assertSame('familyName', $metadata->propertyMetadata['maidenName']->serializedName);
        self::assertSame('string', $metadata->propertyMetadata['firstName']->type['name']);
        self::assertSame('fullName', $metadata->propertyMetadata['fullName']->serializedName);
        self::assertSame('getFullName', $metadata->propertyMetadata['fullName']->getter);
    }

    #[Test]
    public function yamlMetadataOverridesAttributes(): void
    {
        $metadata = $this->loadMetadata(Person::class, [
            'properties' => [
                'maidenName' => ['serialized_name' => 'birthName', 'groups' => ['api_person']],
            ],
        ]);

        self::assertSame('birthName', $metadata->propertyMetadata['maidenName']->serializedName);
        self::assertSame(['api_person'], $metadata->propertyMetadata['maidenName']->groups);
        self::assertSame('string', $metadata->propertyMetadata['maidenName']->type['name']);
    }

    #[Test]
    public function virtualPropertyWithExpressionIsReadFromYaml(): void
    {
        $metadata = $this->loadMetadata(Person::class, [
            'virtual_properties' => [
                'initials' => ['exp' => 'object.getFullName()', 'serialized_name' => 'initials', 'type' => 'string'],
            ],
        ]);

        self::assertInstanceOf(ExpressionPropertyMetadata::class, $metadata->propertyMetadata['initials']);
    }

    #[Test]
    public function classKeysOfJmsYamlMetadataAreSupported(): void
    {
        self::assertSame([], $this->loadMetadata(Person::class, ['exclude' => true])->propertyMetadata);
    }

    #[Test]
    public function propertyIsExcludedByExposeWithExclusionPolicyAll(): void
    {
        // Every property has metadata from attributes (at least its type), so JMS treats it as exposed
        $metadata = $this->loadMetadata(Person::class, [
            'exclusion_policy' => 'ALL',
            'properties' => [
                'lastName' => ['expose' => false],
            ],
        ]);

        self::assertArrayHasKey('firstName', $metadata->propertyMetadata);
        self::assertArrayNotHasKey('lastName', $metadata->propertyMetadata);
    }

    #[Test]
    public function fileResourcesContainClassHierarchyTraitsAndYamlResources(): void
    {
        $metadata = $this->loadMetadata(Person::class, [], ['/path/to/Person.yaml', '/path/to']);

        self::assertSame(
            [
                '/path/to/Person.yaml',
                '/path/to',
                (new \ReflectionClass(Person::class))->getFileName(),
                (new \ReflectionClass(AbstractEntry::class))->getFileName(),
                (new \ReflectionClass(ContactDataTrait::class))->getFileName(),
            ],
            $metadata->fileResources
        );
    }

    #[Test]
    public function fileResourcesOfInternalClassContainYamlResources(): void
    {
        self::assertSame(['/path/to/Throwable.yml'], $this->loadMetadata(\Exception::class, [], ['/path/to/Throwable.yml'])->fileResources);
    }

    #[Test]
    public function metadataIsRemovedFromMemoryAfterLoading(): void
    {
        $this->loadMetadata(Person::class);

        self::assertFalse(YamlMetadataStream::has(YamlMetadataStream::getPath(Person::class)));
    }

    #[Test]
    public function metadataIsRemovedFromMemoryWhenLoadingFails(): void
    {
        try {
            $this->loadMetadata(Person::class, ['properties' => ['firstName' => ['type' => 'array<']]]);
            self::fail('Exception expected for invalid type');
        } catch (\Throwable) {
        }

        self::assertFalse(YamlMetadataStream::has(YamlMetadataStream::getPath(Person::class)));
    }

    #[Test]
    public function metadataOfReaderWithHigherPriorityOverridesMetadataOfLowerPriority(): void
    {
        $higherPriority = self::createStub(MetadataReaderInterface::class);
        $higherPriority->method('read')->willReturn(['properties' => ['firstName' => ['serialized_name' => 'higher']]]);
        $higherPriority->method('getResources')->willReturn(['/higher', '/shared']);
        $lowerPriority = self::createStub(MetadataReaderInterface::class);
        $lowerPriority->method('read')->willReturn([
            'properties' => ['firstName' => ['serialized_name' => 'lower', 'groups' => ['lower'], 'type' => 'string']],
        ]);
        $lowerPriority->method('getResources')->willReturn(['/lower', '/shared']);

        $metadata = (new T3apiDriver(
            new \ArrayIterator([$higherPriority, $lowerPriority]),
            new SerializedNameAnnotationStrategy(new IdenticalPropertyNamingStrategy())
        ))->loadMetadataForClass(new \ReflectionClass(Person::class));

        self::assertInstanceOf(ClassMetadata::class, $metadata);
        self::assertSame('higher', $metadata->propertyMetadata['firstName']->serializedName);
        self::assertSame(['lower'], $metadata->propertyMetadata['firstName']->groups);
        self::assertSame(['/higher', '/shared', '/lower'], $metadata->fileResources);
    }

    #[Test]
    public function metadataIsLocatedOnlyWhileLoading(): void
    {
        self::assertNull($this->createDriver()->findFileForClass(new \ReflectionClass(Person::class), 'yml'));
    }

    private function loadMetadata(string $class, array $yamlMetadata = [], array $yamlResources = []): ClassMetadata
    {
        $metadata = $this->createDriver($yamlMetadata, $yamlResources)->loadMetadataForClass(new \ReflectionClass($class));
        self::assertInstanceOf(ClassMetadata::class, $metadata);

        return $metadata;
    }

    private function createDriver(array $yamlMetadata = [], array $yamlResources = []): T3apiDriver
    {
        $yamlMetadataReader = self::createStub(YamlMetadataReader::class);
        $yamlMetadataReader->method('read')->willReturn($yamlMetadata);
        $yamlMetadataReader->method('getResources')->willReturn($yamlResources);

        return new T3apiDriver(
            [$yamlMetadataReader, new AttributeMetadataReader(new ApiConfigurationReader())],
            new SerializedNameAnnotationStrategy(new IdenticalPropertyNamingStrategy()),
            new ExpressionEvaluator(new ExpressionLanguage())
        );
    }
}
