<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Domain\Model;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;
use SourceBroker\T3api\Domain\Model\CacheInvalidationSettings;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class CacheInvalidationSettingsTest extends UnitTestCase
{
    #[Test]
    public function createWithoutSettingsOrBaseHasNoTags(): void
    {
        self::assertSame([], CacheInvalidationSettings::create()->getTags());
        self::assertSame([], CacheInvalidationSettings::create()->getTagExpressions());
    }

    #[Test]
    public function createAppliesGivenTags(): void
    {
        $settings = CacheInvalidationSettings::create(new CacheInvalidation(
            tags: ['tx_myext_domain_model_recipe'],
        ));

        self::assertSame(['tx_myext_domain_model_recipe'], $settings->getTags());
    }

    #[Test]
    public function createAppliesGivenTagExpressions(): void
    {
        $settings = CacheInvalidationSettings::create(new CacheInvalidation(
            tagExpressions: ["'fe_user_' ~ user.getUid()"],
        ));

        self::assertSame(["'fe_user_' ~ user.getUid()"], $settings->getTagExpressions());
    }

    /**
     * Mirrors an operation declaring its own `cacheInvalidation` with
     * `tags` - the given tags override the resource-level value wholesale (no per-entry merging).
     */
    #[Test]
    public function createOverridesBaseTagsWhenSettingsAreGiven(): void
    {
        $base = CacheInvalidationSettings::create(new CacheInvalidation(tags: ['resource_tag']));

        $overridden = CacheInvalidationSettings::create(new CacheInvalidation(tags: ['operation_tag']), $base);

        self::assertSame(['operation_tag'], $overridden->getTags());
    }

    /**
     * Mirrors an operation declaring only its own `tagExpressions` - the given key overrides the
     * resource-level value wholesale, while the untouched `tags` key still cascades down from the
     * resource, same as every other cacheInvalidation setting key.
     */
    #[Test]
    public function createOverridesTagExpressionsWhileInheritingTagsFromBase(): void
    {
        $base = CacheInvalidationSettings::create(new CacheInvalidation(
            tags: ['resource_tag'],
            tagExpressions: ["'resource_' ~ user.getUid()"],
        ));

        $overridden = CacheInvalidationSettings::create(
            new CacheInvalidation(tagExpressions: ["'operation_' ~ user.getUid()"]),
            $base
        );

        self::assertSame(['resource_tag'], $overridden->getTags());
        self::assertSame(["'operation_' ~ user.getUid()"], $overridden->getTagExpressions());
    }

    /**
     * Mirrors an operation declaring no `cacheInvalidation` block of its own - the resource-level
     * tags cascade down unchanged.
     */
    #[Test]
    public function createInheritsBaseTagsWhenSettingsAreAbsent(): void
    {
        $base = CacheInvalidationSettings::create(new CacheInvalidation(tags: ['resource_tag']));

        $inherited = CacheInvalidationSettings::create(null, $base);

        self::assertSame(['resource_tag'], $inherited->getTags());
    }

    #[Test]
    public function createInheritsBaseTagExpressionsWhenSettingsAreAbsent(): void
    {
        $base = CacheInvalidationSettings::create(new CacheInvalidation(tagExpressions: ["'fe_user_' ~ user.getUid()"]));

        $inherited = CacheInvalidationSettings::create(null, $base);

        self::assertSame(["'fe_user_' ~ user.getUid()"], $inherited->getTagExpressions());
    }
}
