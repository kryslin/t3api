<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Declares no resource-level `cache` (base stays disabled) but enables caching on a single
 * operation only, via `cache` without an explicit `enabled` argument - exercises the
 * "per-operation-only enabling" case in `ApiResourceFactoryTest`.
 */
#[ApiResource(operations: [new Get(cache: new ResponseCache(lifetime: 60))])]
class OperationCacheableBook extends AbstractEntity
{
    protected string $title = '';
}
