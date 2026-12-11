<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: [
        'get' => ['path' => '/books', 'attributes' => ['cache' => ['enabled' => 'false']]],
        'post' => [
            'method' => 'POST',
            'path' => '/books',
            'attributes' => [
                'upload' => ['folder' => '1:/user_upload/', 'allowedFileExtensions' => ['jpg', 'png'], 'conflictMode' => 'rename'],
                'cacheInvalidation' => [],
            ],
        ],
    ],
    itemOperations: [
        'get' => ['path' => '/books/{id}', 'attributes' => []],
    ],
    attributes: [
        'cache' => [
            'lifetime' => '3600',
            'readCondition' => 'true',
            'identifierExpressions' => ['request.query.get("lang")'],
            'tags' => ['books'],
        ],
        'cacheInvalidation' => ['tags' => ['books'], 'tagExpressions' => ['"book_" ~ object.getUid()']],
        'persistence' => ['storagePid' => 5, 'recursive' => '2'],
        'upload' => [],
    ],
)]
class Settings {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(operations: [
    new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/books', cache: new \SourceBroker\T3api\Attribute\Settings\ResponseCache(enabled: false)),
    new \SourceBroker\T3api\Attribute\Operation\Post(path: '/books', upload: new \SourceBroker\T3api\Attribute\Settings\Upload(folder: '1:/user_upload/', allowedFileExtensions: ['jpg', 'png'], conflictMode: 'rename')),
    new \SourceBroker\T3api\Attribute\Operation\Get(path: '/books/{id}'),
], cache: new \SourceBroker\T3api\Attribute\Settings\ResponseCache(lifetime: 3600, readCondition: 'true', identifierExpressions: ['request.query.get("lang")'], tags: ['books']), cacheInvalidation: new \SourceBroker\T3api\Attribute\Settings\CacheInvalidation(tags: ['books'], tagExpressions: ['"book_" ~ object.getUid()']), persistence: new \SourceBroker\T3api\Attribute\Settings\Persistence(storagePid: 5, recursive: 2))]
class Settings {}
