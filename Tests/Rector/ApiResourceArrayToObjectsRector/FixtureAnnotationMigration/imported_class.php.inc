<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\FixtureAnnotationMigration;

use SourceBroker\T3api\Annotation\ApiResource;

/**
 * @ApiResource(
 *     collectionOperations={
 *         "post": {
 *             "method": "POST",
 *             "path": "/articles",
 *             "normalizationContext": {"groups": {"api_article"}}
 *         }
 *     },
 *     itemOperations={
 *         "get": {"path": "/articles/{id}"},
 *         "patch": {"method": "PATCH", "path": "/articles/{id}"}
 *     }
 * )
 */
class ImportedClass
{
    public function setTitle(string $title): void {}
}
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector\FixtureAnnotationMigration;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\Patch;
#[ApiResource(operations: [
    new Post(path: '/articles', normalizationContext: ['groups' => ['api_article']]),
    new Get(path: '/articles/{id}'),
    new Patch(path: '/articles/{id}'),
])]
class ImportedClass
{
    public function setTitle(string $title): void {}
}
