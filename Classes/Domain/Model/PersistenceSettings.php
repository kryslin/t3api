<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Settings\Persistence;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class PersistenceSettings
{
    /**
     * @var int[]
     */
    protected array $storagePids = [];

    protected int $recursionLevel = 0;

    public static function create(?Persistence $settings = null, ?self $base = null): self
    {
        $persistenceSettings = $base !== null ? clone $base : new self();
        if (!empty($settings?->storagePid)) {
            $persistenceSettings->storagePids = GeneralUtility::intExplode(',', (string)$settings->storagePid);
        }
        $persistenceSettings->recursionLevel = $settings?->recursive ?? $persistenceSettings->recursionLevel;

        return $persistenceSettings;
    }

    /**
     * @return int[]
     */
    public function getStoragePids(): array
    {
        return $this->storagePids;
    }

    public function getRecursionLevel(): int
    {
        return $this->recursionLevel;
    }

    public function getMainStoragePid(): int
    {
        if (empty($this->storagePids)) {
            return 0;
        }

        return $this->storagePids[0];
    }
}
