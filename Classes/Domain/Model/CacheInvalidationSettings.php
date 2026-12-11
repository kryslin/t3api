<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;

class CacheInvalidationSettings
{
    /**
     * @var string[]
     */
    protected array $tags = [];

    /**
     * @var string[]
     */
    protected array $tagExpressions = [];

    public static function create(?CacheInvalidation $settings = null, ?self $base = null): self
    {
        $cacheInvalidationSettings = $base !== null ? clone $base : new self();
        $cacheInvalidationSettings->tags = $settings?->tags ?? $cacheInvalidationSettings->tags;
        $cacheInvalidationSettings->tagExpressions = $settings?->tagExpressions
            ?? $cacheInvalidationSettings->tagExpressions;

        return $cacheInvalidationSettings;
    }

    /**
     * Literal tags flushed after a non-GET operation executes successfully, regardless of whether
     * the operation itself has a cacheable response. Plain strings only - for a tag whose value
     * depends on the matched route parameters (or anything else dynamic), use `tagExpressions`
     * instead.
     *
     * @return string[]
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * Symfony expressions whose non-empty string results are each flushed as an extra tag
     * alongside `tags`, after a non-GET operation executes successfully - lets a write flush
     * anything visible to the expression, e.g. the matched route parameters (via `route`, see
     * :ref:`response-cache-conditions`) or exactly the current user's entries (via a
     * project-provided `user` variable). Evaluated with the same resolver and variable set as
     * `readCondition`/`identifierExpressions`. An empty string result is a valid "no tag from this
     * expression" result, the idiom for conditional tagging.
     *
     * @return string[]
     */
    public function getTagExpressions(): array
    {
        return $this->tagExpressions;
    }
}
