<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Filter;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class FilterLocator
{
    public function __construct(
        #[AutowireLocator(FilterInterface::TAG_NAME)]
        private ContainerInterface $filters
    ) {}

    public function get(string $filterClass): FilterInterface
    {
        // Filters which are not services (e.g. not covered by Services.yaml of their extension) are created directly
        $filter = $this->filters->has($filterClass)
            ? $this->filters->get($filterClass)
            : GeneralUtility::makeInstance($filterClass);

        if (!$filter instanceof FilterInterface) {
            throw new \InvalidArgumentException(
                sprintf('Filter `%s` has to be an instance of `%s`', $filterClass, FilterInterface::class),
                1797026851002
            );
        }

        return $filter;
    }
}
