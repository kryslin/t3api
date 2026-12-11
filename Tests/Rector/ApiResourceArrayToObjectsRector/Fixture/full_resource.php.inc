<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute as T3api;

#[T3api\ApiResource(
    collectionOperations: [
        'get' => [
            'method' => 'GET',
            'path' => '/news/news',
            'normalizationContext' => ['groups' => ['api_get_collection_t3apinews_news']],
        ],
        'post' => [
            'method' => 'POST',
            'path' => '/news/news',
            'normalizationContext' => ['groups' => ['api_post_item_t3apinews_news']],
        ],
    ],
    itemOperations: [
        'get' => ['path' => '/news/news/{id}', 'normalizationContext' => ['groups' => ['api_get_item_t3apinews_news']]],
        'patch' => ['method' => 'PATCH', 'path' => '/news/news/{id}'],
        'put' => ['method' => 'PUT', 'path' => '/news/news/{id}'],
        'delete' => ['method' => 'DELETE', 'path' => '/news/news/{id}'],
    ],
    attributes: [
        'pagination_client_enabled' => true,
        'pagination_items_per_page' => 20,
        'maximum_items_per_page' => 100,
        'pagination_client_items_per_page' => true,
        'persistence' => ['storagePid' => '3,6', 'recursive' => 1],
    ],
)]
class FullResource {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute as T3api;

#[T3api\ApiResource(
    operations: [
        new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/news/news', normalizationContext: ['groups' => ['api_get_collection_t3apinews_news']]),
        new \SourceBroker\T3api\Attribute\Operation\Post(path: '/news/news', normalizationContext: ['groups' => ['api_post_item_t3apinews_news']]),
        new \SourceBroker\T3api\Attribute\Operation\Get(path: '/news/news/{id}', normalizationContext: ['groups' => ['api_get_item_t3apinews_news']]),
        new \SourceBroker\T3api\Attribute\Operation\Patch(path: '/news/news/{id}'),
        new \SourceBroker\T3api\Attribute\Operation\Put(path: '/news/news/{id}'),
        new \SourceBroker\T3api\Attribute\Operation\Delete(path: '/news/news/{id}'),
    ],
    pagination: new \SourceBroker\T3api\Attribute\Settings\Pagination(clientEnabled: true, itemsPerPage: 20, maximumItemsPerPage: 100, clientItemsPerPage: true),
    persistence: new \SourceBroker\T3api\Attribute\Settings\Persistence(storagePid: '3,6', recursive: 1),
)]
class FullResource {}
