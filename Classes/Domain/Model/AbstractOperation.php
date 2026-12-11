<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Operation\Operation;
use SourceBroker\T3api\Service\RouteService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;

abstract class AbstractOperation implements OperationInterface
{
    protected string $key;

    protected ApiResource $apiResource;

    protected string $method = 'GET';

    protected string $path = '/';

    protected Route $route;

    protected ?array $normalizationContext = null;

    protected ?array $denormalizationContext = null;

    protected string $security = '';

    protected string $securityPostDenormalize = '';

    protected PersistenceSettings $persistenceSettings;

    protected UploadSettings $uploadSettings;

    protected ResponseCacheSettings $responseCacheSettings;

    protected CacheInvalidationSettings $cacheInvalidationSettings;

    public function __construct(Operation $operation, ApiResource $apiResource)
    {
        $this->key = $operation->getName();
        $this->apiResource = $apiResource;
        $this->method = $operation->getMethod();
        $this->path = $operation->path ?? $this->path;
        $this->security = $operation->security;
        $this->securityPostDenormalize = $operation->securityPostDenormalize;
        $this->normalizationContext = $operation->normalizationContext;
        $this->denormalizationContext = $operation->denormalizationContext;
        $this->route = new Route(
            RouteService::getFullApiBasePath() . $this->path,
            $operation->defaults,
            $operation->requirements,
            [],
            null,
            [],
            [$this->method, Request::METHOD_OPTIONS]
        );
        $this->persistenceSettings = PersistenceSettings::create(
            $operation->persistence,
            $apiResource->getPersistenceSettings()
        );
        $this->uploadSettings = UploadSettings::create($operation->upload, $apiResource->getUploadSettings());
        $this->responseCacheSettings = ResponseCacheSettings::create(
            $operation->cache,
            $apiResource->getResponseCacheSettings()
        );
        $this->cacheInvalidationSettings = CacheInvalidationSettings::create(
            $operation->cacheInvalidation,
            $apiResource->getCacheInvalidationSettings()
        );
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getSecurity(): string
    {
        return $this->security;
    }

    public function getSecurityPostDenormalize(): string
    {
        return $this->securityPostDenormalize;
    }

    public function getRoute(): Route
    {
        return $this->route;
    }

    public function getApiResource(): ApiResource
    {
        return $this->apiResource;
    }

    public function getNormalizationContext(): ?array
    {
        return $this->normalizationContext;
    }

    public function getDenormalizationContext(): ?array
    {
        return $this->denormalizationContext;
    }

    public function isMethodGet(): bool
    {
        return $this->method === 'GET';
    }

    public function isMethodPut(): bool
    {
        return $this->method === 'PUT';
    }

    public function isMethodPatch(): bool
    {
        return $this->method === 'PATCH';
    }

    public function isMethodPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isMethodDelete(): bool
    {
        return $this->method === 'DELETE';
    }

    public function getPersistenceSettings(): PersistenceSettings
    {
        return $this->persistenceSettings;
    }

    public function getUploadSettings(): UploadSettings
    {
        return $this->uploadSettings;
    }

    public function getResponseCacheSettings(): ResponseCacheSettings
    {
        return $this->responseCacheSettings;
    }

    public function getCacheInvalidationSettings(): CacheInvalidationSettings
    {
        return $this->cacheInvalidationSettings;
    }
}
