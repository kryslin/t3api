<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(['get' => ['path' => '/books']], ['get' => ['path' => '/books/{id}']], ['persistence' => ['storagePid' => 3]])]
class PositionalArguments {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(operations: [
    new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/books'),
    new \SourceBroker\T3api\Attribute\Operation\Get(path: '/books/{id}'),
], persistence: new \SourceBroker\T3api\Attribute\Settings\Persistence(storagePid: 3))]
class PositionalArguments {}
