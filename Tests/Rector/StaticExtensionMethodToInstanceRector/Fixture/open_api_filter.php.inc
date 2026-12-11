<?php

namespace SourceBroker\T3api\Tests\Rector\StaticExtensionMethodToInstanceRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Filter\AbstractFilter;
use SourceBroker\T3api\Filter\OpenApiSupportingFilterInterface;

abstract class MyFilter extends AbstractFilter implements OpenApiSupportingFilterInterface
{
    public static function getOpenApiParameters(ApiFilter $apiFilter): array
    {
        return [];
    }
}

?>
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\StaticExtensionMethodToInstanceRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Filter\AbstractFilter;
use SourceBroker\T3api\Filter\OpenApiSupportingFilterInterface;

abstract class MyFilter extends AbstractFilter implements OpenApiSupportingFilterInterface
{
    public function getOpenApiParameters(ApiFilter $apiFilter): array
    {
        return [];
    }
}

?>
