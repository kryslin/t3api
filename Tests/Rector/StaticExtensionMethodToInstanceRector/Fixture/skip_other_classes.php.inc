<?php

namespace SourceBroker\T3api\Tests\Rector\StaticExtensionMethodToInstanceRector\Fixture;

use SourceBroker\T3api\Domain\Model\OperationInterface;
use Symfony\Component\HttpFoundation\Request;

class NotHandler
{
    public static function supports(OperationInterface $operation, Request $request): bool
    {
        return true;
    }

    public static function getOpenApiParameters(): array
    {
        return [];
    }
}

?>
