<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Attribute\Settings;

/**
 * File upload of POST operations of `File` resources. Values set to `null` are inherited from the resource.
 */
readonly class Upload
{
    /**
     * @param string[]|null $allowedFileExtensions
     */
    public function __construct(
        public ?string $folder = null,
        public ?array $allowedFileExtensions = null,
        public ?string $conflictMode = null,
        public ?string $filenameHashAlgorithm = null,
        public ?string $contentHashAlgorithm = null,
        public ?string $filenameMask = null,
    ) {}
}
