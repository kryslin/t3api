<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use Metadata\Cache\CacheInterface;
use Metadata\ClassMetadata;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Cache\Frontend\PhpFrontend;

/**
 * Stores serializer metadata in a cache of TYPO3 (`t3api_serializer_metadata`, group `system`), so it is flushed
 * by every way of flushing system caches: backend, `typo3 cache:flush` and Install Tool. With `PhpFrontend` (default)
 * metadata is stored as PHP code and loaded with opcode cache, other frontends store the metadata object.
 *
 * @internal
 */
final readonly class MetadataCache implements CacheInterface
{
    public const IDENTIFIER = 't3api_serializer_metadata';

    public function __construct(private FrontendInterface $cache) {}

    public function load(string $class): ?ClassMetadata
    {
        $entryIdentifier = $this->getEntryIdentifier($class);
        $metadata = $this->cache instanceof PhpFrontend
            ? $this->cache->require($entryIdentifier)
            : $this->cache->get($entryIdentifier);

        return $metadata instanceof ClassMetadata ? $metadata : null;
    }

    public function put(ClassMetadata $metadata): void
    {
        $this->cache->set(
            $this->getEntryIdentifier($metadata->name),
            $this->cache instanceof PhpFrontend
                ? 'return unserialize(' . var_export(serialize($metadata), true) . ');'
                : $metadata
        );
    }

    public function evict(string $class): void
    {
        $this->cache->remove($this->getEntryIdentifier($class));
    }

    /**
     * Class names never contain `-`, so the identifier is unique
     */
    private function getEntryIdentifier(string $class): string
    {
        return str_replace('\\', '-', $class);
    }
}
