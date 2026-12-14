<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Dispatcher;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Dispatcher\Bootstrap;
use SourceBroker\T3api\Dispatcher\HeadlessDispatcher;
use SourceBroker\T3api\OperationHandler\CollectionGetOperationHandler;
use SourceBroker\T3api\OperationHandler\CollectionMethodNotAllowedOperationHandler;
use SourceBroker\T3api\OperationHandler\CollectionPostOperationHandler;
use SourceBroker\T3api\OperationHandler\FileUploadOperationHandler;
use SourceBroker\T3api\OperationHandler\ItemDeleteOperationHandler;
use SourceBroker\T3api\OperationHandler\ItemGetOperationHandler;
use SourceBroker\T3api\OperationHandler\ItemMethodNotAllowedOperationHandler;
use SourceBroker\T3api\OperationHandler\ItemPatchOperationHandler;
use SourceBroker\T3api\OperationHandler\ItemPutOperationHandler;
use SourceBroker\T3api\OperationHandler\OptionsOperationHandler;
use SourceBroker\T3api\Processor\CorsProcessor;
use SourceBroker\T3api\Processor\OriginValidationProcessor;
use SourceBroker\T3api\Serializer\Construction\ExtbaseObjectConstructor;
use SourceBroker\T3api\Serializer\Construction\InitializedObjectConstructor;
use SourceBroker\T3api\Serializer\Handler\AbstractDomainObjectHandler;
use SourceBroker\T3api\Serializer\Handler\CurrentFeUserHandler;
use SourceBroker\T3api\Serializer\Handler\FileReferenceHandler;
use SourceBroker\T3api\Serializer\Handler\ImageHandler;
use SourceBroker\T3api\Serializer\Handler\ObjectStorageHandler;
use SourceBroker\T3api\Serializer\Handler\PasswordHashHandler;
use SourceBroker\T3api\Serializer\Handler\RecordUriHandler;
use SourceBroker\T3api\Serializer\Handler\RteHandler;
use SourceBroker\T3api\Serializer\Handler\TypolinkHandler;
use SourceBroker\T3api\Serializer\Metadata\AttributeMetadataReader;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use SourceBroker\T3api\Serializer\Subscriber\AbstractEntitySubscriber;
use SourceBroker\T3api\Serializer\Subscriber\CacheTagSubscriber;
use SourceBroker\T3api\Serializer\Subscriber\CurrentFeUserSubscriber;
use SourceBroker\T3api\Serializer\Subscriber\FileReferenceSubscriber;
use SourceBroker\T3api\Serializer\Subscriber\FileTokenSubscriber;
use SourceBroker\T3api\Serializer\Subscriber\ThrowableSubscriber;
use SourceBroker\T3api\Service\SerializerService;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Symfony\Component\Routing\RequestContext;
use T3apiTests\FunctionalTest\Domain\Model\Author;
use T3apiTests\FunctionalTest\OperationHandler\HeaderOperationHandler;
use T3apiTests\FunctionalTest\Serializer\AuthorMetadataReader;
use T3apiTests\FunctionalTest\Serializer\InertObjectConstructor;
use T3apiTests\FunctionalTest\Serializer\InertSerializerHandler;
use T3apiTests\FunctionalTest\Serializer\InertSerializerSubscriber;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;

/**
 * Extensions of t3api (built-in ones and the ones of the fixture extension) are registered as tagged services,
 * ordered by priority.
 */
class ExtensionPointsDispatcherTest extends AbstractDispatcherTestCase
{
    #[Test]
    public function operationHandlersAreOrderedByPriority(): void
    {
        $classes = $this->getClasses($this->get(Bootstrap::class), 'operationHandlers');

        self::assertSame(
            [OptionsOperationHandler::class, FileUploadOperationHandler::class, HeaderOperationHandler::class],
            array_slice($classes, 0, 3)
        );
        self::assertEqualsCanonicalizing(
            [
                CollectionGetOperationHandler::class,
                CollectionPostOperationHandler::class,
                ItemGetOperationHandler::class,
                ItemPutOperationHandler::class,
                ItemPatchOperationHandler::class,
                ItemDeleteOperationHandler::class,
            ],
            array_slice($classes, 3, 6)
        );
        self::assertEqualsCanonicalizing(
            [CollectionMethodNotAllowedOperationHandler::class, ItemMethodNotAllowedOperationHandler::class],
            array_slice($classes, 9)
        );
    }

