<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Factory;

use SourceBroker\T3api\Attribute\ApiFilter as ApiFilterAttribute;
use SourceBroker\T3api\Attribute\ApiResource as ApiResourceAttribute;
use SourceBroker\T3api\Attribute\Settings\Pagination as PaginationSettings;
use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Domain\Model\ApiResource;
use SourceBroker\T3api\Domain\Model\Pagination;
use SourceBroker\T3api\Service\ApiConfigurationReader;
use SourceBroker\T3api\Service\ApiYamlConfigurationReader;
use SourceBroker\T3api\Service\ConfigurationMapper;

class ApiResourceFactory
{
    public function __construct(
        protected readonly ApiYamlConfigurationReader $apiYamlConfigurationReader = new ApiYamlConfigurationReader(),
        protected readonly ApiConfigurationReader $apiConfigurationReader = new ApiConfigurationReader(),
        protected readonly ConfigurationMapper $configurationMapper = new ConfigurationMapper()
    ) {}

    public function createApiResourceFromFqcn(string $fqcn): ?ApiResource
    {
        $apiResourceAttribute = $this->getApiResourceAttribute($fqcn);

        if ($apiResourceAttribute === null) {
            return null;
        }

        $apiResource = new ApiResource($fqcn, $apiResourceAttribute, $this->getDefaultPagination());

        $this->addFiltersToApiResource($apiResource);

        return $apiResource;
    }

    /**
     * @throws \InvalidArgumentException
     */
    protected function getDefaultPagination(): Pagination
    {
        return Pagination::create($this->configurationMapper->map(
            PaginationSettings::class,
            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination'] ?? [],
            '`$GLOBALS[\'TYPO3_CONF_VARS\'][\'EXTCONF\'][\'t3api\'][\'pagination\']`'
        ));
    }

    /**
     * @throws \LogicException
     */
    protected function getApiResourceAttribute(string $fqcn): ?ApiResourceAttribute
    {
        $apiResourceAttribute = $this->apiConfigurationReader->getClassConfiguration(
            new \ReflectionClass($fqcn),
            ApiResourceAttribute::class
        );
        $yamlApiResource = $this->apiYamlConfigurationReader->getApiResource($fqcn);

        if ($apiResourceAttribute !== null && $yamlApiResource !== null) {
            throw new \LogicException(
                sprintf(
                    'Class `%s` declares `%s` in the class and in YAML configuration. Use only one of them.',
                    $fqcn,
                    ApiResourceAttribute::class
                ),
                1796851665250
            );
        }

        return $apiResourceAttribute ?? $yamlApiResource;
    }

    protected function addFiltersToApiResource(ApiResource $apiResource): void
    {
        $apiFilterAttributes = array_merge(
            $this->apiConfigurationReader->getClassConfigurations(
                new \ReflectionClass($apiResource->getEntity()),
                ApiFilterAttribute::class
            ),
            $this->apiYamlConfigurationReader->getApiFilters($apiResource->getEntity())
        );

        foreach ($apiFilterAttributes as $apiFilterAttribute) {
            foreach (ApiFilter::createFromAttribute($apiFilterAttribute) as $apiFilter) {
                $apiResource->addFilter($apiFilter);
            }
        }
    }
}
