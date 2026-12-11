<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\GetCollection;

#[ApiResource(operations: [new GetCollection(path: '/books')], attributes: ['persistence' => ['storagePid' => 3]])]
class OnlyAttributes {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\GetCollection;

#[ApiResource(operations: [new GetCollection(path: '/books')], persistence: new \SourceBroker\T3api\Attribute\Settings\Persistence(storagePid: 3))]
class OnlyAttributes {}
