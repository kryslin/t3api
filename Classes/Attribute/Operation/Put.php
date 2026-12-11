<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Operation;

use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use Symfony\Component\HttpFoundation\Request;

readonly class Put extends Operation
{
    public function __construct(
        ?string $path = null,
        ?string $name = null,
        string $security = '',
        string $securityPostDenormalize = '',
        ?array $normalizationContext = null,
        ?array $denormalizationContext = null,
        array $defaults = [],
        array $requirements = [],
        ?CacheInvalidation $cacheInvalidation = null,
        ?Persistence $persistence = null,
    ) {
        parent::__construct(
            path: $path,
            name: $name,
            security: $security,
            securityPostDenormalize: $securityPostDenormalize,
            normalizationContext: $normalizationContext,
            denormalizationContext: $denormalizationContext,
            defaults: $defaults,
            requirements: $requirements,
            cacheInvalidation: $cacheInvalidation,
            persistence: $persistence,
        );
    }

    public function getMethod(): string
    {
        return Request::METHOD_PUT;
    }

    public function isCollection(): bool
    {
        return false;
    }
}
