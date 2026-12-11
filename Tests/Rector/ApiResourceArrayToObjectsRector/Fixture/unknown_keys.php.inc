<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: [
        'get' => ['path' => '/books', 'swagger_context' => ['summary' => 'Books']],
    ],
    itemOperations: [
        'get' => ['path' => '/books/{id}', 'denormalizationContext' => ['groups' => ['api_book']], 'attributes' => ['pagination_enabled' => false]],
    ],
    attributes: [
        'cache' => ['lifetime' => 60, 'maxAge' => 60],
        'foo' => 'bar',
    ],
)]
class UnknownKeys {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    operations: [
        new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/books', swagger_context: ['summary' => 'Books']),
        new \SourceBroker\T3api\Attribute\Operation\Get(path: '/books/{id}', denormalizationContext: ['groups' => ['api_book']], pagination: new \SourceBroker\T3api\Attribute\Settings\Pagination(enabled: false)),
    ],
    cache: new \SourceBroker\T3api\Attribute\Settings\ResponseCache(lifetime: 60, maxAge: 60),
    foo: 'bar',
)]
class UnknownKeys {}
