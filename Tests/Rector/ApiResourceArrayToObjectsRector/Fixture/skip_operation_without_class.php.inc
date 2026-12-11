<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(
    collectionOperations: ['get' => ['path' => '/books']],
    itemOperations: ['post' => ['method' => 'POST', 'path' => '/books/{id}']],
)]
class SkipOperationWithoutClass {}
