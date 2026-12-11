<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Operation;

use SourceBroker\T3api\Attribute\Settings\Pagination;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use Symfony\Component\HttpFoundation\Request;

readonly class GetCollection extends Operation
{
    public function __construct(
        ?string $path = null,
        ?string $name = null,
        string $security = '',
        ?array $normalizationContext = null,
        array $defaults = [],
        array $requirements = [],
        ?Pagination $pagination = null,
        ?ResponseCache $cache = null,
        ?Persistence $persistence = null,
    ) {
        parent::__construct(
            path: $path,
            name: $name,
            security: $security,
            normalizationContext: $normalizationContext,
            defaults: $defaults,
            requirements: $requirements,
            pagination: $pagination,
            cache: $cache,
            persistence: $persistence,
        );
    }

    public function getMethod(): string
    {
        return Request::METHOD_GET;
    }

    public function isCollection(): bool
    {
        return true;
    }
}
