<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Configuration;

class Configuration
{
    public const DEFAULT_FILE_TOKEN_LIFETIME = 86400;

    public const MAXIMUM_FILE_TOKEN_LIFETIME = 315360000;

    public static function getCollectionResponseClass(): string
    {
        return $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['collectionResponseClass'];
    }

    public static function getCors(): array
    {
        return $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['cors'];
    }

    /**
     * Lifetime of file tokens in seconds (`fileToken.lifetime`) - an invalid value (not a positive number) falls back
     * to the default, a value above 10 years is limited to 10 years.
     */
    public static function getFileTokenLifetime(): int
    {
        $lifetime = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['fileToken']['lifetime'] ?? null;
        if (!is_numeric($lifetime) || (int)$lifetime <= 0) {
            return self::DEFAULT_FILE_TOKEN_LIFETIME;
        }

        return min((int)$lifetime, self::MAXIMUM_FILE_TOKEN_LIFETIME);
    }
}
