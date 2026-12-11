<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Dispatcher;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use SourceBroker\T3api\Domain\Model\OperationInterface;
use SourceBroker\T3api\Domain\Repository\ApiResourceRepository;
use SourceBroker\T3api\Event\AfterProcessOperationEvent;
use SourceBroker\T3api\Exception\RouteNotFoundException;
use SourceBroker\T3api\OperationHandler\OperationHandlerInterface;
use SourceBroker\T3api\Processor\ProcessorInterface;
use SourceBroker\T3api\Serializer\ContextBuilder\DeserializationContextBuilder;
use SourceBroker\T3api\Serializer\ContextBuilder\SerializationContextBuilder;
use SourceBroker\T3api\Service\OperationResponseCache;
use SourceBroker\T3api\Service\SerializerService;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\MethodNotAllowedException as SymfonyMethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException as SymfonyResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;

abstract class AbstractDispatcher
{
    protected SerializerService $serializerService;

    protected ApiResourceRepository $apiResourceRepository;

    protected EventDispatcherInterface $eventDispatcher;

    protected SerializationContextBuilder $serializationContextBuilder;

    protected DeserializationContextBuilder $deserializationContextBuilder;

    protected OperationResponseCache $operationResponseCache;

    /**
     * @var iterable<OperationHandlerInterface>
     */
    protected iterable $operationHandlers;

    /**
     * @var iterable<ProcessorInterface>
     */
    protected iterable $processors;

    public function __construct(
        SerializerService $serializerService,
        ApiResourceRepository $apiResourceRepository,
        SerializationContextBuilder $serializationContextBuilder,
        DeserializationContextBuilder $deserializationContextBuilder,
        EventDispatcherInterface $eventDispatcherInterface,
        OperationResponseCache $operationResponseCache,
        #[AutowireIterator(OperationHandlerInterface::TAG_NAME)]
        iterable $operationHandlers,
        #[AutowireIterator(ProcessorInterface::TAG_NAME)]
        iterable $processors
    ) {
        $this->serializerService = $serializerService;
        $this->apiResourceRepository = $apiResourceRepository;
        $this->serializationContextBuilder = $serializationContextBuilder;
        $this->deserializationContextBuilder = $deserializationContextBuilder;
        $this->eventDispatcher = $eventDispatcherInterface;
        $this->operationResponseCache = $operationResponseCache;
        $this->operationHandlers = $operationHandlers;
        $this->processors = $processors;
    }

    /**
     * @throws RouteNotFoundException
     * @throws \Exception
     */
    public function processOperationByRequest(
        RequestContext $requestContext,
        Request $request,
        ?ResponseInterface &$response = null
    ): string {
        self::assertNoExtensionListsInExtconf();

        foreach ($this->apiResourceRepository->getAll() as $apiResource) {
            try {
                $matchedRoute = (new UrlMatcher($apiResource->getRoutes(), $requestContext))
                    ->matchRequest($request);
                $operation = $apiResource->getOperationByRouteName($matchedRoute['_route']);
                $result = null;

                return $this->operationResponseCache->resolve(
                    $operation,
                    $matchedRoute,
                    $request,
                    function () use ($operation, $matchedRoute, $request, &$response, &$result) {
                        return $this->processOperation($operation, $matchedRoute, $request, $response, $result);
                    },
                    $response,
                    $result
                );
            } catch (SymfonyResourceNotFoundException $resourceNotFoundException) {
                // do not stop - continue to find correct route
            } catch (SymfonyMethodNotAllowedException $methodNotAllowedException) {
                // do not stop - continue to find correct route
            }
        }

        throw new RouteNotFoundException(1557217186441);
    }

    /**
     * `$result` is an internal, protected-only out-parameter: it receives the operation handler's
     * un-serialized result (post `AfterProcessOperationEvent`) so `processOperationByRequest()`'s
     * closure can hand it to `OperationResponseCache::resolve()`, which needs it to evaluate the
     * `object` expression variable in `cache.memberTagExpressions` and
     * `cacheInvalidation.tagExpressions` - see `OperationResponseCache::resolve()`. It is not part
     * of this method's public contract; callers that do not need it simply omit it, same as
     * `$response`.
     *
     * @param OperationInterface $operation
     * @param array $route
     * @param Request $request
     * @param ResponseInterface|null $response
     * @param mixed $result
     * @return string
     */
    protected function processOperation(
        OperationInterface $operation,
        array $route,
        Request $request,
        ?ResponseInterface &$response = null,
        mixed &$result = null
    ): string {
        $handler = $this->getHandlerSupportingOperation($operation, $request);

        if ($handler === null) {
            throw new \RuntimeException(
                sprintf(
                    'Could not handle operation. Operation `%s` is unknown',
                    get_class($operation)
                ),
                1557506987081
            );
        }

        $result = $handler->handle($operation, $request, $route, $response);

        $afterProcessOperationEvent = new AfterProcessOperationEvent(
            $operation,
            $result
        );
        $this->eventDispatcher->dispatch($afterProcessOperationEvent);
        $result = $afterProcessOperationEvent->getResult();

        return $result === null
            ? ''
            : $this->serializerService->serialize(
                $result,
                $this->serializationContextBuilder->createFromOperation($operation, $request)
            );
    }

    protected function getHandlerSupportingOperation(OperationInterface $operation, Request $request): ?OperationHandlerInterface
    {
        foreach ($this->operationHandlers as $operationHandler) {
            if ($operationHandler->supports($operation, $request)) {
                return $operationHandler;
            }
        }

        return null;
    }

    protected function callProcessors(Request $request, ResponseInterface &$response): void
    {
        foreach ($this->processors as $processor) {
            $processor->process($request, $response);
        }
    }

    /**
     * Lists of classes in EXTCONF are not read since t3api 6.0 - an entry left there would silently disable
     * e.g. a processor, so it stops the request instead.
     */
    protected static function assertNoExtensionListsInExtconf(): void
    {
        $listKeys = [
            'operationHandlers',
            'processors',
            'apiResourcePathProviders',
            'serializerHandlers',
            'serializerSubscribers',
            'serializerObjectConstructors',
        ];
        foreach ($listKeys as $listKey) {
            $classes = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api'][$listKey] ?? [];
            if ($classes === []) {
                continue;
            }

            throw new \LogicException(
                sprintf(
                    '`$GLOBALS[\'TYPO3_CONF_VARS\'][\'EXTCONF\'][\'t3api\'][\'%s\']` is not supported since t3api 6.0, '
                    . 'register %s as tagged services instead (see "Upgrading from 5.x" in the documentation).',
                    $listKey,
                    implode(', ', array_map(
                        static fn(int|string $key, mixed $value): string => '`' . (is_string($key) ? $key : $value) . '`',
                        array_keys((array)$classes),
                        (array)$classes
                    ))
                ),
                1797026851001
            );
        }
    }
}
