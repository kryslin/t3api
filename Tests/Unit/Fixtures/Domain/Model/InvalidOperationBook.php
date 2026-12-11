<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Response cache applies only to GET operations, so `Post` has no `cache` argument.
 */
#[ApiResource(operations: [new Post(path: '/books', cache: new ResponseCache())])]
class InvalidOperationBook extends AbstractEntity {}
