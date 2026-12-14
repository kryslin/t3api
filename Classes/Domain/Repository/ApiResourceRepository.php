<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Repository;

use SourceBroker\T3api\Domain\Model\ApiResource;
use SourceBroker\T3api\Factory\ApiResourceFactory;
use SourceBroker\T3api\Provider\ApiResourcePath\ApiResourcePathProvider;
use SourceBroker\T3api\Service\ApiYamlConfigurationReader;
use SourceBroker\T3api\Service\ReflectionService;
use SourceBroker\T3api\Service\RouteService;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Extbase\DomainObject\AbstractDomainObject;

class ApiResourceRepository
{
    protected ?FrontendInterface $cache;

    /**
     * API resources already read in this process, by cache identifier. `getByEntity()` runs for every serialized
     * entity, so reading and unserializing the cache entry on each call would make large collections slow.
     *
     * @var array<string, ApiResource[]>
     */
    protected array $apiResourcesByCacheIdentifier = [];

    /**
     * @param iterable<ApiResourcePathProvider> $apiResourcePathProviders
     */
    public function __construct(
        protected readonly CacheManager $cacheManager,
        protected readonly ReflectionService $reflectionService,
        protected readonly ApiResourceFactory $apiResourceFactory,
        #[AutowireIterator(ApiResourcePathProvider::TAG_NAME)]
        protected readonly iterable $apiResourcePathProviders,
        protected readonly ApiYamlConfigurationReader $apiYamlConfigurationReader = new ApiYamlConfigurationReader()
    ) {
        $this->cache = $cacheManager->getCache('t3api');
    }

    /**
     * @return ApiResource[]
     */
    public function getAll(): array
    {
        $cacheIdentifier = $this->buildCacheIdentifier();

        return $this->apiResourcesByCacheIdentifier[$cacheIdentifier] ??= $this->loadAll($cacheIdentifier);
    }

    /**
     * @return ApiResource[]
     */
    protected function loadAll(string $cacheIdentifier): array
    {
        $apiResources = $this->cache->get($cacheIdentifier);

        if ($apiResources !== false) {
            return $apiResources;
        }

        $apiResources = [];

        foreach ($this->getAllDomainModels() as $fqcn) {
            $apiResources[] = $this->apiResourceFactory->createApiResourceFromFqcn($fqcn);
        }

        $apiResources = array_filter($apiResources);

        $this->cache->set($cacheIdentifier, $apiResources);

        return $apiResources;
    }

    public function getByEntity(string|object $entity): ?ApiResource
    {
        $className = is_string($entity) ? $entity : get_class($entity);

        foreach ($this->getAll() as $apiResource) {
            if ($apiResource->getEntity() === $className) {
                return $apiResource;
            }
        }

        return null;
    }

    /**
     * Domain models which can be API resources (found by API resource path providers and YAML configuration). Resources
     * are not built, so no site is needed.
     *
     * @return class-string[]
     */
    public function getDomainModelClassNames(): array
    {
        return iterator_to_array($this->getAllDomainModels(), false);
    }

    /**
     * @return iterable<string>
     */
    protected function getAllDomainModels(): iterable
    {
        $classNames = [];
        foreach ($this->getAllDomainModelClassNames() as $className) {
            if (!isset($classNames[$className]) && is_subclass_of($className, AbstractDomainObject::class)) {
                $classNames[$className] = true;
                yield $className;
            }
        }
    }

    /**
     * @return iterable<string>
     */
    protected function getAllDomainModelClassNames(): iterable
    {
        foreach ($this->apiResourcePathProviders as $apiResourcePathProvider) {
            foreach ($apiResourcePathProvider->getAll() as $domainModelClassFile) {
                $className = $this->reflectionService->getClassNameFromFile($domainModelClassFile);
                if ($className !== null && $className !== '') {
                    yield $className;
                }
            }
        }

        yield from $this->apiYamlConfigurationReader->getClassNames();
    }

    protected function buildCacheIdentifier(): string
    {
        return 'ApiResourceRepository_getAll'
            . preg_replace('~[^\pL\d]+~u', '_', RouteService::getFullApiBasePath());
    }
}
