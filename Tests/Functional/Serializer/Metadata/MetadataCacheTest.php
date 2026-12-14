<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Serializer\Metadata;

use JMS\Serializer\Metadata\ClassMetadata;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\MetadataCache;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Person;
use TYPO3\CMS\Core\Cache\Backend\TransientMemoryBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Cache with a frontend other than PhpFrontend, PhpFrontend is covered by SerializerServiceTest. The cache is created
 * by CacheManager, as constructors of cache backends differ between TYPO3 13 and 14.
 */
class MetadataCacheTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['typo3conf/ext/t3api'];

    protected array $configurationToUseInTestInstance = [
        'SYS' => [
            'caching' => [
                'cacheConfigurations' => [
                    MetadataCache::IDENTIFIER => [
                        'frontend' => VariableFrontend::class,
                        'backend' => TransientMemoryBackend::class,
                        'groups' => ['system'],
                    ],
                ],
            ],
        ],
    ];

    private VariableFrontend $frontend;

    private MetadataCache $metadataCache;

    protected function setUp(): void
    {
        parent::setUp();

        $frontend = $this->get(CacheManager::class)->getCache(MetadataCache::IDENTIFIER);
        self::assertInstanceOf(VariableFrontend::class, $frontend);
        $this->frontend = $frontend;
        $this->metadataCache = new MetadataCache($this->frontend);
    }

    #[Test]
    public function storedMetadataIsLoaded(): void
    {
        $this->metadataCache->put(new ClassMetadata(Person::class));

        $metadata = $this->metadataCache->load(Person::class);

        self::assertInstanceOf(ClassMetadata::class, $metadata);
        self::assertSame(Person::class, $metadata->name);
        self::assertTrue($this->frontend->has('SourceBroker-T3api-Tests-Unit-Fixtures-Domain-Model-Person'));
    }

    #[Test]
    public function missingMetadataIsNull(): void
    {
        self::assertNull($this->metadataCache->load(Person::class));
    }

    #[Test]
    public function evictedMetadataIsNull(): void
    {
        $this->metadataCache->put(new ClassMetadata(Person::class));
        $this->metadataCache->evict(Person::class);

        self::assertNull($this->metadataCache->load(Person::class));
    }

    #[Test]
    public function entryOfOtherTypeIsNull(): void
    {
        $this->frontend->set('SourceBroker-T3api-Tests-Unit-Fixtures-Domain-Model-Person', 'not metadata');

        self::assertNull($this->metadataCache->load(Person::class));
    }
}
