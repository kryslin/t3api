<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Service;

use JMS\Serializer\Metadata\ClassMetadata;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\MetadataCache;
use SourceBroker\T3api\Service\SerializerService;
use SourceBroker\T3api\Tests\Functional\Dispatcher\AbstractDispatcherTestCase;
use T3apiTests\FunctionalTest\Domain\Model\Product;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;

/**
 * Cache of serializer metadata configured as in the documentation, with a backend which can not store PHP code.
 */
class SerializerMetadataDatabaseCacheTest extends AbstractDispatcherTestCase
{
    private const CACHE_TABLE = 'cache_t3api_serializer_metadata';

    protected array $configurationToUseInTestInstance = [
        'SYS' => [
            'caching' => [
                'cacheConfigurations' => [
                    't3api_serializer_metadata' => [
                        'frontend' => VariableFrontend::class,
                        'backend' => \TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend::class,
                        'groups' => ['system'],
                    ],
                ],
            ],
        ],
    ];

    #[Test]
    public function metadataIsStoredInDatabaseAndFlushedWithSystemCaches(): void
    {
        $serializerService = $this->get(SerializerService::class);
        $json = json_decode($serializerService->serialize(new Product()), true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('title', $json);
        self::assertInstanceOf(VariableFrontend::class, $this->get(CacheManager::class)->getCache(MetadataCache::IDENTIFIER));
        self::assertInstanceOf(ClassMetadata::class, SerializerService::getMetadataCache()->load(Product::class));
        self::assertSame(1, $this->countEntries('T3apiTests-FunctionalTest-Domain-Model-Product'));

        $this->get(CacheManager::class)->flushCachesInGroup('system');

        self::assertSame(0, $this->countEntries('T3apiTests-FunctionalTest-Domain-Model-Product'));
        self::assertNull(SerializerService::getMetadataCache()->load(Product::class));
    }

    private function countEntries(string $identifier): int
    {
        return $this->getConnectionPool()->getConnectionForTable(self::CACHE_TABLE)
            ->count('*', self::CACHE_TABLE, ['identifier' => $identifier]);
    }
}
