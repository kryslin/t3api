<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Operation;

use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use Symfony\Component\HttpFoundation\Request;

readonly class Delete extends Operation
{
    public function __construct(
        ?string $path = null,
        ?string $name = null,
        string $security = '',
        array $defaults = [],
        array $requirements = [],
        ?CacheInvalidation $cacheInvalidation = null,
        ?Persistence $persistence = null,
    ) {
        parent::__construct(
            path: $path,
            name: $name,
            security: $security,
            defaults: $defaults,
            requirements: $requirements,
            cacheInvalidation: $cacheInvalidation,
            persistence: $persistence,
        );
    }

    public function getMethod(): string
    {
        return Request::METHOD_DELETE;
    }

    public function isCollection(): bool
    {
        return false;
    }
}
