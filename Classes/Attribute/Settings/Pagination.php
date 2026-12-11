<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Settings;

/**
 * Pagination of collection operations. Values set to `null` are inherited from the resource or from the defaults in
 * `$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination']`.
 */
readonly class Pagination
{
    public function __construct(
        public ?bool $enabled = null,
        public ?bool $clientEnabled = null,
        public ?int $itemsPerPage = null,
        public ?int $maximumItemsPerPage = null,
        public ?bool $clientItemsPerPage = null,
        public ?string $enabledParameterName = null,
        public ?string $itemsPerPageParameterName = null,
        public ?string $pageParameterName = null,
    ) {}
}
