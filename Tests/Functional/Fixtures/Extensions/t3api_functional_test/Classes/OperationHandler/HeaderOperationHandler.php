<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\OperationHandler;

use Psr\Http\Message\ResponseInterface;
use SourceBroker\T3api\Domain\Model\OperationInterface;
use SourceBroker\T3api\OperationHandler\OperationHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\HttpFoundation\Request;

/**
 * Handles only requests with the HEADER header, before the built-in handlers of methods (-500).
 */
#[AsTaggedItem(priority: -450)]
class HeaderOperationHandler implements OperationHandlerInterface
{
    public const HEADER = 'X-T3api-Test-Handler';

    public function supports(OperationInterface $operation, Request $request): bool
    {
        return $request->headers->has(self::HEADER);
    }

    public function handle(OperationInterface $operation, Request $request, array $route, ?ResponseInterface &$response)
    {
        return ['handler' => self::class, 'operation' => $operation->getKey()];
    }
}
