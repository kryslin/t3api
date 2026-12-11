<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: [
        'get' => [
            'path' => '/books',
            'attributes' => ['pagination_enabled' => 'false', 'pagination_items_per_page' => '5'],
        ],
    ],
    attributes: [
        'pagination_enabled' => true,
        'pagination_client_enabled' => 1,
        'pagination_items_per_page' => 20,
        'maximum_items_per_page' => '100',
        'pagination_client_items_per_page' => 'yes',
        'enabled_parameter_name' => 'paginate',
        'items_per_page_parameter_name' => 'limit',
        'page_parameter_name' => 'p',
    ],
)]
class PaginationSettings {}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    operations: [
        new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/books', pagination: new \SourceBroker\T3api\Attribute\Settings\Pagination(enabled: false, itemsPerPage: 5)),
    ],
    pagination: new \SourceBroker\T3api\Attribute\Settings\Pagination(enabled: true, clientEnabled: true, itemsPerPage: 20, maximumItemsPerPage: 100, clientItemsPerPage: true, enabledParameterName: 'paginate', itemsPerPageParameterName: 'limit', pageParameterName: 'p'),
)]
class PaginationSettings {}
