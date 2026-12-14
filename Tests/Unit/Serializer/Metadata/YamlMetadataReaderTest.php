<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Address;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Category;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Tag;
use TYPO3\CMS\Core\Package\PackageInterface;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class YamlMetadataReaderTest extends UnitTestCase
{
    private string $extensionPath;

    private ?PackageManager $originalPackageManager = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extensionPath = sys_get_temp_dir() . '/' . uniqid('t3api_test_', true) . '/';
        GeneralUtility::mkdir_deep($this->extensionPath . 'Configuration/T3api/Serialization/');
        GeneralUtility::mkdir_deep($this->extensionPath . 'Resources/Private/Serializer/');
        touch($this->extensionPath . 'Configuration/T3api/Serialization/a.yaml');
        touch($this->extensionPath . 'Configuration/T3api/Serialization/b.yml');
        touch($this->extensionPath . 'Resources/Private/Serializer/c.yml');

        $packageManagerProperty = new \ReflectionProperty(ExtensionManagementUtility::class, 'packageManager');
        if ($packageManagerProperty->isInitialized()) {
            $this->originalPackageManager = $packageManagerProperty->getValue();
        }

        $package = self::createStub(PackageInterface::class);
        $package->method('getPackagePath')->willReturn($this->extensionPath);
        $packageManager = self::createStub(PackageManager::class);
        $packageManager->method('getActivePackages')->willReturn([uniqid('t3api_test_') => $package]);
        $packageManager->method('isPackageActive')->willReturn(true);
        $packageManager->method('getPackage')->willReturn($package);
        ExtensionManagementUtility::setPackageManager($packageManager);
    }

    protected function tearDown(): void
    {
        GeneralUtility::rmdir($this->extensionPath, true);
        if ($this->originalPackageManager !== null) {
            ExtensionManagementUtility::setPackageManager($this->originalPackageManager);
        }

        parent::tearDown();
    }

    #[Test]
    public function filesOfExtensionsAreLoadedAfterRegisteredDirectories(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['serializerMetadataDirs'] = [
            $this->extensionPath . 'Resources/Private/Serializer',
        ];

        self::assertSame(
            [
                $this->extensionPath . 'Resources/Private/Serializer/c.yml',
                $this->extensionPath . 'Configuration/T3api/Serialization/a.yaml',
                $this->extensionPath . 'Configuration/T3api/Serialization/b.yml',
            ],
            $this->getMetadataFiles()
        );
    }

    #[Test]
    public function filesOfRegisteredDirectoryAreNotLoadedTwice(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['serializerMetadataDirs'] = [
            $this->extensionPath . 'Configuration/T3api/Serialization',
            $this->extensionPath . 'Resources/Private/Serializer',
        ];

        self::assertSame(
            [
                $this->extensionPath . 'Configuration/T3api/Serialization/b.yml',
                $this->extensionPath . 'Resources/Private/Serializer/c.yml',
            ],
            $this->getMetadataFiles()
        );
    }

    #[Test]
    public function metadataOfClassIsMergedFromAllFiles(): void
    {
        $this->registerMetadata();

        $yamlMetadataReader = new YamlMetadataReader();

        self::assertSame(
            ['properties' => ['title' => ['groups' => ['api'], 'serialized_name' => 'heading']]],
            $yamlMetadataReader->read(new \ReflectionClass(Tag::class))
        );
        self::assertSame(['exclude' => true], $yamlMetadataReader->read(new \ReflectionClass(Category::class)));
        self::assertSame([], $yamlMetadataReader->read(new \ReflectionClass(Address::class)));
        self::assertSame([Tag::class, Category::class], $yamlMetadataReader->getClassNames());
    }

    #[Test]
    public function resourcesContainFilesOfClassAndAllDirectories(): void
    {
        $this->registerMetadata();
        GeneralUtility::mkdir_deep($this->extensionPath . 'Resources/Private/Empty/');
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['serializerMetadataDirs'][] = $this->extensionPath . 'Resources/Private/Empty/';

        $yamlMetadataReader = new YamlMetadataReader();
        $directories = [
            $this->extensionPath . 'Resources/Private/Serializer',
            $this->extensionPath . 'Resources/Private/Empty',
            $this->extensionPath . 'Configuration/T3api/Serialization',
        ];

        self::assertSame(
            array_merge(
                [
                    $this->extensionPath . 'Resources/Private/Serializer/c.yml',
                    $this->extensionPath . 'Configuration/T3api/Serialization/a.yaml',
                ],
                $directories
            ),
            $yamlMetadataReader->getResources(new \ReflectionClass(Tag::class))
        );
        self::assertSame($directories, $yamlMetadataReader->getResources(new \ReflectionClass(Address::class)));
    }

    private function registerMetadata(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['serializerMetadataDirs'] = [
            $this->extensionPath . 'Resources/Private/Serializer',
        ];
        file_put_contents(
            $this->extensionPath . 'Resources/Private/Serializer/c.yml',
            "SourceBroker\\T3api\\Tests\\Unit\\Fixtures\\Domain\\Model\\Tag:\n  properties:\n    title:\n      groups: [api]\n      serialized_name: name\n"
        );
        file_put_contents(
            $this->extensionPath . 'Configuration/T3api/Serialization/a.yaml',
            "SourceBroker\\T3api\\Tests\\Unit\\Fixtures\\Domain\\Model\\Tag:\n  properties:\n    title:\n      serialized_name: heading\nSourceBroker\\T3api\\Tests\\Unit\\Fixtures\\Domain\\Model\\Category:\n  exclude: true\n"
        );
    }

    private function getMetadataFiles(): array
    {
        return (new \ReflectionMethod(YamlMetadataReader::class, 'getMetadataFiles'))->invoke(new YamlMetadataReader());
    }
}
