<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Factory;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Attribute\ApiResource as ApiResourceAttribute;
use SourceBroker\T3api\Domain\Model\ApiResource;
use SourceBroker\T3api\Domain\Model\ResponseCacheSettings;
use SourceBroker\T3api\Factory\ApiResourceFactory;
use SourceBroker\T3api\Service\ApiConfigurationReader;
use SourceBroker\T3api\Service\ApiYamlConfigurationReader;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\AttributeBook;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\CacheableBook;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\OperationCacheableBook;
use SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model\PlainBook;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class ApiResourceFactoryTest extends UnitTestCase
{
    #[Test]
    public function apiResourceBuiltFromCacheableEntityHasEnabledCacheSettingsWithAttributeLifetime(): void
    {
        $responseCacheSettings = $this->buildApiResourceFor(CacheableBook::class)->getResponseCacheSettings();

        self::assertTrue($responseCacheSettings->isEnabled());
        self::assertSame(3600, $responseCacheSettings->getLifetime());
    }

    #[Test]
    public function apiResourceBuiltFromPlainEntityHasDisabledCacheSettings(): void
    {
        self::assertFalse($this->buildApiResourceFor(PlainBook::class)->getResponseCacheSettings()->isEnabled());
    }

    #[Test]
    public function createApiResourceFromFqcnReturnsNullWithoutApiResourceAttribute(): void
    {
        self::assertNull(
            (new ApiResourceFactory(new ApiYamlConfigurationReader([])))->createApiResourceFromFqcn(PlainBook::class)
        );
    }

    /**
     * `CacheableBook` declares an `ApiResource` attribute but no operations, so building its `ApiResource` never
     * reaches `AbstractOperation`'s `RouteService::getFullApiBasePath()` call (unavailable without a bootstrapped
     * TYPO3 site).
     */
    #[Test]
    public function createApiResourceFromFqcnBuildsApiResourceFromAttributes(): void
    {
        $apiResource = (new ApiResourceFactory(new ApiYamlConfigurationReader([])))
            ->createApiResourceFromFqcn(AttributeBook::class);

        self::assertTrue($apiResource->getResponseCacheSettings()->isEnabled());
        self::assertSame(3600, $apiResource->getResponseCacheSettings()->getLifetime());
    }

    #[Test]
    public function createApiResourceFromFqcnBuildsApiResourceFromYaml(): void
    {
        $apiResource = (new ApiResourceFactory(
            new ApiYamlConfigurationReader([__DIR__ . '/../Fixtures/Yaml/books.yaml'])
        ))->createApiResourceFromFqcn(PlainBook::class);

        self::assertTrue($apiResource->getResponseCacheSettings()->isEnabled());
        self::assertSame(120, $apiResource->getResponseCacheSettings()->getLifetime());
    }

    #[Test]
    public function createApiResourceFromFqcnThrowsExceptionForApiResourceInClassAndInYaml(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionCode(1796851665250);

        (new ApiResourceFactory(
            new ApiYamlConfigurationReader([__DIR__ . '/../Fixtures/Yaml/books.yaml'])
        ))->createApiResourceFromFqcn(CacheableBook::class);
    }

    #[Test]
    public function paginationOfApiResourceInheritsDefaultsFromExtensionConfiguration(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination'] = ['itemsPerPage' => 7, 'maximumItemsPerPage' => 50];

        $pagination = (new ApiResourceFactory(new ApiYamlConfigurationReader([])))
            ->createApiResourceFromFqcn(AttributeBook::class)
            ->getPagination();

        self::assertSame(7, $pagination->getNumberOfItemsPerPage());
        self::assertSame(50, $pagination->getMaximumItemsPerPage());
        self::assertSame('page', $pagination->getPageParameterName());
    }

    #[Test]
    public function unknownKeyOfPaginationInExtensionConfigurationThrowsException(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination'] = ['pagination_items_per_page' => 7];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1797017861301);
        $this->expectExceptionMessage("['EXTCONF']['t3api']['pagination']");

        (new ApiResourceFactory(new ApiYamlConfigurationReader([])))->createApiResourceFromFqcn(AttributeBook::class);
    }

    /**
     * `OperationCacheableBook` declares no resource-level `cache` (base stays disabled) but enables caching on its
     * single item operation - the resource-level settings on the factory-built `ApiResource` must stay disabled,
     * while the same cascade `AbstractOperation::__construct()` performs for that operation's `cache` against the
     * resource-level base must resolve to enabled.
     *
     * Exercised as a direct `ResponseCacheSettings::create()` cascade instead of through a real `ItemOperation`
     * instance: constructing one reaches `RouteService::getFullApiBasePath()`, which needs a resolvable TYPO3 site
     * unavailable in a unit test.
     */
    #[Test]
    public function operationCanEnableCachingWhenResourceDeclaresNoCache(): void
    {
        $apiResourceAttribute = $this->getApiResourceAttribute(OperationCacheableBook::class);
        $apiResource = new ApiResource(
            OperationCacheableBook::class,
            new ApiResourceAttribute(cache: $apiResourceAttribute->cache)
        );

        self::assertFalse($apiResource->getResponseCacheSettings()->isEnabled());

        $operationResponseCacheSettings = ResponseCacheSettings::create(
            $apiResourceAttribute->operations[0]->cache,
            $apiResource->getResponseCacheSettings()
        );

        self::assertTrue($operationResponseCacheSettings->isEnabled());
        self::assertSame(60, $operationResponseCacheSettings->getLifetime());
    }

    /**
     * Builds a real `ApiResource` for the given FQCN with the resource-level `cache` of its attribute only, without
     * operations (see `operationCanEnableCachingWhenResourceDeclaresNoCache()`).
     */
    private function buildApiResourceFor(string $fqcn): ApiResource
    {
        return new ApiResource($fqcn, new ApiResourceAttribute(cache: $this->getApiResourceAttribute($fqcn)?->cache));
    }

    private function getApiResourceAttribute(string $fqcn): ?ApiResourceAttribute
    {
        return (new ApiConfigurationReader())->getClassConfiguration(
            new \ReflectionClass($fqcn),
            ApiResourceAttribute::class
        );
    }
}
