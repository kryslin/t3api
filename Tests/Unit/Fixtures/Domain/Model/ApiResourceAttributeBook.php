<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Fixtures\Domain\Model;

use SourceBroker\T3api\Attribute as T3api;
use SourceBroker\T3api\Filter\DistanceFilter;
use SourceBroker\T3api\Filter\OrderFilter;
use SourceBroker\T3api\Filter\SearchFilter;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Same resource configuration as `ApiResourceYamlBook` in `Fixtures/Yaml/equivalent.yaml`, declared with attributes.
 */
#[T3api\ApiResource(
    operations: [
        new T3api\Operation\GetCollection(
            path: '/books',
            normalizationContext: ['groups' => ['api_book_list']],
        ),
        new T3api\Operation\Post(
            path: '/books',
            security: 'frontend.user.isLoggedIn',
        ),
        new T3api\Operation\Get(
            path: '/books/{id}',
            cache: new T3api\Settings\ResponseCache(lifetime: 60),
        ),
    ],
    pagination: new T3api\Settings\Pagination(itemsPerPage: 20),
    persistence: new T3api\Settings\Persistence(storagePid: '3,4', recursive: 1),
    upload: new T3api\Settings\Upload(folder: '1:/books/', allowedFileExtensions: ['jpg', 'png']),
)]
#[T3api\ApiFilter(SearchFilter::class, properties: ['title' => 'partial', 'isbn' => 'exact'])]
#[T3api\ApiFilter(OrderFilter::class, strategy: 'ASC', properties: ['title', 'uid' => 'DESC'])]
#[T3api\ApiFilter(
    DistanceFilter::class,
    arguments: ['latProperty' => 'lat', 'lngProperty' => 'lng', 'unit' => 'km']
)]
class ApiResourceAttributeBook extends AbstractEntity
{
    protected string $title = '';

    #[T3api\ORM\Cascade('persist')]
    protected ?Category $category = null;
}
