<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiFilter;
use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Filter\OrderFilter;

#[ApiResource(operations: [new Get(path: '/books/{id}')])]
#[ApiFilter(OrderFilter::class, properties: ['title'], arguments: ['orderParameterName' => 'order'])]
class SkipTypedConfiguration {}

#[\Other\ApiResource(collectionOperations: ['get' => ['path' => '/books']])]
class SkipOtherAttribute {}
