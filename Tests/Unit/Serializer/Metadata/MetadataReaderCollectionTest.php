<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderCollection;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Person;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class MetadataReaderCollectionTest extends UnitTestCase
{
    private MetadataReaderInterface $higherPriority;

    private MetadataReaderInterface $lowerPriority;

    protected function setUp(): void
    {
        parent::setUp();

        $this->higherPriority = self::createStub(MetadataReaderInterface::class);
        $this->higherPriority->method('read')->willReturn([
            'properties' => ['firstName' => ['serialized_name' => 'higher']],
        ]);
        $this->higherPriority->method('getResources')->willReturn(['/higher', '/shared']);

        $this->lowerPriority = self::createStub(MetadataReaderInterface::class);
        $this->lowerPriority->method('read')->willReturn([
            'properties' => ['firstName' => ['serialized_name' => 'lower', 'groups' => ['lower']]],
        ]);
        $this->lowerPriority->method('getResources')->willReturn(['/lower', '/shared']);
    }

    #[Test]
    public function metadataOfReaderWithHigherPriorityOverridesMetadataOfLowerPriority(): void
    {
        self::assertSame(
            ['properties' => ['firstName' => ['serialized_name' => 'higher', 'groups' => ['lower']]]],
            $this->createCollection()->read(new \ReflectionClass(Person::class))
        );
    }

    #[Test]
    public function metadataOfEveryReaderIsReadInOrderOfPriority(): void
    {
        $readers = [];
        $serializedNames = [];
        foreach ($this->createCollection()->readByReader(new \ReflectionClass(Person::class)) as $reader => $metadata) {
            $readers[] = $reader;
            $serializedNames[] = $metadata['properties']['firstName']['serialized_name'];
        }

        self::assertSame([$this->higherPriority, $this->lowerPriority], $readers);
        self::assertSame(['higher', 'lower'], $serializedNames);
    }

    #[Test]
    public function resourcesOfAllReadersAreCollectedOnce(): void
    {
        self::assertSame(
            ['/higher', '/shared', '/lower'],
            $this->createCollection()->getResources(new \ReflectionClass(Person::class))
        );
    }

    #[Test]
    public function classNamesAreReadFromYamlMetadataReaders(): void
    {
        $yamlMetadataReader = self::createStub(YamlMetadataReader::class);
        $yamlMetadataReader->method('getClassNames')->willReturn(['Vendor\\Foo', 'Vendor\\Bar']);

        self::assertSame(
            ['Vendor\\Foo', 'Vendor\\Bar'],
            (new MetadataReaderCollection([$this->higherPriority, $yamlMetadataReader]))->getYamlClassNames()
        );
        self::assertSame([], $this->createCollection()->getYamlClassNames());
    }

    #[Test]
    public function metadataWithoutReadersIsEmpty(): void
    {
        $collection = new MetadataReaderCollection([]);

        self::assertSame([], $collection->read(new \ReflectionClass(Person::class)));
        self::assertSame([], $collection->getResources(new \ReflectionClass(Person::class)));
    }

    private function createCollection(): MetadataReaderCollection
    {
        return new MetadataReaderCollection(new \ArrayIterator([$this->higherPriority, $this->lowerPriority]));
    }
}
