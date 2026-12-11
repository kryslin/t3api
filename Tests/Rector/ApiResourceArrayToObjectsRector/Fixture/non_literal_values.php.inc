<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: [
        'get' => [
            'path' => self::PATH,
            'normalizationContext' => ['groups' => self::GROUPS],
            'security' => 'frontend.user.isLoggedIn && ' . self::SECURITY,
        ],
    ],
    attributes: [
        'pagination_items_per_page' => self::ITEMS_PER_PAGE,
        'cache' => ['lifetime' => 60 * 60],
    ],
)]
class NonLiteralValues
{
    public const PATH = '/books';
    public const GROUPS = ['api_book'];
    public const SECURITY = 'true';
    public const ITEMS_PER_PAGE = 10;
}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(operations: [
    new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: self::PATH, security: 'frontend.user.isLoggedIn && ' . self::SECURITY, normalizationContext: ['groups' => self::GROUPS]),
], pagination: new \SourceBroker\T3api\Attribute\Settings\Pagination(itemsPerPage: self::ITEMS_PER_PAGE), cache: new \SourceBroker\T3api\Attribute\Settings\ResponseCache(lifetime: 60 * 60))]
class NonLiteralValues
{
    public const PATH = '/books';
    public const GROUPS = ['api_book'];
    public const SECURITY = 'true';
    public const ITEMS_PER_PAGE = 10;
}
