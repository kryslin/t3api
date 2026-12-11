<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Settings;

/**
 * Response cache of GET operations. Declaring it enables the cache unless `enabled` is `false`. Values set to `null`
 * are inherited from the resource.
 */
readonly class ResponseCache
{
    /**
     * @param string[]|null $identifierExpressions
     * @param string[]|null $tags
     * @param string[]|null $tagExpressions
     * @param string[]|null $memberTagExpressions
     */
    public function __construct(
        public ?bool $enabled = null,
        public ?int $lifetime = null,
        public ?string $readCondition = null,
        public ?string $writeCondition = null,
        public ?array $identifierExpressions = null,
        public ?array $tags = null,
        public ?array $tagExpressions = null,
        public ?array $memberTagExpressions = null,
    ) {}
}
