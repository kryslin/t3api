<?php

declare(strict_types=1);

namespace SourceBroker\T3api\OperationHandler;

use Psr\Http\Message\ResponseInterface;
use SourceBroker\T3api\Domain\Model\OperationInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

/**
 * Handlers are selected by priority (#[AsTaggedItem(priority: ...)]), the first one supporting the operation handles it.
 */
#[AutoconfigureTag(OperationHandlerInterface::TAG_NAME)]
interface OperationHandlerInterface
{
    public const TAG_NAME = 't3api.operation_handler';

    public function supports(OperationInterface $operation, Request $request): bool;

    /**
     * @return mixed
     * @noinspection ReferencingObjectsInspection
     */
    public function handle(
        OperationInterface $operation,
        Request $request,
        array $route,
        ?ResponseInterface &$response
    );
}
