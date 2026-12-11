<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Settings;

/**
 * Cache tags flushed after a successful POST, PUT, PATCH or DELETE operation. Values set to `null` are inherited
 * from the resource.
 */
readonly class CacheInvalidation
{
    /**
     * @param string[]|null $tags
     * @param string[]|null $tagExpressions
     */
    public function __construct(
        public ?array $tags = null,
        public ?array $tagExpressions = null,
    ) {}
}
