<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Operation;

use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;
use SourceBroker\T3api\Attribute\Settings\Pagination;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use SourceBroker\T3api\Attribute\Settings\Upload;

/**
 * Operation of `ApiResource`. Constructors of the subclasses accept only arguments which apply to their HTTP method.
 * Settings set to `null` are inherited from the resource.
 */
abstract readonly class Operation
{
    public function __construct(
        public ?string $path = null,
        public ?string $name = null,
        public string $security = '',
        public string $securityPostDenormalize = '',
        public ?array $normalizationContext = null,
        public ?array $denormalizationContext = null,
        public array $defaults = [],
        public array $requirements = [],
        public ?Pagination $pagination = null,
        public ?ResponseCache $cache = null,
        public ?CacheInvalidation $cacheInvalidation = null,
        public ?Persistence $persistence = null,
        public ?Upload $upload = null,
    ) {}

    abstract public function getMethod(): string;

    abstract public function isCollection(): bool;

    public function getName(): string
    {
        return $this->name ?? strtolower($this->getMethod());
    }
}
