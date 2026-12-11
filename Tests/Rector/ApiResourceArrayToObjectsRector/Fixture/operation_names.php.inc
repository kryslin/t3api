<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: [
        'get' => [],
        'post' => ['method' => 'post'],
        'get_current' => ['path' => '/users/current'],
        'register' => ['method' => 'POST', 'path' => '/users/register'],
    ],
    itemOperations: [
        'get' => [],
        'post' => ['path' => '/users/{id}/post-as-get'],
        'update' => ['method' => 'Patch'],
    ],
)]
class OperationNames {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(operations: [
    new \SourceBroker\T3api\Attribute\Operation\GetCollection(),
    new \SourceBroker\T3api\Attribute\Operation\Post(),
    new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/users/current', name: 'get_current'),
    new \SourceBroker\T3api\Attribute\Operation\Post(path: '/users/register', name: 'register'),
    new \SourceBroker\T3api\Attribute\Operation\Get(),
    new \SourceBroker\T3api\Attribute\Operation\Get(path: '/users/{id}/post-as-get', name: 'post'),
    new \SourceBroker\T3api\Attribute\Operation\Patch(name: 'update'),
])]
class OperationNames {}
