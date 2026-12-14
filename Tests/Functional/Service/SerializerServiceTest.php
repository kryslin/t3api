<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Service;

use JMS\Serializer\SerializationContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use SourceBroker\T3api\Serializer\Metadata\MetadataCache;
use SourceBroker\T3api\Service\SerializerService;
use SourceBroker\T3api\Tests\Functional\Dispatcher\AbstractDispatcherTestCase;
use T3apiTests\FunctionalTest\Domain\Model\Product;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Event\CacheFlushEvent;
use TYPO3\CMS\Core\Cache\Frontend\PhpFrontend;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Install\Service\ClearCacheService;

class SerializerServiceTest extends AbstractDispatcherTestCase
{
    private const PRODUCT_ENTRY = 'T3apiTests-FunctionalTest-Domain-Model-Product';

    protected array $coreExtensionsToLoad = ['install'];

    #[Test]
    public function metadataIsStoredInCacheOfTypo3(): void
    {
        $this->serializeProduct();

        $cache = $this->get(CacheManager::class)->getCache(MetadataCache::IDENTIFIER);
        self::assertInstanceOf(PhpFrontend::class, $cache);
        self::assertTrue($cache->has(self::PRODUCT_ENTRY));
        self::assertNotNull(SerializerService::getMetadataCache()->load(Product::class));
        // Loaded twice in one request - PhpFrontend::requireOnce() would return true the second time
        self::assertNotNull(SerializerService::getMetadataCache()->load(Product::class));
        self::assertDirectoryDoesNotExist(Environment::getVarPath() . '/cache/code/t3api');
    }

    #[Test]
    #[DataProvider('cacheFlushProvider')]
    public function metadataIsFlushedWithSystemCaches(\Closure $flush): void
    {
        $this->serializeProduct();
        $cache = $this->get(CacheManager::class)->getCache(MetadataCache::IDENTIFIER);
        self::assertTrue($cache->has(self::PRODUCT_ENTRY));

        $flush($this);

        self::assertFalse($cache->has(self::PRODUCT_ENTRY));
    }

    public static function cacheFlushProvider(): array
    {
        return [
            'backend "Flush all caches" (all caches)' => [
                static fn(self $test) => $test->get(CacheManager::class)->flushCaches(),
            ],
            'backend "Flush system caches" (group system)' => [
                static fn(self $test) => $test->get(CacheManager::class)->flushCachesInGroup('system'),
            ],
            'CLI typo3 cache:flush (CacheFlushEvent)' => [
                static fn(self $test) => $test->get(EventDispatcherInterface::class)->dispatch(new CacheFlushEvent(['system'])),
            ],
            'Install Tool "Flush TYPO3 and PHP Cache"' => [
                static fn(self $test) => $test->get(ClearCacheService::class)->clearAll(),
            ],
        ];
    }

    #[Test]
    public function metadataOfPreviousVersionsIsRemovedWithCaches(): void
    {
        $directory = Environment::getVarPath() . '/cache/code/t3api';
        GeneralUtility::mkdir_deep($directory . '/jms-metadir');
        GeneralUtility::mkdir_deep($directory . '/jms-serializer/metadata-2');
        file_put_contents($directory . '/jms-metadir/Vendor.Foo.yml', 'Vendor\\Foo: {}');
        file_put_contents($directory . '/jms-serializer/metadata-2/Vendor-Foo.cache.php', '<?php return null;');

        SerializerService::clearCache(['cacheCmd' => 'all']);

        self::assertDirectoryDoesNotExist($directory);
    }

    #[Test]
    public function serializerIsBuiltOnce(): void
    {
        $serializerService = $this->get(SerializerService::class);
        $serializer = new \ReflectionMethod($serializerService, 'getSerializer');

        $this->serializeProduct();
        $first = $serializer->invoke($serializerService);
        $this->serializeProduct();

        self::assertSame($first, $serializer->invoke($serializerService));
    }

    #[Test]
    public function givenContextIsUsed(): void
    {
        $json = json_decode(
            $this->get(SerializerService::class)->serialize(new Product(), SerializationContext::create()->setGroups(['not_existing'])),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertArrayNotHasKey('title', $json);
    }

    private function serializeProduct(): void
    {
        $serializerService = $this->get(SerializerService::class);
        $product = $serializerService->deserialize('{"tags":[]}', Product::class);

        self::assertInstanceOf(Product::class, $product);
        $json = json_decode($serializerService->serialize($product), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(['title' => '', 'tags' => []], array_intersect_key($json, ['title' => 0, 'tags' => 0]));
    }
}
