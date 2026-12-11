<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Domain\Model;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Delete;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Operation\Patch;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Operation\Put;
use SourceBroker\T3api\Attribute\Settings\Persistence;

/**
 * Records of the resource are available only on its storage page - configuration from the Security documentation
 * (`storagePid` limits only the collection, item operations are limited by `security`).
 */
#[ApiResource(
    operations: [
        new GetCollection(path: '/stored-categories'),
        new Post(
            path: '/stored-categories',
            denormalizationContext: ['groups' => ['api_recipe_write']],
        ),
        new Get(
            path: '/stored-categories/{id}',
            security: 'object.getPid() in t3apiOperation.getPersistenceSettings().getStoragePids()',
        ),
        new Patch(
            path: '/stored-categories/{id}',
            security: 'object.getPid() in t3apiOperation.getPersistenceSettings().getStoragePids()',
            denormalizationContext: ['groups' => ['api_recipe_write']],
        ),
        new Put(
            path: '/stored-categories/{id}',
            security: 'object.getPid() in t3apiOperation.getPersistenceSettings().getStoragePids()',
            denormalizationContext: ['groups' => ['api_recipe_write']],
        ),
        new Delete(
            path: '/stored-categories/{id}',
            security: 'object.getPid() in t3apiOperation.getPersistenceSettings().getStoragePids()',
        ),
        new Get(path: '/unrestricted-stored-categories/{id}', name: 'get_unrestricted'),
    ],
    persistence: new Persistence(storagePid: '3'),
)]
class StoredCategory extends Category {}
