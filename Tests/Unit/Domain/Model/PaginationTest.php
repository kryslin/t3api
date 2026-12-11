<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Attribute\Settings\Pagination as PaginationSettings;
use SourceBroker\T3api\Domain\Model\Pagination;
use Symfony\Component\HttpFoundation\Request;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class PaginationTest extends UnitTestCase
{
    public static function isEnabledReturnsCorrectStateDataProvider(): array
    {
        return [
            'Pagination disabled' => [
                [
                    'enabled' => false,
                    'clientEnabled' => false,
                ],
                '',
                false,
            ],
            'Client pagination allowed but disabled' => [
                [
                    'enabled' => false,
                    'clientEnabled' => true,
                ],
                'https://example.com/_api/',
                false,
            ],
            'Client pagination allowed and enabled' => [
                [
                    'enabled' => false,
                    'clientEnabled' => true,
                ],
                'https://example.com/_api/?pagination=1',
                true,
            ],
            'Client pagination not allowed but tried to be enabled' => [
                [
                    'enabled' => false,
                    'clientEnabled' => false,
                ],
                'https://example.com/_api/?pagination=1',
                false,
            ],
            'Server pagination enabled' => [
                [
                    'enabled' => true,
                    'clientEnabled' => false,
                ],
                '',
                true,
            ],
            'Server and client pagination enabled' => [
                [
                    'enabled' => true,
                    'clientEnabled' => true,
                ],
                '',
                true,
            ],
            'Server and client pagination enabled but disabled by client parameter' => [
                [
                    'enabled' => true,
                    'clientEnabled' => true,
                ],
                'https://example.com/_api/?pagination=0',
                false,
            ],
        ];
    }

    /**
     * @dataProvider isEnabledReturnsCorrectStateDataProvider
     * @test
     */
    #[DataProvider('isEnabledReturnsCorrectStateDataProvider')]
    #[Test]
    public static function isEnabledReturnsCorrectState(
        array $paginationSettings,
        string $requestUri,
        bool $expectedResult
    ): void {
        $request = !empty($requestUri) ? Request::create($requestUri) : null;

        self::assertSame(
            $expectedResult,
            (self::getPaginationInstance($paginationSettings, $request))->isEnabled()
        );
    }

    public static function getNumberOfItemsPerPageReturnsCorrectValueDataProvider(): array
    {
        return [
            'Maximum items per page overwrites items per page request by client' => [
                [
                    'maximumItemsPerPage' => 15,
                    'clientItemsPerPage' => true,
                ],
                'https://example.com/_api/?itemsPerPage=100',
                15,
            ],
            'Custom client parameter name for items per page works' => [
                [
                    'clientItemsPerPage' => true,
                    'itemsPerPageParameterName' => 'numberOfItemsPerPage',
                ],
                'https://example.com/_api/?numberOfItemsPerPage=8',
                8,
            ],
            'Client can change items per page if maximum is not exceeded' => [
                [
                    'maximumItemsPerPage' => 50,
                    'clientItemsPerPage' => true,
                ],
                'https://example.com/_api/?itemsPerPage=35',
                35,
            ],
            'Default number of items per page works' => [
                [
                    'itemsPerPage' => 5,
                ],
                '',
                5,
            ],
            'Items per page client parameter is ignored if not enabled' => [
                [
                    'itemsPerPage' => 30,
                    'clientItemsPerPage' => false,
                ],
                'https://example.com/_api/?itemsPerPage=45',
                30,
            ],
        ];
    }

    /**
     * @dataProvider getNumberOfItemsPerPageReturnsCorrectValueDataProvider
     * @test
     */
    #[DataProvider('getNumberOfItemsPerPageReturnsCorrectValueDataProvider')]
    #[Test]
    public static function getNumberOfItemsPerPageReturnsCorrectValue(
        array $paginationSettings,
        string $requestUri,
        int $expectedResult
    ): void {
        $request = !empty($requestUri) ? Request::create($requestUri) : null;

        self::assertSame(
            $expectedResult,
            (self::getPaginationInstance($paginationSettings, $request))->getNumberOfItemsPerPage()
        );
    }

    protected static function getPaginationInstance(array $settings = [], ?Request $request = null): Pagination
    {
        $pagination = Pagination::create(new PaginationSettings(...$settings));

        if ($request !== null) {
            $pagination->setParametersFromRequest($request);
        }

        return $pagination;
    }
}
