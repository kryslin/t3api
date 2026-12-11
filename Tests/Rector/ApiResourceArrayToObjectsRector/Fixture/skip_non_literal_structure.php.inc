<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\Fixture;

use SourceBroker\T3api\Attribute\ApiResource;

#[ApiResource(collectionOperations: self::OPERATIONS)]
class SkipNonLiteralOperations
{
    public const OPERATIONS = ['get' => ['path' => '/books']];
}

#[ApiResource(collectionOperations: ['get' => ['method' => self::METHOD]])]
class SkipNonLiteralMethod
{
    public const METHOD = 'GET';
}

#[ApiResource(collectionOperations: ['get' => ['path' => '/books']], attributes: ['cache' => self::CACHE])]
class SkipNonLiteralSettings
{
    public const CACHE = ['lifetime' => 60];
}
