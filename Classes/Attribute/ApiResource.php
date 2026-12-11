<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute;

use SourceBroker\T3api\Attribute\Operation\Operation;
use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;
use SourceBroker\T3api\Attribute\Settings\Pagination;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use SourceBroker\T3api\Attribute\Settings\Upload;

/**
 * Settings of the resource are inherited by its operations.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class ApiResource
{
    /**
     * @param Operation[] $operations
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public readonly array $operations = [],
        public readonly ?Pagination $pagination = null,
        public readonly ?ResponseCache $cache = null,
        public readonly ?CacheInvalidation $cacheInvalidation = null,
        public readonly ?Persistence $persistence = null,
        public readonly ?Upload $upload = null,
    ) {
        foreach ($operations as $index => $operation) {
            if (!$operation instanceof Operation) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Operation `%s` has to be an instance of `%s`, `%s` given.',
                        $index,
                        Operation::class,
                        get_debug_type($operation)
                    ),
                    1797017861206
                );
            }
        }
    }
}
