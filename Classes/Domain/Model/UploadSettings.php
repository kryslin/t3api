<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Settings\Upload;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class UploadSettings
{
    protected string $folder = '1:/user_upload/';

    /**
     * @var string[]
     */
    protected array $allowedFileExtensions = [];

    protected string $conflictMode = 'rename';

    protected string $filenameHashAlgorithm = 'md5';

    protected string $contentHashAlgorithm = 'md5';

    protected string $filenameMask = '[filename][extensionWithDot]';

    public static function create(?Upload $settings = null, ?self $base = null): self
    {
        $uploadSettings = $base !== null ? clone $base : new self();
        $uploadSettings->folder = $settings?->folder ?? $uploadSettings->folder;
        // Lowercase, as the extension of the uploaded file is compared in lowercase
        $uploadSettings->allowedFileExtensions = array_map(
            static fn(mixed $extension): string => strtolower((string)$extension),
            $settings?->allowedFileExtensions
                ?? $base?->allowedFileExtensions
                ?? GeneralUtility::trimExplode(',', $GLOBALS['TYPO3_CONF_VARS']['GFX']['imagefile_ext'])
        );
        $uploadSettings->conflictMode = $settings?->conflictMode ?? $uploadSettings->conflictMode;
        $uploadSettings->filenameHashAlgorithm = $settings?->filenameHashAlgorithm
            ?? $uploadSettings->filenameHashAlgorithm;
        $uploadSettings->contentHashAlgorithm = $settings?->contentHashAlgorithm
            ?? $uploadSettings->contentHashAlgorithm;
        $uploadSettings->filenameMask = $settings?->filenameMask ?? $uploadSettings->filenameMask;

        return $uploadSettings;
    }

    public function getFolder(): string
    {
        return $this->folder;
    }

    /**
     * @return string[]
     */
    public function getAllowedFileExtensions(): array
    {
        return $this->allowedFileExtensions;
    }

    public function getConflictMode(): string
    {
        return $this->conflictMode;
    }

    public function getFilenameHashAlgorithm(): string
    {
        return $this->filenameHashAlgorithm;
    }

    public function getContentHashAlgorithm(): string
    {
        return $this->contentHashAlgorithm;
    }

    public function getFilenameMask(): string
    {
        return $this->filenameMask;
    }
}
