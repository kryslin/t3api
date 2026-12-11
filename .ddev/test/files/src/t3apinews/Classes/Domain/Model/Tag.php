<?php

namespace SourceBroker\T3apinews\Domain\Model;

use SourceBroker\T3api\Attribute as T3api;
use SourceBroker\T3api\Filter\OrderFilter;

#[T3api\ApiResource(
    operations: [
        new T3api\Operation\GetCollection(path: '/news/tags'),
        new T3api\Operation\Get(path: '/news/tags/{id}'),
    ],
)]
#[T3api\ApiFilter(OrderFilter::class, properties: ['uid', 'title'])]
class Tag extends \GeorgRinger\News\Domain\Model\Tag
{
}
