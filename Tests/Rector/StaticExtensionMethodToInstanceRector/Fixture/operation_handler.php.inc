<?php

namespace SourceBroker\T3api\Tests\Rector\StaticExtensionMethodToInstanceRector\Fixture;

use SourceBroker\T3api\Domain\Model\OperationInterface;
use SourceBroker\T3api\OperationHandler\ItemGetOperationHandler;
use Symfony\Component\HttpFoundation\Request;

class MyHandler extends ItemGetOperationHandler
{
    public static function supports(OperationInterface $operation, Request $request): bool
    {
        return parent::supports($operation, $request) && $operation->getKey() === 'get_current';
    }
}

?>
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\StaticExtensionMethodToInstanceRector\Fixture;

use SourceBroker\T3api\Domain\Model\OperationInterface;
use SourceBroker\T3api\OperationHandler\ItemGetOperationHandler;
use Symfony\Component\HttpFoundation\Request;

class MyHandler extends ItemGetOperationHandler
{
    public function supports(OperationInterface $operation, Request $request): bool
    {
        return parent::supports($operation, $request) && $operation->getKey() === 'get_current';
    }
}

?>
