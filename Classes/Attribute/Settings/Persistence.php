<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Settings;

/**
 * Storage pages of the resource. Values set to `null` are inherited from the resource.
 */
readonly class Persistence
{
    /**
     * @param int|string|null $storagePid Page uid or comma separated list of page uids
     */
    public function __construct(
        public int|string|null $storagePid = null,
        public ?int $recursive = null,
    ) {}
}
