<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use JMS\Serializer\Metadata\ClassMetadata;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\MetadataCache;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\Person;
use TYPO3\CMS\Core\Cache\Backend\TransientMemoryBackend;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Cache with a frontend other than PhpFrontend, PhpFrontend is covered by SerializerServiceTest (functional).
 */
class MetadataCacheTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    private VariableFrontend $frontend;

    private MetadataCache $metadataCache;

    protected function setUp(): void
    {
        parent::setUp();

        $this->frontend = new VariableFrontend(MetadataCache::IDENTIFIER, new TransientMemoryBackend());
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
