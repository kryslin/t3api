<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Domain\Repository\ApiResourceRepository;
use SourceBroker\T3api\Service\OpenApiBuilder;
use SourceBroker\T3api\Tests\Functional\Dispatcher\AbstractDispatcherTestCase;
use T3apiTests\FunctionalTest\Domain\Model\Product;

class OpenApiBuilderTest extends AbstractDispatcherTestCase
{
    #[Test]
    public function filtersAddQueryParametersToCollectionOperation(): void
    {
        $apiResource = $this->get(ApiResourceRepository::class)->getByEntity(Product::class);

        $openApi = OpenApiBuilder::build([$apiResource])->toArray();

        $parameterNames = array_column($openApi['paths']['/products']['get']['parameters'], 'name');

        // OrderFilter and SearchFilter support OpenAPI, the filters of the fixture extension do not
        self::assertSame(
            ['order[category]', 'order[title]', 'tags_title', 'page', 'itemsPerPage'],
            $parameterNames
        );
    }
}
