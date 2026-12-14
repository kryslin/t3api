<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use JMS\Serializer\Naming\IdenticalPropertyNamingStrategy;
use JMS\Serializer\Naming\SerializedNameAnnotationStrategy;
use Metadata\Cache\FileCache;
use Metadata\MetadataFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use SourceBroker\T3api\Serializer\Metadata\AttributeMetadataReader;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderCollection;
use SourceBroker\T3api\Serializer\Metadata\T3apiDriver;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use SourceBroker\T3api\Service\ApiConfigurationReader;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Address;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Metadata cached by JMS serializer is built again in debug mode, when a file of `fileResources` changes.
 */
class MetadataFreshnessTest extends UnitTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/' . uniqid('t3api_metadata_', true);
        GeneralUtility::mkdir_deep($this->directory . '/cache');
        GeneralUtility::mkdir_deep($this->directory . '/yaml');
        file_put_contents($this->directory . '/yaml/Address.yaml', '');
    }

    protected function tearDown(): void
    {
        GeneralUtility::rmdir($this->directory, true);

        parent::tearDown();
    }

    #[Test]
    public function cachedMetadataIsUsedWhenResourcesAreNotChanged(): void
    {
        $driver = $this->createDriver(self::once());

        $this->loadMetadata($driver, true);
        $this->loadMetadata($driver, true);
    }

    #[Test]
    public function metadataIsBuiltAgainWhenYamlFileChanges(): void
    {
        $driver = $this->createDriver(self::exactly(2));

        $this->loadMetadata($driver, true);
        touch($this->directory . '/yaml/Address.yaml', time() + 10);
        $this->loadMetadata($driver, true);
    }

    #[Test]
    public function metadataIsBuiltAgainWhenFileIsAddedToYamlDirectory(): void
    {
        $driver = $this->createDriver(self::exactly(2));

        $this->loadMetadata($driver, true);
        touch($this->directory . '/yaml', time() + 10);
        $this->loadMetadata($driver, true);
    }

    #[Test]
    public function metadataIsBuiltAgainWhenYamlFileIsRemoved(): void
    {
        $driver = $this->createDriver(self::exactly(2));

        $this->loadMetadata($driver, true);
        unlink($this->directory . '/yaml/Address.yaml');
        $this->loadMetadata($driver, true);
    }

    #[Test]
    public function cachedMetadataIsUsedWithoutDebugModeWhenYamlFileChanges(): void
    {
        $driver = $this->createDriver(self::once());

        $this->loadMetadata($driver, false);
        touch($this->directory . '/yaml/Address.yaml', time() + 10);
        $this->loadMetadata($driver, false);
    }

    private function loadMetadata(T3apiDriver $driver, bool $debug): void
    {
        $metadataFactory = new MetadataFactory($driver, debug: $debug);
        $metadataFactory->setCache(new FileCache($this->directory . '/cache'));

        self::assertNotNull($metadataFactory->getMetadataForClass(Address::class));
    }

    private function createDriver(mixed $expectedReads): T3apiDriver
    {
        /** @var YamlMetadataReader&MockObject $yamlMetadataReader */
        $yamlMetadataReader = $this->createMock(YamlMetadataReader::class);
        $yamlMetadataReader->expects($expectedReads)->method('read')->willReturn([]);
        $yamlMetadataReader->method('getResources')->willReturn([
            $this->directory . '/yaml/Address.yaml',
            $this->directory . '/yaml',
        ]);

        return new T3apiDriver(
            new MetadataReaderCollection([$yamlMetadataReader, new AttributeMetadataReader(new ApiConfigurationReader())]),
            new SerializedNameAnnotationStrategy(new IdenticalPropertyNamingStrategy())
        );
    }
}
