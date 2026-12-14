<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Dispatcher;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Dispatcher\Bootstrap;
use SourceBroker\T3api\Processor\CorsProcessor;
use SourceBroker\T3api\Response\HydraCollectionResponse;
use SourceBroker\T3api\Serializer\Metadata\AttributeMetadataReader;
use SourceBroker\T3api\Serializer\Subscriber\ResourceTypeSubscriber;
use SourceBroker\T3api\Service\SerializerService;
use Symfony\Component\Console\Tester\CommandTester;
use T3apiTests\FunctionalTest\Domain\Model\Article;
use T3apiTests\FunctionalTest\Serializer\AuthorMetadataReader;
use TYPO3\CMS\Core\Console\CommandRegistry;

/**
 * Built-in services of t3api can be enabled or disabled in Services.yaml of another extension.
 */
class CustomizedServicesDispatcherTest extends AbstractDispatcherTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/t3api',
        'typo3conf/ext/t3api/Tests/Functional/Fixtures/Extensions/t3api_functional_test',
        'typo3conf/ext/t3api/Tests/Functional/Fixtures/Extensions/t3api_functional_test_services',
    ];

    #[Test]
    public function serializerSubscriberIsEnabledByTag(): void
    {
        $subscribers = (new \ReflectionProperty(SerializerService::class, 'subscribers'))
            ->getValue($this->get(SerializerService::class));

        self::assertContains(ResourceTypeSubscriber::class, array_map(get_class(...), iterator_to_array($subscribers, false)));
    }

    #[Test]
    public function processorIsDisabledWithoutAutoconfiguration(): void
    {
        $processors = (new \ReflectionProperty(Bootstrap::class, 'processors'))->getValue($this->get(Bootstrap::class));

        self::assertSame([CorsProcessor::class], array_map(get_class(...), iterator_to_array($processors, false)));
    }

    #[Test]
    public function metadataReaderIsDisabledWithoutAutoconfiguration(): void
    {
        $metadataReaderCollection = (new \ReflectionProperty(SerializerService::class, 'metadataReaderCollection'))
            ->getValue($this->get(SerializerService::class));
        $metadataReaders = (new \ReflectionProperty($metadataReaderCollection, 'metadataReaders'))
            ->getValue($metadataReaderCollection);

        self::assertSame(
            [AuthorMetadataReader::class, AttributeMetadataReader::class],
            array_map(get_class(...), iterator_to_array($metadataReaders, false))
        );
        // Groups of `title` are configured only in YAML metadata of the fixture extension
        self::assertArrayNotHasKey(
            'groups',
            $metadataReaderCollection->read(new \ReflectionClass(Article::class))['properties']['title']
        );
    }

    #[Test]
    public function classesOfDisabledYamlMetadataReaderAreNotOfferedByCommand(): void
    {
        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('t3api:serializer:metadata'));
        $commandTester->setInputs([Article::class]);
        $commandTester->execute([]);

        self::assertStringContainsString(Article::class, $commandTester->getDisplay());
        self::assertStringNotContainsString(HydraCollectionResponse::class, $commandTester->getDisplay());
    }
}
