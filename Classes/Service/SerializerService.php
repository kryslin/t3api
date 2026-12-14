<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Service;

use JMS\Serializer\Builder\DriverFactoryInterface;
use JMS\Serializer\DeserializationContext;
use JMS\Serializer\EventDispatcher\EventDispatcher;
use JMS\Serializer\EventDispatcher\EventSubscriberInterface;
use JMS\Serializer\Expression\ExpressionEvaluator;
use JMS\Serializer\Handler\HandlerRegistry;
use JMS\Serializer\Handler\SubscribingHandlerInterface;
use JMS\Serializer\Naming\IdenticalPropertyNamingStrategy;
use JMS\Serializer\Naming\PropertyNamingStrategyInterface;
use JMS\Serializer\Naming\SerializedNameAnnotationStrategy;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use JMS\Serializer\SerializerInterface;
use Metadata\MetadataFactory;
use Metadata\MetadataFactoryInterface;
use SourceBroker\T3api\Attribute\AsSerializerHandler;
use SourceBroker\T3api\Attribute\AsSerializerSubscriber;
use SourceBroker\T3api\Serializer\Accessor\AccessorStrategy;
use SourceBroker\T3api\Serializer\Construction\ObjectConstructorChain;
use SourceBroker\T3api\Serializer\ContextBuilder\DeserializationContextBuilder;
use SourceBroker\T3api\Serializer\ContextBuilder\SerializationContextBuilder;
use SourceBroker\T3api\Serializer\Metadata\MetadataCache;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface;
use SourceBroker\T3api\Serializer\Metadata\T3apiDriverFactory;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class SerializerService implements SingletonInterface
{
    private ?SerializerBuilder $serializerBuilder = null;

    private ?SerializerInterface $serializer = null;

    /**
     * @param iterable<SubscribingHandlerInterface> $handlers
     * @param iterable<EventSubscriberInterface> $subscribers
     * @param iterable<MetadataReaderInterface> $metadataReaders
     */
    public function __construct(
        protected readonly SerializationContextBuilder $serializationContextBuilder,
        protected readonly DeserializationContextBuilder $deserializationContextBuilder,
        protected readonly ObjectConstructorChain $objectConstructorChain,
        #[AutowireIterator(AsSerializerHandler::TAG_NAME)]
        protected readonly iterable $handlers,
        #[AutowireIterator(AsSerializerSubscriber::TAG_NAME)]
        protected readonly iterable $subscribers,
        #[AutowireIterator(MetadataReaderInterface::TAG_NAME)]
        protected readonly iterable $metadataReaders
    ) {}

    public static function getMetadataCache(): MetadataCache
    {
        return new MetadataCache(GeneralUtility::makeInstance(CacheManager::class)->getCache(MetadataCache::IDENTIFIER));
    }

    public static function clearCache(array $params): void
    {
        if (isset($params['cacheCmd']) && in_array($params['cacheCmd'], ['all', 'system'], true)) {
            // @todo Remove in 7.0, metadata of t3api < 6.0 (`jms-metadir` and `jms-serializer`), since 6.0 metadata is
            //       stored in a cache of TYPO3
            GeneralUtility::makeInstance(FilesystemService::class)
                ->flushDirectory(Environment::getVarPath() . '/cache/code/t3api', false, true);
        }
    }

    public static function isDebugMode(): bool
    {
        return Environment::getContext()->isDevelopment();
    }

    public function serialize(mixed $result, ?SerializationContext $serializationContext = null): string
    {
        return $this->getSerializer()->serialize(
            $result,
            'json',
            $serializationContext ?? $this->serializationContextBuilder->create()
        );
    }

    public function deserialize(string $data, string $type, ?DeserializationContext $deserializationContext = null): mixed
    {
        return $this->getSerializer()->deserialize(
            $data,
            $type,
            'json',
            $deserializationContext ?? $this->deserializationContextBuilder->create()
        );
    }

    /**
     * Built once, so metadata loaded from the cache is kept in memory for all (also nested) calls. Contexts are
     * created for every call.
     */
    protected function getSerializer(): SerializerInterface
    {
        return $this->serializer ??= $this->getSerializerBuilder()->build();
    }

    public function getSerializerBuilder(): SerializerBuilder
    {
        if ($this->serializerBuilder === null) {
            $this->serializerBuilder = SerializerBuilder::create()
                ->setDebug(self::isDebugMode())
                ->configureHandlers(function (HandlerRegistry $registry): void {
                    foreach ($this->handlers as $handler) {
                        $registry->registerSubscribingHandler($handler);
                    }
                })
                ->configureListeners(function (EventDispatcher $dispatcher): void {
                    foreach ($this->subscribers as $subscriber) {
                        $dispatcher->addSubscriber($subscriber);
                    }
                })
                ->addDefaultHandlers()
                ->setAccessorStrategy(GeneralUtility::makeInstance(AccessorStrategy::class))
                ->setPropertyNamingStrategy($this->getPropertyNamingStrategy())
                ->setMetadataDriverFactory($this->getDriverFactory())
                ->setMetadataCache(self::getMetadataCache())
                ->setObjectConstructor($this->objectConstructorChain)
                ->setExpressionEvaluator(self::getExpressionEvaluator());
        }

        return clone $this->serializerBuilder;
    }

    public function getMetadataFactory(): MetadataFactoryInterface
    {
        $metadataFactory = new MetadataFactory($this->getDriverFactory()->createDriver([]), null, self::isDebugMode());
        $metadataFactory->setCache(self::getMetadataCache());

        return $metadataFactory;
    }

    public static function getExpressionEvaluator(): ExpressionEvaluator
    {
        return new ExpressionEvaluator(ExpressionLanguageService::getT3apiExpressionLanguage());
    }

    /**
     * @return SerializedNameAnnotationStrategy
     */
    protected function getPropertyNamingStrategy(): PropertyNamingStrategyInterface
    {
        return GeneralUtility::makeInstance(
            SerializedNameAnnotationStrategy::class,
            GeneralUtility::makeInstance(IdenticalPropertyNamingStrategy::class)
        );
    }

    protected function getDriverFactory(): DriverFactoryInterface
    {
        return new T3apiDriverFactory(
            $this->metadataReaders,
            $this->getPropertyNamingStrategy(),
            self::getExpressionEvaluator()
        );
    }
}
