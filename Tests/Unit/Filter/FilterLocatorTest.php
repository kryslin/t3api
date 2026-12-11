<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Filter\FilterLocator;
use SourceBroker\T3api\Filter\NumericFilter;
use Symfony\Component\DependencyInjection\ServiceLocator;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class FilterLocatorTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    #[Test]
    public function filterIsTakenFromContainer(): void
    {
        $filter = new NumericFilter();
        $filterLocator = new FilterLocator(new ServiceLocator([NumericFilter::class => static fn() => $filter]));

        self::assertSame($filter, $filterLocator->get(NumericFilter::class));
    }

    #[Test]
    public function filterWhichIsNotServiceIsCreated(): void
    {
        self::assertInstanceOf(NumericFilter::class, (new FilterLocator(new ServiceLocator([])))->get(NumericFilter::class));
    }

    #[Test]
    public function classWhichIsNotFilterThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1797026851002);

        (new FilterLocator(new ServiceLocator([])))->get(\stdClass::class);
    }
}
