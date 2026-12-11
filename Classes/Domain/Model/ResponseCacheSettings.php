<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Settings\ResponseCache;

class ResponseCacheSettings
{
    public const DEFAULT_LIFETIME_IN_SECONDS = 86400;

    protected bool $enabled = false;

    protected int $lifetime = self::DEFAULT_LIFETIME_IN_SECONDS;

    protected string $readCondition = '';

    protected string $writeCondition = '';

    /**
     * @var string[]
     */
    protected array $identifierExpressions = [];

    /**
     * @var string[]
     */
    protected array $tags = [];

    /**
     * @var string[]
     */
    protected array $tagExpressions = [];

    /**
     * @var string[]
     */
    protected array $memberTagExpressions = [];

    /**
     * Declared settings enable the cache unless `enabled` is `false`, so a resource (or operation) turns caching on
     * simply by declaring it. Without declared settings the base (resource, or the disabled default) decides.
     */
    public static function create(?ResponseCache $settings = null, ?self $base = null): self
    {
        $responseCacheSettings = $base !== null ? clone $base : new self();
        if ($settings === null) {
            return $responseCacheSettings;
        }

        $responseCacheSettings->enabled = $settings->enabled ?? true;
        $responseCacheSettings->lifetime = $settings->lifetime ?? $responseCacheSettings->lifetime;
        $responseCacheSettings->readCondition = $settings->readCondition ?? $responseCacheSettings->readCondition;
        $responseCacheSettings->writeCondition = $settings->writeCondition ?? $responseCacheSettings->writeCondition;
        $responseCacheSettings->identifierExpressions = $settings->identifierExpressions
            ?? $responseCacheSettings->identifierExpressions;
        $responseCacheSettings->tags = $settings->tags ?? $responseCacheSettings->tags;
        $responseCacheSettings->tagExpressions = $settings->tagExpressions ?? $responseCacheSettings->tagExpressions;
        $responseCacheSettings->memberTagExpressions = $settings->memberTagExpressions
            ?? $responseCacheSettings->memberTagExpressions;

        return $responseCacheSettings;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getLifetime(): int
    {
        return $this->lifetime;
    }

    public function getReadCondition(): string
    {
        return $this->readCondition;
    }

    public function getWriteCondition(): string
    {
        return $this->writeCondition;
    }

    /**
     * Symfony expressions whose string results are each appended to the cache entry identifier -
     * lets the cache vary by something outside path/query, e.g. a request header (via `request`)
     * or a TYPO3 Context aspect (via `context.getPropertyFromAspect(...)`). An empty array (the
     * default) leaves the identifier unaffected.
     *
     * @return string[]
     */
    public function getIdentifierExpressions(): array
    {
        return $this->identifierExpressions;
    }

    /**
     * Extra literal tags added to a stored entry, on top of the automatic content tags and the
     * resource table seed. Plain strings only - for a tag whose value depends on the matched route
     * parameters (or anything else dynamic), use `tagExpressions` instead.
     *
     * @return string[]
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * Symfony expressions whose non-empty string results are each added as an extra tag to a
     * stored entry, on top of `tags` and the automatic content tags - lets a stored entry be
     * tagged by anything visible to the expression, e.g. the matched route parameters (via
     * `route`, see :ref:`response-cache-conditions`) or the current user (via a project-provided
     * `user` variable). Evaluated with the same resolver and variable set as
     * `readCondition`/`identifierExpressions`. An empty string result is a valid "no tag from this
     * expression" result, the idiom for conditional tagging.
     *
     * @return string[]
     */
    public function getTagExpressions(): array
    {
        return $this->tagExpressions;
    }

    /**
     * Symfony expressions evaluated once per top-level result entity instead of once per response
     * - an item GET evaluates each expression once, against the single result entity; a collection
     * GET evaluates each expression once per collection member, the resulting tags unioned and
     * deduplicated across all members; an empty collection produces zero evaluations. Each
     * evaluation sees the same variable set as `tagExpressions` (see
     * :ref:`response-cache-tag-expressions`) plus `object`, bound to that one entity - the one
     * variable `tagExpressions` itself never has access to, since it is evaluated once for the
     * whole response, before any entity is known to exist. Non-empty string results are added as
     * extra tags to a stored entry, on top of `tags` and `tagExpressions`; an empty string result
     * is the same "no tag from this expression" idiom used elsewhere.
     *
     * @return string[]
     */
    public function getMemberTagExpressions(): array
    {
        return $this->memberTagExpressions;
    }
}
