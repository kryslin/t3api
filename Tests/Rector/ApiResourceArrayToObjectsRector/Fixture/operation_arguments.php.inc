<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: [
        'post' => [
            'method' => 'POST',
            'requirements' => [],
            'defaults' => [],
            'denormalizationContext' => ['groups' => ['api_post']],
            'security_post_denormalize' => 'is_granted("ROLE_ADMIN")',
            'security' => 'frontend.user.isLoggedIn',
            'normalizationContext' => ['groups' => ['api_get']],
            'path' => '/books',
        ],
    ],
    itemOperations: [
        'get' => [
            'path' => '/books/{id}',
            'defaults' => ['id' => 1],
            'requirements' => ['id' => '\d+'],
            'normalizationContext' => [],
        ],
    ],
)]
class OperationArguments {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(operations: [
    new \SourceBroker\T3api\Attribute\Operation\Post(path: '/books', security: 'frontend.user.isLoggedIn', securityPostDenormalize: 'is_granted("ROLE_ADMIN")', normalizationContext: ['groups' => ['api_get']], denormalizationContext: ['groups' => ['api_post']]),
    new \SourceBroker\T3api\Attribute\Operation\Get(path: '/books/{id}', normalizationContext: [], defaults: ['id' => 1], requirements: ['id' => '\d+']),
])]
class OperationArguments {}
