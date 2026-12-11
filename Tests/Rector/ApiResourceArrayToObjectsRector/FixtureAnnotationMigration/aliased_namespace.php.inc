<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\FixtureAnnotationMigration;

use SourceBroker\T3api\Annotation as T3api;

/**
 * @T3api\ApiResource(
 *     collectionOperations={
 *         "get": {"path": "/news/tags"}
 *     },
 *     itemOperations={
 *         "get": {"path": "/news/tags/{id}"}
 *     },
 *     attributes={
 *         "persistence": {"storagePid": "3", "recursive": 1}
 *     }
 * )
 */
class AliasedNamespace
{
    public function setTitle(string $title): void {}
}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\FixtureAnnotationMigration;

use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use SourceBroker\T3api\Attribute as T3api;

#[T3api\ApiResource(operations: [
    new GetCollection(path: '/news/tags'),
    new Get(path: '/news/tags/{id}'),
], persistence: new Persistence(storagePid: '3', recursive: 1))]
class AliasedNamespace
{
    public function setTitle(string $title): void {}
}