    #[Test]
    public function operationHandlerOfOtherExtensionHandlesSupportedRequest(): void
    {
        $response = $this->createBootstrap()->process(
            (new ServerRequest('https://example.com/_api/articles/1', 'GET'))
                ->withHeader(HeaderOperationHandler::HEADER, '1')
        );

        self::assertSame(
            ['handler' => HeaderOperationHandler::class, 'operation' => 'get'],
            json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR)
        );
    }

    #[Test]
    public function processorsAreOrderedByPriority(): void
    {
        self::assertSame(
            [CorsProcessor::class, OriginValidationProcessor::class],
            $this->getClasses($this->get(Bootstrap::class), 'processors')
        );
    }

    #[Test]
    public function serializerHandlersAreOrderedByPriority(): void
    {
        self::assertSame(
            [
                InertSerializerHandler::class,
                AbstractDomainObjectHandler::class,
                ObjectStorageHandler::class,
                FileReferenceHandler::class,
                ImageHandler::class,
                RecordUriHandler::class,
                TypolinkHandler::class,
                CurrentFeUserHandler::class,
                RteHandler::class,
                PasswordHashHandler::class,
            ],
            $this->getClasses($this->get(SerializerService::class), 'handlers')
        );
    }

    #[Test]
    public function serializerSubscribersAreOrderedByPriority(): void
    {
        self::assertSame(
            [
                FileReferenceSubscriber::class,
                AbstractEntitySubscriber::class,
                ThrowableSubscriber::class,
                CurrentFeUserSubscriber::class,
                CacheTagSubscriber::class,
                FileTokenSubscriber::class,
                InertSerializerSubscriber::class,
            ],
            $this->getClasses($this->get(SerializerService::class), 'subscribers')
        );
    }

    #[Test]
    public function serializerObjectConstructorsAreOrderedByPriority(): void
    {
        $objectConstructorChain = (new \ReflectionProperty(SerializerService::class, 'objectConstructorChain'))
            ->getValue($this->get(SerializerService::class));

        self::assertSame(
            [InitializedObjectConstructor::class, InertObjectConstructor::class, ExtbaseObjectConstructor::class],
            $this->getClasses($objectConstructorChain, 'constructors')
        );
    }

    #[Test]
    public function serializerMetadataReadersAreOrderedByPriority(): void
    {
        self::assertSame(
            [YamlMetadataReader::class, AuthorMetadataReader::class, AttributeMetadataReader::class],
            $this->getClasses(
                (new \ReflectionProperty(SerializerService::class, 'metadataReaderCollection'))
                    ->getValue($this->get(SerializerService::class)),
                'metadataReaders'
            )
        );
    }

    #[Test]
    public function metadataOfReaderOfOtherExtensionIsUsed(): void
    {
        $json = json_decode($this->get(SerializerService::class)->serialize(new Author()), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('added by metadata reader', $json['readerMarker']);
        self::assertSame('', $json['name']);
    }

    #[Test]
    public function headlessDispatcherProcessesOperation(): void
    {
        $symfonyRequest = SymfonyRequest::create('https://example.com/_api/articles', 'GET');
        $response = new Response();

        $json = json_decode(
            $this->get(HeadlessDispatcher::class)->processOperationByRequest(
                (new RequestContext())->fromRequest($symfonyRequest),
                $symfonyRequest,
                $response
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertArrayHasKey('hydra:member', $json);
        self::assertArrayHasKey('hydra:totalItems', $json);
    }

    /**
     * @return class-string[]
     */
    private function getClasses(object $object, string $property): array
    {
        return array_map(
            get_class(...),
            iterator_to_array((new \ReflectionProperty($object, $property))->getValue($object), false)
        );
    }
}
