<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Settings\Pagination;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use SourceBroker\T3api\Service\ConfigurationMapper;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class ConfigurationMapperTest extends UnitTestCase
{
    #[Test]
    public function apiResourceIsMappedToTheSameObjectsAsDeclaredInPhp(): void
    {
        self::assertEquals(
            new ApiResource(
                operations: [
                    new GetCollection(path: '/books', pagination: new Pagination(itemsPerPage: 10)),
                    new Post(path: '/books', name: 'create', securityPostDenormalize: 'object.getTitle() != ""'),
                    new Get(path: '/books/{id}', cache: new ResponseCache(enabled: false)),
                ],
                pagination: new Pagination(enabled: true, itemsPerPage: 20),
                persistence: new Persistence(storagePid: 3),
            ),
            (new ConfigurationMapper())->mapApiResource(
                [
                    'operations' => [
                        ['type' => 'GetCollection', 'path' => '/books', 'pagination' => ['itemsPerPage' => 10]],
                        [
                            'type' => 'Post',
                            'path' => '/books',
                            'name' => 'create',
                            'securityPostDenormalize' => 'object.getTitle() != ""',
                        ],
                        ['type' => '\\' . Get::class, 'path' => '/books/{id}', 'cache' => ['enabled' => false]],
                    ],
                    'pagination' => ['enabled' => true, 'itemsPerPage' => 20],
                    'persistence' => ['storagePid' => 3],
                ],
                'test'
            )
        );
    }

    #[Test]
    public function emptyConfigurationIsMappedToApiResourceWithoutOperations(): void
    {
        self::assertEquals(new ApiResource(), (new ConfigurationMapper())->mapApiResource(null, 'test'));
    }

    public static function invalidConfigurationDataProvider(): array
    {
        return [
            'unknown key of resource' => [
                ['paginaton' => ['itemsPerPage' => 10]],
                1797017861301,
                'Configuration of test is invalid: unknown keys `paginaton`.',
            ],
            'unknown key of settings' => [
                ['operations' => [['type' => 'Get', 'cache' => ['lifetme' => 60]]]],
                1797017861301,
                'Configuration of test is invalid at `operations[0].cache`: unknown keys `lifetme`.',
            ],
            'argument not supported by operation' => [
                ['operations' => [['type' => 'Post', 'cache' => ['lifetime' => 60]]]],
                1797017861301,
                'Configuration of test is invalid at `operations[0]`: unknown keys `cache`.',
            ],
            'operations not a list' => [
                ['operations' => ['get' => ['type' => 'Get']]],
                1797017861303,
                'Configuration of test is invalid at `operations`: has to be a list.',
            ],
            'missing operation type' => [
                ['operations' => [['path' => '/books']]],
                1797017861304,
                'Configuration of test is invalid at `operations[0]`: `type` has to be one of',
            ],
            'unknown operation type' => [
                ['operations' => [['type' => 'Head']]],
                1797017861304,
                '`Head` given.',
            ],
            'wrong type of value' => [
                ['pagination' => ['itemsPerPage' => '10']],
                1797017861305,
                'Configuration of test is invalid at `pagination.itemsPerPage`: has to be of type `?int`, `string` given.',
            ],
            'settings not an array' => [
                ['cache' => true],
                1797017861306,
                'Configuration of test is invalid at `cache`: has to be an array, `bool` given.',
            ],
        ];
    }

    #[Test]
    #[DataProvider('invalidConfigurationDataProvider')]
    public function invalidConfigurationThrowsExceptionWithPath(
        array $configuration,
        int $expectedCode,
        string $expectedMessage
    ): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode($expectedCode);
        $this->expectExceptionMessage($expectedMessage);

        (new ConfigurationMapper())->mapApiResource($configuration, 'test');
    }
}
